<?php

namespace App\Services\Jackpot;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class VideoRenderService
{
    public function renderVariant(int $timelineId, string $variantId, ?callable $progressCallback = null): array
    {
        $timeline = DB::table('jackpot_timelines as t')->join('jackpot_projects as p', 't.project_id', '=', 'p.id')
            ->join('releases as r', 'p.release_id', '=', 'r.id')->where('t.id', $timelineId)
            ->first(['t.*', 'p.release_id', 'r.artist_id']);
        if (!$timeline || $timeline->recipe_type !== 'moving_sleeve' || !in_array($variantId, ['A', 'B'], true)) {
            throw new RuntimeException('Unsupported timeline or variant');
        }
        $definition = json_decode($timeline->timeline_data, true, flags: JSON_THROW_ON_ERROR);
        $variant = collect($definition['variants'])->firstWhere('id', $variantId);
        if (!$variant) throw new RuntimeException('Missing variant');
        $master = $this->asset($timeline, $definition['audio']['assetId'], 'master', ['audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/wave']);
        $cover = $this->asset($timeline, $variant['opening']['assetId'], 'cover', ['image/jpeg', 'image/jpg', 'image/png']);
        $cue = (int) $definition['audio']['sourceInMs'];
        if ($cue < 0 || $cue + 15000 > $master->duration_ms) throw new RuntimeException('Invalid audio range');
        $directory = sys_get_temp_dir().'/sleeve-'.bin2hex(random_bytes(16));
        if (!mkdir($directory, 0700)) throw new RuntimeException('Could not create render directory');
        $output = $directory.'/preview.mp4';
        $disk = Storage::disk('local');
        // Variant B moves the intact artwork during the opening only. Both variants
        // share the exact same canvas, body, audio cue and total duration.
        $y = $variantId === 'B' ? '(H-h)/2+120*max(0,1-t/3)' : '(H-h)/2';
        $filter = "[0:v]scale=900:900:force_original_aspect_ratio=decrease:force_divisible_by=2,setsar=1[art];"
            ."color=c=0x101f3e:s=1080x1920:r=30:d=15[bg];"
            ."[bg][art]overlay=x=(W-w)/2:y='$y':shortest=1,format=yuv420p[v]";
        try {
            if ($progressCallback) $progressCallback(10);
            $result = Process::timeout(240)->run([
                'ffmpeg', '-nostdin', '-hide_banner', '-loglevel', 'error', '-max_alloc', '134217728',
                '-filter_complex_threads', '2', '-threads', '2', '-protocol_whitelist', 'file',
                '-loop', '1', '-framerate', '30', '-i', $disk->path($cover->object_key),
                '-protocol_whitelist', 'file', '-ss', (string) ($cue / 1000), '-i', $disk->path($master->object_key),
                '-filter_complex', $filter, '-map', '[v]', '-map', '1:a:0', '-map_metadata', '-1', '-map_chapters', '-1',
                '-t', '15', '-c:v', 'libx264', '-threads', '2', '-preset', 'veryfast', '-crf', '20',
                '-c:a', 'aac', '-b:a', '192k', '-movflags', '+faststart', '-y', $output,
            ]);
            if (!$result->successful() || !is_file($output)) {
                throw new RuntimeException('FFmpeg render failed: '.$result->errorOutput());
            }
            if ($progressCallback) $progressCallback(90);
            $key = 'exports/'.$timeline->project_id.'/variant_'.$variantId.'_'.Str::uuid().'.mp4';
            $stream = fopen($output, 'rb');
            if (!$stream) throw new RuntimeException('Could not read render output');
            try {
                if (!$disk->put($key, $stream, ['visibility' => 'private'])) throw new RuntimeException('Could not save render');
            } finally { fclose($stream); }
            return ['export_url' => $key, 'poster_url' => null, 'duration_ms' => 15000, 'file_size' => filesize($output)];
        } finally {
            if (is_file($output)) unlink($output);
            rmdir($directory);
        }
    }

    private function asset(object $timeline, int $id, string $role, array $mimes): object
    {
        $asset = DB::table('media_assets')->where('id', $id)->where('release_id', $timeline->release_id)
            ->where('artist_id', $timeline->artist_id)->where('role', $role)->where('rights_consent', true)
            ->whereIn('mime_type', $mimes)->first();
        if (!$asset || !Storage::disk('local')->exists($asset->object_key)) throw new RuntimeException('Media unavailable');
        return $asset;
    }
}
