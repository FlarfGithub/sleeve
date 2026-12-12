<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class CampaignAnalytics
{
    public static function trackVisit(string $link, string $source = 'organic'): void
    {
        $campaign = DB::table('campaign_links')->where('token', $link)->first();
        if (!$campaign) return;

        DB::table('campaign_events')->insert([
            'campaign_link_id' => $campaign->id,
            'event_type' => 'visit',
            'event_data' => json_encode(['source' => $source, 'user_agent' => request()->userAgent()]),
            'event_time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function trackClick(string $link, string $destination = 'release'): void
    {
        $campaign = DB::table('campaign_links')->where('token', $link)->first();
        if (!$campaign) return;

        DB::table('campaign_events')->insert([
            'campaign_link_id' => $campaign->id,
            'event_type' => 'click',
            'event_data' => json_encode(['destination' => $destination]),
            'event_time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function summary(int $campaignId): array
    {
        $events = DB::table('campaign_events')->where('campaign_link_id', $campaignId)->get();
        $visits = $events->where('event_type', 'visit')->count();
        $clicks = $events->where('event_type', 'click')->count();
        $reservations = $events->where('event_type', 'reservation')->count();

        return [
            'visits' => $visits,
            'clicks' => $clicks,
            'reservations' => $reservations,
            'ctr' => $visits > 0 ? round($clicks / $visits * 100, 2) : 0,
            'conversion_rate' => $clicks > 0 ? round($reservations / $clicks * 100, 2) : 0,
        ];
    }

    public static function adTestResults(int $releaseId, string $variantA, string $variantB): array
    {
        $summaryA = self::summary(DB::table('campaign_links')->where('release_id', $releaseId)->where('variant', $variantA)->value('id') ?? 0);
        $summaryB = self::summary(DB::table('campaign_links')->where('release_id', $releaseId)->where('variant', $variantB)->value('id') ?? 0);

        return [
            'variant_a' => array_merge(['variant' => $variantA], $summaryA),
            'variant_b' => array_merge(['variant' => $variantB], $summaryB),
            'winner' => $summaryA['ctr'] > $summaryB['ctr'] ? 'A' : 'B',
            'confidence' => min($summaryA['visits'], $summaryB['visits']) >= 100 ? 'high' : 'low',
        ];
    }
}
