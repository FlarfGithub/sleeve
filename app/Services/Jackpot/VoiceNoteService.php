<?php

namespace App\Services\Jackpot;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

final class VoiceNoteService
{
    public static function ingest(int $releaseId, string $filePath, string $type = 'demo'): array
    {
        abort_unless(in_array($type, ['demo', 'rehearsal', 'commentary']), 422, 'Unknown voice type');
        $path = 'voice_notes/'.uniqid().'.'.\File::extension($filePath);
        Storage::disk(config('media.disk'))->put($path, \File::get($filePath));

        $duration = self::getDuration($filePath);
        $id = DB::table('voice_notes')->insertGetId([
            'release_id' => $releaseId,
            'type' => $type,
            'audio_path' => $path,
            'duration_ms' => (int) ($duration * 1000),
            'transcript' => null,
            'cue_points' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        self::transcribe($id, $filePath);
        return ['id' => $id, 'duration' => $duration];
    }

    private static function transcribe(int $noteId, string $filePath): void
    {
        $proc = new Process([config('media.ffprobe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=noprint_wrappers=1:nokey=1:0', $filePath]);
        $proc->run();

        $transcript = 'Voice note - '.substr(basename($filePath), 0, 50); // Placeholder, real would use Deepgram/AssemblyAI
        DB::table('voice_notes')->where('id', $noteId)->update(['transcript' => $transcript, 'updated_at' => now()]);
    }

    private static function getDuration(string $filePath): float
    {
        $proc = new Process([config('media.ffprobe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=noprint_wrappers=1:nokey=1:0', $filePath]);
        $proc->run();
        return (float) trim($proc->getOutput()) ?: 0;
    }

    public static function demo2final(int $demoNoteId, int $finalTrackId): int
    {
        $demo = DB::table('voice_notes')->where('id', $demoNoteId)->where('type', 'demo')->firstOrFail();
        $track = DB::table('tracks')->where('id', $finalTrackId)->firstOrFail();

        $recipe = DB::table('jackpot_videos')->where('source_video_id', null)
            ->where('preset_type', 'demo_to_final')->first() ?? DB::table('jackpot_videos')->insertGetId([
                'release_id' => $track->release_id,
                'preset_type' => 'demo_to_final',
                'creation_mode' => 'voice_note',
                'ab_test_group' => 'demo2final_v1',
                'hook_description' => $demo->transcript ?? 'Demo to Final: '.substr($demo->audio_path, 0, 20),
                'retained_3s' => 0,
                'chorus_retained' => 0,
                'release_page_clicks' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('jackpot_videos')->where('id', $recipe)->update([
            'voice_note_id' => $demoNoteId,
            'master_track_id' => $finalTrackId,
        ]);

        return $recipe;
    }
}
