<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ArtistSiteController extends Controller
{
    public function site(Request $request)
    {
        $user = $request->user();
        $artist = DB::table('artists')->where('user_id', $user->id)->first();
        abort_unless($artist, 404);

        $config = DB::table('website_configs')->where('artist_id', $artist->id)
            ->orderByDesc('version_number')->first();

        return [
            'blocks' => $config ? json_decode($config->theme_config ?? '[]', true) : [
                ['kind' => 'hero', 'order' => 0],
                ['kind' => 'bio', 'order' => 1, 'text' => 'Independent artist creating stories through sound.'],
                ['kind' => 'events', 'order' => 2],
                ['kind' => 'merch', 'order' => 3],
                ['kind' => 'cta', 'order' => 4, 'text' => 'Follow'],
            ],
        ];
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'blocks' => 'required|array|max:10',
            'blocks.*.kind' => 'required|in:hero,bio,events,merch,cta',
            'blocks.*.order' => 'required|integer|min:0',
            'blocks.*.text' => 'nullable|string|max:200',
            'blocks.*.color' => 'nullable|regex:/^#[0-9a-f]{6}$/i',
            'blocks.*.hidden' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $artist = DB::table('artists')->where('user_id', $user->id)->firstOrFail();

        $version = (DB::table('website_configs')->where('artist_id', $artist->id)
            ->max('version_number') ?? 0) + 1;

        DB::table('website_configs')->insert([
            'artist_id' => $artist->id,
            'version_number' => $version,
            'update_mode' => 'manual',
            'primary_cta' => $data['blocks'][count($data['blocks']) - 1]['text'] ?? 'Follow',
            'theme_config' => json_encode($data['blocks']),
            'protected_blocks' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['version' => $version];
    }
}
