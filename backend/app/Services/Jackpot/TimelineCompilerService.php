<?php

namespace App\Services\Jackpot;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class TimelineCompilerService
{
    /**
     * Compile timeline JSON structure for a recipe and assets
     */
    public function compile(
        int $projectId,
        string $recipeType,
        array $assetSelections,
        array $musicCues = [],
        array $captions = []
    ): array {
        $recipe = RecipeRegistry::get($recipeType);
        
        if (!$recipe) {
            throw new RuntimeException("Unknown recipe type: {$recipeType}");
        }

        $project = DB::table('jackpot_projects')->where('id', $projectId)->first();
        if (!$project) {
            throw new RuntimeException('Project not found');
        }

        // Build timeline structure based on recipe
        $timeline = [
            'schemaVersion' => 1,
            'releaseRevisionId' => $project->revision_id,
            'recipeType' => $recipeType,
            'durationMs' => $recipe['duration_ms'],
            'canvas' => [
                'width' => 1080,
                'height' => 1920,
                'fps' => 30,
            ],
            'audio' => $this->buildAudioTrack($assetSelections, $musicCues),
            'sharedBody' => $this->buildSharedBody($recipeType, $assetSelections, $musicCues),
            'variants' => $this->buildVariants($recipeType, $assetSelections),
            'captions' => $captions,
        ];

        return $timeline;
    }

    /**
     * Build audio track definition
     */
    private function buildAudioTrack(array $assetSelections, array $musicCues): array
    {
        $masterAsset = $assetSelections['master'] ?? null;
        
        if (!$masterAsset) {
            throw new RuntimeException('Master audio is required');
        }

        // Default to starting at chorus if specified, otherwise at the beginning
        $startMs = $musicCues['chorus_start_ms'] ?? 0;

        return [
            'assetId' => $masterAsset['id'],
            'sourceInMs' => $startMs,
            'durationMs' => 15000,
        ];
    }

    /**
     * Build shared body (3s to 15s) - common across all variants
     */
    private function buildSharedBody(string $recipeType, array $assetSelections, array $musicCues): array
    {
        $segments = [];

        switch ($recipeType) {
            case 'moving_sleeve':
                // Show cover with possible animation
                $coverAsset = $assetSelections['cover'] ?? null;
                if ($coverAsset) {
                    $segments[] = [
                        'assetId' => $coverAsset['id'],
                        'startMs' => 3000,
                        'durationMs' => 12000,
                        'fit' => 'contain',
                    ];
                }
                break;

            case 'music_video_ab':
            case 'personal_commentary':
                // Use main video content
                $videoAsset = $assetSelections['music_video'] ?? null;
                if ($videoAsset) {
                    $segments[] = [
                        'assetId' => $videoAsset['id'],
                        'sourceInMs' => ($musicCues['chorus_start_ms'] ?? 41000),
                        'startMs' => 3000,
                        'durationMs' => 9000,
                        'fit' => 'cover',
                    ];
                }
                break;

            case 'demo_to_final':
                // Show master/final version
                $coverAsset = $assetSelections['cover'] ?? null;
                if ($coverAsset) {
                    $segments[] = [
                        'assetId' => $coverAsset['id'],
                        'startMs' => 3000,
                        'durationMs' => 9000,
                        'fit' => 'contain',
                    ];
                }
                break;

            default:
                // Default: show cover
                $coverAsset = $assetSelections['cover'] ?? null;
                if ($coverAsset) {
                    $segments[] = [
                        'assetId' => $coverAsset['id'],
                        'startMs' => 3000,
                        'durationMs' => 9000,
                        'fit' => 'contain',
                    ];
                }
        }

        // Add CTA in last 3 seconds
        return [
            'startMs' => 3000,
            'endMs' => 15000,
            'segments' => $segments,
            'cta' => [
                'text' => 'Listen now',
                'startMs' => 12000,
                'destinationId' => 'hub_release_' . ($assetSelections['release_id'] ?? 1),
            ],
        ];
    }

    /**
     * Build A/B variant openings (0s to 3s)
     */
    private function buildVariants(string $recipeType, array $assetSelections): array
    {
        $variants = [];

        switch ($recipeType) {
            case 'moving_sleeve':
                // Variant A: Cover only
                // Variant B: Cover with animated background
                $coverAsset = $assetSelections['cover'] ?? null;
                if ($coverAsset) {
                    $variants[] = [
                        'id' => 'A',
                        'opening' => [
                            'assetId' => $coverAsset['id'],
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'contain',
                        ],
                    ];
                    $variants[] = [
                        'id' => 'B',
                        'opening' => [
                            'assetId' => $coverAsset['id'],
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'contain',
                            'effect' => 'slide_up',
                        ],
                    ];
                }
                break;

            case 'music_video_ab':
                // Variant A: Setup scene
                // Variant B: Reveal scene
                $videoAsset = $assetSelections['music_video'] ?? null;
                if ($videoAsset) {
                    $variants[] = [
                        'id' => 'A',
                        'opening' => [
                            'assetId' => $videoAsset['id'],
                            'sourceInMs' => 38000, // Setup
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'cover',
                        ],
                    ];
                    $variants[] = [
                        'id' => 'B',
                        'opening' => [
                            'assetId' => $videoAsset['id'],
                            'sourceInMs' => 45000, // Reveal (~7s later)
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'cover',
                        ],
                    ];
                }
                break;

            case 'phone_montage':
                // Different phone clips
                $phoneAsset = $assetSelections['phone_clip'] ?? null;
                if ($phoneAsset) {
                    $variants[] = [
                        'id' => 'A',
                        'opening' => [
                            'assetId' => $phoneAsset['id'],
                            'sourceInMs' => 0,
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'cover',
                        ],
                    ];
                    $variants[] = [
                        'id' => 'B',
                        'opening' => [
                            'assetId' => $phoneAsset['id'],
                            'sourceInMs' => 5000,
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'cover',
                        ],
                    ];
                }
                break;

            default:
                // Default fallback: use cover or first available video
                $asset = $assetSelections['cover'] ?? $assetSelections['music_video'] ?? null;
                if ($asset) {
                    $variants[] = [
                        'id' => 'A',
                        'opening' => [
                            'assetId' => $asset['id'],
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'contain',
                        ],
                    ];
                    $variants[] = [
                        'id' => 'B',
                        'opening' => [
                            'assetId' => $asset['id'],
                            'startMs' => 0,
                            'durationMs' => 3000,
                            'fit' => 'contain',
                            'effect' => 'fade_in',
                        ],
                    ];
                }
        }

        return $variants;
    }

    /**
     * Save timeline to database
     */
    public function saveTimeline(int $projectId, array $timelineData, string $recipeType): int
    {
        // Calculate hash for caching
        $canonicalJson = json_encode($timelineData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $hash = hash('sha256', $canonicalJson);

        // Check if identical timeline exists
        $existing = DB::table('jackpot_timelines')
            ->where('project_id', $projectId)
            ->where('timeline_hash', $hash)
            ->first();

        if ($existing) {
            return $existing->id;
        }

        // Get next revision number
        $maxRevision = DB::table('jackpot_timelines')
            ->where('project_id', $projectId)
            ->max('revision') ?? 0;

        return DB::table('jackpot_timelines')->insertGetId([
            'project_id' => $projectId,
            'revision' => $maxRevision + 1,
            'schema_version' => $timelineData['schemaVersion'] ?? 1,
            'recipe_type' => $recipeType,
            'timeline_data' => json_encode($timelineData),
            'timeline_hash' => $hash,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
