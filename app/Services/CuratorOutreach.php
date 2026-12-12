<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class CuratorOutreach
{
    private const CURATORS = [
        ['name' => 'Indie Vibes Daily', 'genre' => 'indie', 'mood' => 'chill', 'language' => 'en', 'followers' => 150000, 'submission_url' => 'https://example.com/submit'],
        ['name' => 'Fresh Electronic', 'genre' => 'electronic', 'mood' => 'energetic', 'language' => 'en', 'followers' => 200000, 'submission_url' => 'https://example.com/submit'],
        ['name' => 'Lo-Fi Beats', 'genre' => 'lo-fi', 'mood' => 'relaxed', 'language' => 'en', 'followers' => 300000, 'submission_url' => 'https://example.com/submit'],
    ];

    public static function findMatches(object $release, array $filters = []): array
    {
        $genre = $filters['genre'] ?? 'indie';
        $mood = $filters['mood'] ?? 'chill';
        $language = $filters['language'] ?? 'en';

        $matches = collect(self::CURATORS)->filter(function ($c) use ($genre, $mood, $language) {
            $genreMatch = str_contains(strtolower($c['genre']), strtolower($genre));
            $moodMatch = str_contains(strtolower($c['mood']), strtolower($mood));
            $langMatch = $c['language'] === $language;
            return $genreMatch && $moodMatch && $langMatch;
        })->map(fn ($c) => array_merge($c, ['match_score' => rand(80, 99)]))->values();

        return $matches->toArray();
    }

    public static function draftPitch(int $releaseId, int $curatorId, object $curator): string
    {
        $release = DB::table('releases')->where('id', $releaseId)->first();
        $artist = DB::table('artists')->where('id', $release->artist_id)->first();

        return "Hi {$curator['name']},\n\n"
            . "I think my track '{$release->title}' would be a great fit for your playlist.\n\n"
            . "It's a {$curator['genre']} track with a {$curator['mood']} vibe, released on ".date('M d, Y').".\n\n"
            . "You can listen here: ".url('/demo/release/'.$releaseId)."\n\n"
            . "Let me know if you're interested.\n\n"
            . "Best,\n{$artist->name}";
    }

    public static function submitPitch(int $releaseId, int $curatorId, string $pitch): int
    {
        $id = DB::table('curator_pitches')->insertGetId([
            'release_id' => $releaseId,
            'curator_id' => $curatorId,
            'curator_name' => 'Curator '.$curatorId,
            'pitch_text' => $pitch,
            'status' => 'submitted',
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return $id;
    }

    public static function trackStatus(int $pitchId): array
    {
        $pitch = DB::table('curator_pitches')->where('id', $pitchId)->first();
        $statuses = ['submitted' => 'Submitted', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'no_response' => 'No Response'];
        return [
            'id' => $pitch->id,
            'curator' => $pitch->curator_name,
            'status' => $pitch->status,
            'status_label' => $statuses[$pitch->status] ?? 'Unknown',
            'submitted_at' => $pitch->submitted_at,
        ];
    }
}
