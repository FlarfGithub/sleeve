<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;

final class AppDownloadController extends Controller
{
    public static function filename(string $platform): string
    {
        return 'Sleeve-Studio-'.config('downloads.version').'-'.config("downloads.packages.$platform.suffix");
    }

    private static function path(string $platform): string
    {
        return config('downloads.directory').DIRECTORY_SEPARATOR.self::filename($platform);
    }

    public static function packages(): array
    {
        $available = [];
        foreach (config('downloads.packages') as $platform => $package) {
            $file = self::path($platform);
            $hasLocalFile = is_file($file) && is_readable($file) && filesize($file) > 0;
            $remoteUrl = $package['url'] ?? null;
            $hasRemoteUrl = is_string($remoteUrl) && $remoteUrl !== '';

            if ($hasLocalFile || $hasRemoteUrl) {
                $available[] = [
                    'platform' => $platform, 'name' => $package['name'], 'bytes' => $hasLocalFile ? filesize($file) : 0,
                    'url' => route('app.download', $platform, false),
                ];
            }
        }

        return $available;
    }

    public function __invoke(string $platform): BinaryFileResponse|RedirectResponse
    {
        $file = self::path($platform);

        if (is_file($file) && is_readable($file) && filesize($file) > 0) {
            return response()->download($file, self::filename($platform), [
                'Content-Type' => config("downloads.packages.$platform.mime"),
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-cache',
            ]);
        }

        $remoteUrl = config("downloads.packages.$platform.url");
        abort_unless(is_string($remoteUrl) && $remoteUrl !== '', 404);

        return redirect()->away($remoteUrl);
    }
}
