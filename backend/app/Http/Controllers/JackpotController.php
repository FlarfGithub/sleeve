<?php

namespace App\Http\Controllers;

use App\Jobs\RenderVariantJob;
use App\Services\Jackpot\RecipeRegistry;
use App\Services\Jackpot\TimelineCompilerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JackpotController extends Controller
{
    /**
     * Generate Jackpot project for a release
     */
    public function generate(Request $request, int $releaseId)
    {
        $data = $request->validate([
            'recipe_type' => 'required|string',
            'asset_selections' => 'required|array',
            'music_cues' => 'array',
            'captions' => 'array',
        ]);

        // Verify recipe is available for this release
        $availableRecipes = RecipeRegistry::getAvailableRecipes($releaseId);
        $recipeTypes = array_column($availableRecipes, 'type');

        if (!in_array($data['recipe_type'], $recipeTypes)) {
            return response()->json([
                'error' => 'Recipe not available for this release',
                'available_recipes' => $availableRecipes,
            ], 422);
        }

        // Create or get project
        $revisionId = 'rel_' . $releaseId . '_v' . time();

        $projectId = DB::table('jackpot_projects')->insertGetId([
            'release_id' => $releaseId,
            'revision_id' => $revisionId,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Compile timeline
        $compiler = new TimelineCompilerService();
        $timeline = $compiler->compile(
            $projectId,
            $data['recipe_type'],
            $data['asset_selections'],
            $data['music_cues'] ?? [],
            $data['captions'] ?? []
        );

        $timelineId = $compiler->saveTimeline($projectId, $timeline, $data['recipe_type']);

        // Create render jobs for all variants
        $renderJobs = [];
        foreach ($timeline['variants'] as $variant) {
            $jobId = DB::table('render_jobs')->insertGetId([
                'timeline_id' => $timelineId,
                'variant_id' => $variant['id'],
                'status' => 'queued',
                'progress_percent' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Dispatch render job
            RenderVariantJob::dispatch($jobId, $timelineId, $variant['id']);

            $renderJobs[] = [
                'job_id' => $jobId,
                'variant_id' => $variant['id'],
                'status' => 'queued',
            ];
        }

        // Update project status
        DB::table('jackpot_projects')
            ->where('id', $projectId)
            ->update(['status' => 'analyzing']);

        return response()->json([
            'project_id' => $projectId,
            'timeline_id' => $timelineId,
            'render_jobs' => $renderJobs,
        ], 202);
    }

    /**
     * Get Jackpot project status and results
     */
    public function show(int $projectId)
    {
        $project = DB::table('jackpot_projects')->where('id', $projectId)->first();

        if (!$project) {
            abort(404, 'Project not found');
        }

        // Get timelines
        $timelines = DB::table('jackpot_timelines')
            ->where('project_id', $projectId)
            ->orderByDesc('revision')
            ->get();

        $latestTimeline = $timelines->first();
        $variants = [];

        if ($latestTimeline) {
            // Get render jobs and exports
            $jobs = DB::table('render_jobs')
                ->where('timeline_id', $latestTimeline->id)
                ->get();

            foreach ($jobs as $job) {
                $export = DB::table('media_exports')
                    ->where('render_job_id', $job->id)
                    ->first();

                $variants[] = [
                    'variant_id' => $job->variant_id,
                    'status' => $job->status,
                    'progress_percent' => $job->progress_percent,
                    'export_url' => $export ? Storage::disk('local')->url($export->export_url) : null,
                    'poster_url' => $export && $export->poster_url ? Storage::disk('local')->url($export->poster_url) : null,
                    'duration_ms' => $export->duration_ms ?? null,
                ];
            }
        }

        return response()->json([
            'project_id' => $project->id,
            'release_id' => $project->release_id,
            'revision_id' => $project->revision_id,
            'status' => $project->status,
            'timeline_id' => $latestTimeline->id ?? null,
            'recipe_type' => $latestTimeline->recipe_type ?? null,
            'variants' => $variants,
        ]);
    }

    /**
     * Re-render a specific variant
     */
    public function render(Request $request, int $projectId, string $variantId)
    {
        $project = DB::table('jackpot_projects')->where('id', $projectId)->first();

        if (!$project) {
            abort(404, 'Project not found');
        }

        $latestTimeline = DB::table('jackpot_timelines')
            ->where('project_id', $projectId)
            ->orderByDesc('revision')
            ->first();

        if (!$latestTimeline) {
            abort(404, 'No timeline found for project');
        }

        // Check if job already exists
        $existingJob = DB::table('render_jobs')
            ->where('timeline_id', $latestTimeline->id)
            ->where('variant_id', $variantId)
            ->first();

        if ($existingJob && $existingJob->status === 'completed') {
            // Return existing result
            $export = DB::table('media_exports')
                ->where('render_job_id', $existingJob->id)
                ->first();

            return response()->json([
                'job_id' => $existingJob->id,
                'variant_id' => $variantId,
                'status' => 'completed',
                'export_url' => $export ? Storage::disk('local')->url($export->export_url) : null,
            ]);
        }

        // Create new render job
        $jobId = DB::table('render_jobs')->insertGetId([
            'timeline_id' => $latestTimeline->id,
            'variant_id' => $variantId,
            'status' => 'queued',
            'progress_percent' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        RenderVariantJob::dispatch($jobId, $latestTimeline->id, $variantId);

        return response()->json([
            'job_id' => $jobId,
            'variant_id' => $variantId,
            'status' => 'queued',
        ], 202);
    }
}
