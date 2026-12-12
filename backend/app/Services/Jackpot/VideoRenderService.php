<?php

namespace App\Services\Jackpot;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class VideoRenderService
{
    private const OUTPUT_WIDTH = 1080;
    private const OUTPUT_HEIGHT = 1920;
    private const OUTPUT_FPS = 30;
    private const OUTPUT_PRESET = 'veryfast';
    private const OUTPUT_CRF = 20;

    /**
     * Render a specific variant from timeline
     */
    public function renderVariant(int $timelineId, string $variantId, ?callable $progressCallback = null): array
    {
        $timeline = DB::table('jackpot_timelines')->where('id', $timelineId)->first();
        
        if (!$timeline) {
            throw new RuntimeException('Timeline not found');
        }

        $timelineData = json_decode($timeline->timeline_data, true);
        
        // Find variant definition
        $variantDef = null;
        foreach ($timelineData['variants'] ?? [] as $v) {
            if ($v['id'] === $variantId) {
                $variantDef = $v;
                break;
            }
        }

        if (!$variantDef) {
            throw new RuntimeException("Variant {$variantId} not found in timeline");
        }

        // Create temp directory for this render
        $tempDir = sys_get_temp_dir() . '/render_' . uniqid();
        mkdir($tempDir, 0755, true);

        try {
            // Step 1: Prepare opening segment (0-3s)
            $openingPath = $this->renderSegment(
                $tempDir,
                'opening',
                $variantDef['opening'],
                0,
                3000,
                $timelineData['canvas']
            );

            // Step 2: Prepare body segments (3-15s)
            $bodyPath = $this->renderBodySegments(
                $tempDir,
                $timelineData['sharedBody'],
                $timelineData['canvas']
            );

            // Step 3: Extract and prepare audio (full 15s)
            $audioPath = $this->extractAudio(
                $tempDir,
                $timelineData['audio']
            );

            // Step 4: Concatenate opening + body with audio
            $finalPath = $this->concatenateSegments(
                $tempDir,
                [$openingPath, $bodyPath],
                $audioPath,
                $progressCallback
            );

            // Step 5: Upload to storage
            $outputKey = sprintf(
                'exports/%s/variant_%s_%s.mp4',
                $timeline->project_id,
                $variantId,
                time()
            );

            Storage::disk('local')->put($outputKey, file_get_contents($finalPath));

            // Generate poster frame
            $posterKey = $this->generatePoster($finalPath, $timeline->project_id, $variantId);

            return [
                'export_url' => $outputKey,
                'poster_url' => $posterKey,
                'duration_ms' => $timelineData['durationMs'],
                'file_size' => filesize($finalPath),
            ];

        } finally {
            // Cleanup temp files
            $this->cleanupDirectory($tempDir);
        }
    }

    /**
     * Render a single segment (opening or body part)
     */
    private function renderSegment(
        string $tempDir,
        string $name,
        array $segmentDef,
        int $outputStartMs,
        int $outputDurationMs,
        array $canvas
    ): string {
        $assetId = $segmentDef['assetId'] ?? null;
        if (!$assetId) {
            throw new RuntimeException("Missing assetId in segment {$name}");
        }

        $asset = DB::table('media_assets')->where('id', $assetId)->first();
        if (!$asset) {
            throw new RuntimeException("Asset {$assetId} not found");
        }

        $sourcePath = Storage::disk('local')->path($asset->object_key);
        $outputPath = "{$tempDir}/{$name}.mp4";

        // Extract timing
        $sourceInMs = $segmentDef['sourceInMs'] ?? 0;
        $durationMs = $segmentDef['durationMs'] ?? $outputDurationMs;
        
        $sourceInSec = $sourceInMs / 1000;
        $durationSec = $durationMs / 1000;

        // Build scale/crop filter based on 'fit' mode
        $fit = $segmentDef['fit'] ?? 'contain';
        $scaleFilter = $this->buildScaleFilter($asset, $canvas, $fit);

        // Build complete filter chain
        $vfilter = sprintf(
            "[0:v]%s,setsar=1,fps=%d,format=yuv420p[v]",
            $scaleFilter,
            $canvas['fps']
        );

        $result = Process::timeout(300)->run([
            'ffmpeg',
            '-ss', (string) $sourceInSec,
            '-t', (string) $durationSec,
            '-i', $sourcePath,
            '-filter_complex', $vfilter,
            '-map', '[v]',
            '-c:v', 'libx264',
            '-preset', self::OUTPUT_PRESET,
            '-crf', (string) self::OUTPUT_CRF,
            '-an', // No audio in segments
            '-y',
            $outputPath
        ]);

        if (!$result->successful()) {
            throw new RuntimeException("Segment render failed: " . $result->errorOutput());
        }

        return $outputPath;
    }

    /**
     * Render body segments (may be multiple clips)
     */
    private function renderBodySegments(string $tempDir, array $bodyDef, array $canvas): string
    {
        $segments = $bodyDef['segments'] ?? [];
        
        if (empty($segments)) {
            throw new RuntimeException('No body segments defined');
        }

        // For simplicity, render first segment as body
        // In production, would handle multiple segments and transitions
        $firstSegment = $segments[0];
        
        return $this->renderSegment(
            $tempDir,
            'body',
            $firstSegment,
            $firstSegment['startMs'],
            ($bodyDef['endMs'] - $bodyDef['startMs']),
            $canvas
        );
    }

    /**
     * Extract audio track
     */
    private function extractAudio(string $tempDir, array $audioDef): string
    {
        $assetId = $audioDef['assetId'] ?? null;
        if (!$assetId) {
            throw new RuntimeException('Audio asset not specified');
        }

        $asset = DB::table('media_assets')->where('id', $assetId)->first();
        if (!$asset) {
            throw new RuntimeException("Audio asset {$assetId} not found");
        }

        $sourcePath = Storage::disk('local')->path($asset->object_key);
        $outputPath = "{$tempDir}/audio.aac";

        $sourceInMs = $audioDef['sourceInMs'] ?? 0;
        $durationMs = $audioDef['durationMs'] ?? 15000;
        
        $sourceInSec = $sourceInMs / 1000;
        $durationSec = $durationMs / 1000;

        $result = Process::run([
            'ffmpeg',
            '-ss', (string) $sourceInSec,
            '-t', (string) $durationSec,
            '-i', $sourcePath,
            '-vn',
            '-c:a', 'aac',
            '-b:a', '192k',
            '-y',
            $outputPath
        ]);

        if (!$result->successful()) {
            throw new RuntimeException('Audio extraction failed: ' . $result->errorOutput());
        }

        return $outputPath;
    }

    /**
     * Concatenate video segments with audio
     */
    private function concatenateSegments(
        string $tempDir,
        array $videoPaths,
        string $audioPath,
        ?callable $progressCallback = null
    ): string {
        $outputPath = "{$tempDir}/final.mp4";

        // Create concat file list
        $concatFile = "{$tempDir}/concat.txt";
        $lines = array_map(fn($p) => "file '" . $p . "'", $videoPaths);
        file_put_contents($concatFile, implode("\n", $lines));

        // Concatenate videos, then add audio
        $result = Process::timeout(600)->run([
            'ffmpeg',
            '-f', 'concat',
            '-safe', '0',
            '-i', $concatFile,
            '-i', $audioPath,
            '-c:v', 'copy', // Copy video (already encoded)
            '-c:a', 'copy', // Copy audio
            '-shortest',
            '-movflags', '+faststart',
            '-y',
            $outputPath
        ]);

        if (!$result->successful()) {
            throw new RuntimeException('Concatenation failed: ' . $result->errorOutput());
        }

        return $outputPath;
    }

    /**
     * Build scale filter for fitting content to canvas
     */
    private function buildScaleFilter(object $asset, array $canvas, string $fit): string
    {
        $targetW = $canvas['width'];
        $targetH = $canvas['height'];

        if ($fit === 'cover') {
            // Cover: scale to fill, crop excess
            return "scale='iw*max({$targetW}/iw,{$targetH}/ih)':'ih*max({$targetW}/iw,{$targetH}/ih)',crop={$targetW}:{$targetH}";
        } elseif ($fit === 'contain') {
            // Contain: scale to fit, pad with black
            return "scale='iw*min({$targetW}/iw,{$targetH}/ih)':'ih*min({$targetW}/iw,{$targetH}/ih)',pad={$targetW}:{$targetH}:(ow-iw)/2:(oh-ih)/2:black";
        } else {
            // Default: stretch to fill
            return "scale={$targetW}:{$targetH}";
        }
    }

    /**
     * Generate poster thumbnail
     */
    private function generatePoster(string $videoPath, int $projectId, string $variantId): string
    {
        $posterKey = sprintf('exports/%d/variant_%s_poster.jpg', $projectId, $variantId);
        $tempPoster = sys_get_temp_dir() . '/poster_' . uniqid() . '.jpg';

        $result = Process::run([
            'ffmpeg',
            '-i', $videoPath,
            '-ss', '1.5', // Frame at 1.5s
            '-frames:v', '1',
            '-q:v', '2',
            '-y',
            $tempPoster
        ]);

        if ($result->successful() && file_exists($tempPoster)) {
            Storage::disk('local')->put($posterKey, file_get_contents($tempPoster));
            unlink($tempPoster);
            return $posterKey;
        }

        return '';
    }

    /**
     * Cleanup temporary directory
     */
    private function cleanupDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = glob($dir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($dir);
    }
}
