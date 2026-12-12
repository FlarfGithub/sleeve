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
        if (!$rightsConsent) {
            throw new RuntimeException('Rights consent is required.');
        }
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new RuntimeException('File exceeds maximum size of 500MB');
        }

        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES)) {
            throw new RuntimeException("Unsupported MIME type: {$mimeType}");
        }

        $type = match ($role) {
            'master', 'voice_note', 'early_demo' => 'audio/',
            'cover' => 'image/',
            'music_video', 'bts', 'phone_clip' => 'video/',
            default => '',
        };
        if (!str_starts_with($mimeType, $type)) {
            throw new RuntimeException('File type does not match the selected role.');
        }

        // Calculate SHA-256
        $hash = hash_file('sha256', $file->getRealPath());

        // Check if asset already exists
        $existing = DB::table('media_assets')->where('sha256', $hash)->first();
        if ($existing) {
            if ($existing->artist_id !== $artistId || $existing->release_id !== $releaseId || $existing->role !== $role) {
                throw new RuntimeException('File already registered for a different release or role.');
            }
            if (!$existing->rights_consent) {
                DB::table('media_assets')->where('id', $existing->id)->update(['rights_consent' => true, 'updated_at' => now()]);
            }
            return [
                'asset_id' => $existing->id,
                'existed' => true,
                'metadata' => (array) array_intersect_key((array) $existing, array_flip(['duration_ms', 'width', 'height', 'fps', 'codec', 'orientation'])),
                'object_key' => $existing->object_key,
            ];
        }

        // Extract metadata with ffprobe
        $metadata = $this->extractMetadata($file->getRealPath());

        if (($type === 'audio/' && empty($metadata['duration_ms'])) ||
            (in_array($type, ['image/', 'video/']) && empty($metadata['width'])) ||
            ($type === 'video/' && empty($metadata['duration_ms']))) {
            throw new RuntimeException('Missing or invalid media stream.');
        }

        // Generate object key
        $extension = $this->guessExtension($mimeType);
        $objectKey = sprintf(
            'assets/%d/%s/%s.%s',
            $artistId,
            $role,
            $hash,
            $extension
        );

        // Upload to storage
        if (!Storage::disk('local')->putFileAs(
            dirname($objectKey),
            $file,
            basename($objectKey),
            'private'
        )) {
            throw new RuntimeException('Could not store media.');
        }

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
            '-protocol_whitelist', 'file',
            '-show_streams',
            '-show_format',
            '-of', 'json',
            $filePath
        ]);

        if (!$result->successful()) {
            throw new RuntimeException('Unable to read media.');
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
            if ($stream['codec_type'] === 'video' && empty($stream['disposition']['attached_pic']) && !$videoStream) {
                $videoStream = $stream;
            }
            if ($stream['codec_type'] === 'audio' && !$audioStream) {
                $audioStream = $stream;
            }
        }

        $duration = $videoStream['duration'] ?? $audioStream['duration'] ?? null;
        if (is_numeric($duration)) {
            $metadata['duration_ms'] = (int) round($duration * 1000);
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
            '-protocol_whitelist', 'file', '-i', $sourcePath,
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
