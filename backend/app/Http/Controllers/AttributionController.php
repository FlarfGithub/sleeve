<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttributionController extends Controller
{
    /**
     * Create campaign link for a variant
     */
    public function createLink(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer|exists:jackpot_projects,id',
            'variant_id' => 'required|string',
            'destination_type' => 'required|string|in:release_hub,ticket_page,artist_site',
            'destination_id' => 'nullable|integer',
        ]);

        $opaqueId = Str::random(16);

        $linkId = DB::table('campaign_links')->insertGetId([
            'project_id' => $data['project_id'],
            'variant_id' => $data['variant_id'],
            'opaque_id' => $opaqueId,
            'destination_type' => $data['destination_type'],
            'destination_id' => $data['destination_id'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'link_id' => $linkId,
            'short_url' => url("/r/{$opaqueId}"),
            'opaque_id' => $opaqueId,
        ], 201);
    }

    /**
     * Redirect through attribution tracking
     */
    public function redirect(Request $request, string $opaqueId)
    {
        $link = DB::table('campaign_links')
            ->where('opaque_id', $opaqueId)
            ->first();

        if (!$link) {
            abort(404, 'Link not found');
        }

        // Record visit event
        $eventId = Str::uuid();
        
        DB::table('campaign_events')->insert([
            'campaign_link_id' => $link->id,
            'event_type' => 'visit',
            'event_id' => $eventId,
            'event_data' => json_encode([
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'referrer' => $request->header('referer'),
            ]),
            'event_time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Determine destination URL
        $destinationUrl = match ($link->destination_type) {
            'release_hub' => url("/hub/release/{$link->destination_id}"),
            'ticket_page' => url("/tickets/event/{$link->destination_id}"),
            'artist_site' => url("/artist/{$link->destination_id}"),
            default => url('/'),
        };

        return redirect($destinationUrl);
    }

    /**
     * Record campaign event (play_start, play_3s, click_cta, etc.)
     */
    public function trackEvent(Request $request)
    {
        $data = $request->validate([
            'opaque_id' => 'required|string|size:16',
            'event_type' => 'required|string|in:play_start,play_3s,play_chorus,click_cta,reservation',
            'event_data' => 'array',
        ]);

        $link = DB::table('campaign_links')
            ->where('opaque_id', $data['opaque_id'])
            ->first();

        if (!$link) {
            return response()->json(['error' => 'Link not found'], 404);
        }

        $eventId = Str::uuid();

        DB::table('campaign_events')->insert([
            'campaign_link_id' => $link->id,
            'event_type' => $data['event_type'],
            'event_id' => $eventId,
            'event_data' => json_encode($data['event_data'] ?? []),
            'event_time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['tracked' => true]);
    }

    /**
     * Get analytics for a project
     */
    public function analytics(int $projectId)
    {
        $links = DB::table('campaign_links')
            ->where('project_id', $projectId)
            ->get();

        $variantStats = [];

        foreach ($links as $link) {
            if (!isset($variantStats[$link->variant_id])) {
                $variantStats[$link->variant_id] = [
                    'variant_id' => $link->variant_id,
                    'visits' => 0,
                    'play_starts' => 0,
                    'retained_3s' => 0,
                    'click_cta' => 0,
                    'reservations' => 0,
                ];
            }

            $events = DB::table('campaign_events')
                ->where('campaign_link_id', $link->id)
                ->select('event_type', DB::raw('count(*) as count'))
                ->groupBy('event_type')
                ->pluck('count', 'event_type');

            $variantStats[$link->variant_id]['visits'] += $events['visit'] ?? 0;
            $variantStats[$link->variant_id]['play_starts'] += $events['play_start'] ?? 0;
            $variantStats[$link->variant_id]['retained_3s'] += $events['play_3s'] ?? 0;
            $variantStats[$link->variant_id]['click_cta'] += $events['click_cta'] ?? 0;
            $variantStats[$link->variant_id]['reservations'] += $events['reservation'] ?? 0;
        }

        return response()->json([
            'project_id' => $projectId,
            'variants' => array_values($variantStats),
        ]);
    }
}
