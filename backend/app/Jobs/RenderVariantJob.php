<?php

namespace App\Jobs;

use App\Services\Jackpot\VideoRenderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class RenderVariantJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes
    public $tries = 2;
    public $failOnTimeout = true;

    public function __construct(
        private int $renderJobId,
        private int $timelineId,
        private string $variantId
    ) {}

    public function handle(VideoRenderService $renderService): void
    {
        $claimed = DB::table('render_jobs')->where('id', $this->renderJobId)
            ->where('timeline_id', $this->timelineId)->where('variant_id', $this->variantId)
            ->where('status', 'queued')->update([
                'status' => 'running', 'started_at' => now(), 'progress_percent' => 0, 'updated_at' => now(),
            ]);
        if (!$claimed) {
            return;
        }
        try {
            $result = $renderService->renderVariant($this->timelineId, $this->variantId, function (int $percent) {
                DB::table('render_jobs')->where('id', $this->renderJobId)->where('status', 'running')
                    ->update(['progress_percent' => $percent, 'updated_at' => now()]);
            });
            $this->finish($result);
        } catch (Throwable $e) {
            // Re-open the claim for a queue retry. Laravel calls failed() on exhaustion (also sync).
            DB::table('render_jobs')->where('id', $this->renderJobId)->where('status', 'running')
                ->update(['status' => 'queued', 'updated_at' => now()]);
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $this->finish(null);
    }

    private function finish(?array $result): void
    {
        DB::transaction(function () use ($result) {
            $projectId = DB::table('jackpot_timelines')->where('id', $this->timelineId)->value('project_id');
            $project = DB::table('jackpot_projects')->where('id', $projectId)->lockForUpdate()->first();
            if (!$project) {
                return;
            }
            $changed = DB::table('render_jobs')->where('id', $this->renderJobId)
                ->whereIn('status', $result ? ['running'] : ['running', 'queued'])
                ->update([
                    'status' => $result ? 'completed' : 'failed',
                    'progress_percent' => $result ? 100 : 0,
                    'error_message' => $result ? null : 'Render failed. Check source files and worker logs before retrying.',
                    'completed_at' => now(), 'updated_at' => now(),
                ]);
            if (!$changed) {
                return;
            }
            if ($result) {
                DB::table('media_exports')->updateOrInsert(['render_job_id' => $this->renderJobId], [
                    'timeline_id' => $this->timelineId, 'variant_id' => $this->variantId,
                    'export_url' => $result['export_url'], 'poster_url' => $result['poster_url'] ?? null,
                    'duration_ms' => $result['duration_ms'], 'file_size_bytes' => $result['file_size'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $latest = DB::table('jackpot_timelines')->where('project_id', $projectId)->latest('revision')->value('id');
            $statuses = DB::table('render_jobs')->where('timeline_id', $latest)->pluck('status');
            $status = match (true) {
                $statuses->contains('queued'), $statuses->contains('running') => 'analyzing',
                $statuses->contains('failed') => 'failed',
                default => 'ready',
            };
            DB::table('jackpot_projects')->where('id', $projectId)->update(['status' => $status, 'updated_at' => now()]);
        });
    }
}
