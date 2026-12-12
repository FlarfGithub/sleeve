<?php

namespace App\Jobs;

use App\Services\Jackpot\VideoRenderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class RenderVariantJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes
    public $tries = 2;

    public function __construct(
        private int $renderJobId,
        private int $timelineId,
        private string $variantId
    ) {}

    public function handle(VideoRenderService $renderService): void
    {
        // Update status to running
        DB::table('render_jobs')
            ->where('id', $this->renderJobId)
            ->update([
                'status' => 'running',
                'started_at' => now(),
                'progress_percent' => 0,
            ]);

        try {
            // Render the variant with progress callback
            $result = $renderService->renderVariant(
                $this->timelineId,
                $this->variantId,
                function (int $percent) {
                    DB::table('render_jobs')
                        ->where('id', $this->renderJobId)
                        ->update(['progress_percent' => $percent]);
                }
            );

            // Create export record
            $exportId = DB::table('media_exports')->insertGetId([
                'render_job_id' => $this->renderJobId,
                'timeline_id' => $this->timelineId,
                'variant_id' => $this->variantId,
                'export_url' => $result['export_url'],
                'poster_url' => $result['poster_url'] ?? null,
                'duration_ms' => $result['duration_ms'],
                'file_size_bytes' => $result['file_size'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Update job status to completed
            DB::table('render_jobs')
                ->where('id', $this->renderJobId)
                ->update([
                    'status' => 'completed',
                    'progress_percent' => 100,
                    'completed_at' => now(),
                ]);

            Log::info("Render job {$this->renderJobId} completed", [
                'export_id' => $exportId,
                'variant_id' => $this->variantId,
            ]);

        } catch (Throwable $e) {
            // Update job status to failed
            DB::table('render_jobs')
                ->where('id', $this->renderJobId)
                ->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);

            Log::error("Render job {$this->renderJobId} failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        DB::table('render_jobs')
            ->where('id', $this->renderJobId)
            ->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);
    }
}
