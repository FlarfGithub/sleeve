<?php

namespace App\Http\Controllers;

use App\Jobs\RenderVariantJob;
use App\Services\Jackpot\TimelineCompilerService;
use App\Services\Jackpot\ProjectStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JackpotController extends Controller
{
    public function generate(Request $request, int $releaseId)
    {
        $data = $request->validate([
            'recipe_type' => 'required|in:moving_sleeve',
            'asset_selections' => 'required|array:master,cover',
            'asset_selections.master' => 'required|array:id',
            'asset_selections.master.id' => 'required|integer|min:1',
            'asset_selections.cover' => 'required|array:id',
            'asset_selections.cover.id' => 'required|integer|min:1',
            'music_cues' => 'sometimes|array:chorus_start_ms',
            'music_cues.chorus_start_ms' => 'sometimes|integer|min:0|max:3600000',
        ]);
        $release = DB::table('releases')->where('id', $releaseId)->first();
        abort_unless($release, 404);
        $selected = [];
        foreach (['master' => 'audio/', 'cover' => 'image/'] as $role => $mime) {
            $asset = DB::table('media_assets')->where('id', $data['asset_selections'][$role]['id'])
                ->where('release_id', $releaseId)->where('artist_id', $release->artist_id)->where('role', $role)
                ->where('rights_consent', true)->first();
            if (!$asset || !str_starts_with($asset->mime_type, $mime)) {
                throw ValidationException::withMessages(['asset_selections' => 'Choose media belonging to this release.']);
            }
            $selected[$role] = ['id' => $asset->id];
            if ($role === 'master' && ($asset->duration_ms ?? 0) < ($data['music_cues']['chorus_start_ms'] ?? 0) + 15000) {
                throw ValidationException::withMessages(['music_cues' => 'Choose an audio segment at least 15 seconds long.']);
            }
        }
        $selected['release_id'] = $releaseId;
        $result = DB::transaction(function () use ($releaseId, $release, $selected, $data) {
            DB::table('artists')->where('id', $release->artist_id)->lockForUpdate()->first();
            $existing = DB::table('jackpot_projects')->where('release_id', $releaseId);
            abort_if((clone $existing)->count() >= 30, 422, 'Project limit reached.');
            $active = DB::table('render_jobs as j')->join('jackpot_timelines as t', 'j.timeline_id', '=', 't.id')
                ->join('jackpot_projects as p', 't.project_id', '=', 'p.id')->join('releases as r', 'p.release_id', '=', 'r.id')
                ->where('r.artist_id', $release->artist_id)->whereIn('j.status', ['queued', 'running'])->exists();
            abort_if($active, 409, 'Wait for the current render to finish.');
            $projectId = DB::table('jackpot_projects')->insertGetId([
                'release_id' => $releaseId, 'revision_id' => (string) Str::uuid(), 'status' => 'analyzing',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $compiler = app(TimelineCompilerService::class);
            $timeline = $compiler->compile($projectId, 'moving_sleeve', $selected, $data['music_cues'] ?? []);
            $timelineId = $compiler->saveTimeline($projectId, $timeline, 'moving_sleeve');
            $jobs = [];
            foreach ($timeline['variants'] as $variant) {
                $id = DB::table('render_jobs')->insertGetId([
                    'timeline_id' => $timelineId, 'variant_id' => $variant['id'], 'status' => 'queued',
                    'progress_percent' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
                RenderVariantJob::dispatch($id, $timelineId, $variant['id'])->afterCommit();
                $jobs[] = ['job_id' => $id, 'variant_id' => $variant['id'], 'status' => 'queued'];
            }
            return ['project_id' => $projectId, 'timeline_id' => $timelineId, 'render_jobs' => $jobs];
        });
        return response()->json($result, 202);
    }

    public function show(int $projectId)
    {
        $project = DB::table('jackpot_projects')->where('id', $projectId)->first();
        abort_unless($project, 404);
        return app(ProjectStatusService::class)->summarize(collect([$project]))->first();
    }
}
