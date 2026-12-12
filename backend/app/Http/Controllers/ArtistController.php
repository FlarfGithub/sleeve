<?php

namespace App\Http\Controllers;

use App\Services\ArtistDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

final class ArtistController extends Controller
{
    public function page(Request $request, string $token)
    {
        $artist = DB::table('artists')->whereNotNull('user_id')->where('website_token', $token)
            ->firstOrFail(['id', 'name', 'website_design', 'bio']);

        return Inertia::render('Artist', $this->content($artist))
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function settings(Request $request)
    {
        $artist = DB::table('artists')->where('user_id', $request->user()->id)
            ->first(['id', 'name', 'website_design', 'bio', 'website_token']);

        return Inertia::render('ArtistSettings', [
            ...$this->content($artist),
            'url' => $this->url($artist?->website_token),
        ]);
    }

    private function content(?object $artist): array
    {
        if (! $artist) {
            return ['design' => ArtistDesign::read(null, []), 'profile' => ['name' => '', 'bio' => null], 'releases' => [], 'events' => []];
        }

        // Only link through the current public pages, never through workspace assets or exports.
        $releases = DB::table('releases as r')->join('release_hubs as h', 'r.id', '=', 'h.release_id')
            ->where('r.artist_id', $artist->id)->where('r.published', true)
            ->orderByDesc('h.published_at')->orderByDesc('r.id')
            ->get(['r.title', 'r.release_type', 'h.visual_identity', 'h.public_token'])
            ->map(fn ($row) => ['title' => $row->title, 'type' => $row->release_type,
                'identity' => json_decode($row->visual_identity ?? 'null', true), 'url' => '/hub/'.$row->public_token]);

        // Match TicketController::page, including the free tier requirement.
        $events = DB::table('events')->where('artist_id', $artist->id)
            ->where('status', 'published')->whereNotNull('public_token')->where('is_crowdfunded', false)
            ->whereExists(fn ($tier) => $tier->select('id')->from('ticket_tiers')
                ->whereColumn('event_id', 'events.id')->where('price_eur', 0))
            ->orderBy('event_date')->orderBy('id')
            ->get(['title', 'event_date', 'city', 'venue_name', 'public_token'])
            ->map(fn ($row) => [
                'title' => $row->title, 'date' => $row->event_date, 'city' => $row->city,
                'venue' => $row->venue_name, 'url' => '/events/'.$row->public_token,
            ]);

        return ['design' => ArtistDesign::read($artist->website_design, $releases->pluck('url')->all()),
            'profile' => ['name' => $artist->name, 'bio' => $artist->bio], 'releases' => $releases, 'events' => $events];
    }

    public function update(Request $request): array
    {
        $profile = $request->validate(['name' => 'required|string|max:120', 'bio' => 'present|nullable|string|max:1200']);
        $userId = $request->user()->id;

        return DB::transaction(function () use ($profile, $userId, $request) {
            // Serialize first-time creation with release and ticket creation.
            DB::table('users')->where('id', $userId)->lockForUpdate()->firstOrFail();
            $artist = DB::table('artists')->where('user_id', $userId)->lockForUpdate()->first();
            $values = [...$profile, 'updated_at' => now()];
            if ($request->has('design')) {
                $values['website_design'] = ArtistDesign::validate($request, $artist?->id);
            }
            if ($artist) {
                DB::table('artists')->where('id', $artist->id)->update($values);
            } else {
                DB::table('artists')->insert([
                    ...$values, 'user_id' => $userId, 'created_at' => now(),
                    'slug' => Str::slug($profile['name']).'-'.Str::lower(Str::random(12)),
                ]);
            }

            return ['profile' => $profile, 'url' => $this->url($artist?->website_token)];
        });
    }

    public function publish(Request $request): array
    {
        $request->validate(['publication_consent' => 'required|accepted']);

        return DB::transaction(function () use ($request) {
            $artist = DB::table('artists')->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            $token = $artist->website_token ?? Str::random(32);
            if (! $artist->website_token) {
                DB::table('artists')->where('id', $artist->id)->update(['website_token' => $token, 'updated_at' => now()]);
            }

            return ['url' => $this->url($token)];
        });
    }

    public function unpublish(Request $request): array
    {
        DB::table('artists')->where('user_id', $request->user()->id)->update(['website_token' => null, 'updated_at' => now()]);

        return ['url' => null];
    }

    private function url(?string $token): ?string
    {
        return $token ? route('artist.page', $token, false) : null;
    }
}