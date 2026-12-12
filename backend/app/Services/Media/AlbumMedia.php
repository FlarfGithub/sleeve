<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessTimedOutException;

class AlbumMedia
{
    public function duration(UploadedFile $audio): int
    {
        // Never let a disguised playlist make network requests or follow other files.
        $probe = new Process([
            'ffprobe', '-v', 'error', '-protocol_whitelist', 'file', '-format_whitelist', 'mp3,wav,flac',
            '-select_streams', 'a:0', '-show_entries', 'stream=codec_type:format=duration',
            '-of', 'json', $audio->getRealPath(),
        ]);
        $probe->setTimeout(15);
        try {
            $probe->run();
        } catch (ProcessTimedOutException) {
            throw ValidationException::withMessages(['audio' => 'Audio analysis timed out.']);
        }
        abort_if($probe->getExitCode() === 127, 503, 'FFprobe is required.');
        $info = json_decode($probe->getOutput(), true);
        $ms = (int) round((float) ($info['format']['duration'] ?? 0) * 1000);
        if (! $probe->isSuccessful() || ($info['streams'][0]['codec_type'] ?? null) !== 'audio' || $ms < 1 || $ms > 3600000) {
            throw ValidationException::withMessages(['audio' => 'Choose a valid audio track up to one hour long.']);
        }

        return $ms;
    }

    public function send(?string $path): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => mime_content_type($disk->path($path)),
        ])->setPrivate();
    }
}