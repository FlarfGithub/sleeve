<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class AssetIngestService
{
    private const ALLOWED_MIME_TYPES = [
        'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/wave',
        'video/mp4', 'video/quicktime', 'video/x-msvideo',
        'image/png', 'image/jpeg', 'image/jpg',
    ];

    private const MAX_FILE_SIZE = 500 * 1024 * 1024; // 500 MB

    /**
     * Ingest a media file and create asset record
     */
    public function ingest(
        UploadedFile $file,
        int $artistId,
        ?int $releaseId,
        string $role,
        bool $rightsConsent = false
    ): array {
        // Validate
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new RuntimeException('File exceeds maximum size of 500MB');
        }

        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES)) {
            throw new RuntimeException("Unsupported MIME type: {$mimeType}");
        }

        // Calculate SHA-256
        $hash = hash_file('sha256', $file->getRealPath());

        // Check if asset already exists
        $existing = DB::table('media_assets')->where('sha256', $hash)->first();
        if ($existing) {
            return [
                'asset_id' => $existing->id,
                'existed' => true,
                'object_key' => $existing->object_key,
            ];
        }

        // Extract metadata with ffprobe
        $metadata = $this->extractMetadata($file->getRealPath());

        // Generate object key
        $extension = $file->getClientOriginalExtension() ?: $this->guessExtension($mimeType);
        $objectKey = sprintf(
            'assets/%d/%s/%s.%s',
            $artistId,
            $role,
            $hash,
            $extension
        );

        // Upload to storage
        Storage::disk('local')->putFileAs(
            dirname($objectKey),
            $file,
            basename($objectKey),
            'private'
        );

        // Create asset record
        $assetId = DB::table('media_assets')->insertGetId([
            'artist_id' => $artistId,
            'release_id' => $releaseId,
            'role' => $role,
            'sha256' => $hash,
            'object_key' => $objectKey,
            'mime_type' => $mimeType,
            'duration_ms' => $metadata['duration_ms'] ?? null,
            'width' => $metadata['width'] ?? null,
            'height' => $metadata['height'] ?? null,
            'orientation' => $metadata['orientation'] ?? null,
            'fps' => $metadata['fps'] ?? null,
            'codec' => $metadata['codec'] ?? null,
            'language' => $metadata['language'] ?? null,
            'rights_consent' => $rightsConsent,
            'revision' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'asset_id' => $assetId,
            'existed' => false,
            'object_key' => $objectKey,
            'metadata' => $metadata,
        ];
    }

    /**
     * Extract metadata using ffprobe
     */
    public function extractMetadata(string $filePath): array
    {
        $result = Process::run([
            'ffprobe',
            '-v', 'error',
            '-show_streams',
            '-show_format',
            '-of', 'json',
            $filePath
        ]);

        if (!$result->successful()) {
            throw new RuntimeException('FFprobe failed: ' . $result->errorOutput());
        }

        $data = json_decode($result->output(), true);
        
        $metadata = [];

        // Extract format info
        if (isset($data['format']['duration'])) {
            $metadata['duration_ms'] = (int) round($data['format']['duration'] * 1000);
        }

        // Find video and audio streams
        $videoStream = null;
        $audioStream = null;

        foreach ($data['streams'] ?? [] as $stream) {
            if ($stream['codec_type'] === 'video' && !$videoStream) {
                $videoStream = $stream;
            }
            if ($stream['codec_type'] === 'audio' && !$audioStream) {
                $audioStream = $stream;
            }
        }

        // Video metadata
        if ($videoStream) {
            $metadata['width'] = $videoStream['width'] ?? null;
            $metadata['height'] = $videoStream['height'] ?? null;
            $metadata['codec'] = $videoStream['codec_name'] ?? null;

            if (isset($videoStream['r_frame_rate'])) {
                // Parse "30/1" or "30000/1001" format
                $parts = explode('/', $videoStream['r_frame_rate']);
                if (count($parts) === 2 && $parts[1] > 0) {
                    $metadata['fps'] = round($parts[0] / $parts[1], 3);
                }
            }

            // Determine orientation
            $width = $metadata['width'] ?? 0;
            $height = $metadata['height'] ?? 0;
            if ($width && $height) {
                if ($height > $width) {
                    $metadata['orientation'] = 'portrait';
                } elseif ($width > $height) {
                    $metadata['orientation'] = 'landscape';
                } else {
                    $metadata['orientation'] = 'square';
                }
            }
        }

        // Audio metadata
        if ($audioStream && !$videoStream) {
            $metadata['codec'] = $audioStream['codec_name'] ?? null;
        }

        return $metadata;
    }

    /**
     * Generate proxy for video analysis (540p)
     */
    public function generateProxy(int $assetId): ?string
    {
        $asset = DB::table('media_assets')->where('id', $assetId)->first();
        if (!$asset || !str_starts_with($asset->mime_type, 'video/')) {
            return null;
        }

        $sourcePath = Storage::disk('local')->path($asset->object_key);
        $proxyKey = str_replace('.', '_proxy.', $asset->object_key);
        $proxyPath = Storage::disk('local')->path($proxyKey);

        // Generate 540p proxy with FFmpeg
        $result = Process::run([
            'ffmpeg',
            '-i', $sourcePath,
            '-vf', 'scale=-2:540',
            '-c:v', 'libx264',
            '-preset', 'fast',
            '-crf', '23',
            '-c:a', 'aac',
            '-b:a', '128k',
            '-movflags', '+faststart',
            '-y',
            $proxyPath
        ]);

        if (!$result->successful()) {
            throw new RuntimeException('Proxy generation failed: ' . $result->errorOutput());
        }

        return $proxyKey;
    }

    private function guessExtension(string $mimeType): string
    {
        return match ($mimeType) {
            'audio/mpeg' => 'mp3',
            'audio/wav', 'audio/x-wav', 'audio/wave' => 'wav',
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/x-msvideo' => 'avi',
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            default => 'bin',
        };
    }
}
