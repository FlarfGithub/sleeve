<?php

use App\Services\Ai\FalGateway;
use App\Services\Ai\DemoAiVideo;
use Illuminate\Support\Facades\DB;
use App\Services\Shows;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('sleeve:shows-expire', function () {
    $this->info(Shows::expire().' proposed show(s) expired.');
})->purpose('Release pledges of proposed shows that missed their deadline');
Schedule::command('sleeve:shows-expire')->hourly();

Artisan::command('sleeve:ai {operation} {action=submit} {--prompt=} {--input=} {--request-id=} {--live : Explicitly authorize a paid submission}', function (FalGateway $gateway) {
    $operation = $this->argument('operation');
    $action = $this->argument('action');
    try {
        if ($action === 'submit') {
            if (config('sleeve-ai.mode') === 'fal' && ! $this->option('live')) {
                $this->error('Live submissions require --live. Use only authorized media.');
                return 1;
            }
            $input = ['prompt' => $this->option('prompt')];
            if ($file = $this->option('input')) {
                if (! is_file($file) || ! is_readable($file) || filesize($file) > 10_000_000) {
                    throw new \RuntimeException('Provide a readable JSON input file under 10 MB.');
                }
                $input = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($input)) {
                    throw new \RuntimeException('Input must be a JSON object.');
                }
            }
            $result = $gateway->submit($operation, $input);
        } elseif ($action === 'status' || $action === 'result') {
            $result = $gateway->{$action}($operation, (string) $this->option('request-id'));
        } else {
            throw new \RuntimeException('Action must be submit, status, or result.');
        }
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        return 0;
    } catch (\Throwable $error) {
        $this->error($error instanceof \Illuminate\Validation\ValidationException
            ? implode(' ', $error->validator->errors()->all()) : $error->getMessage());
        return 1;
    }
})->purpose('Submit or inspect a Sleeve AI operation through one fal account (mock by default)');

Artisan::command('sleeve:demo-video {action=status} {--slot=A} {--prompt=} {--image=} {--audio=} {--live : Authorize one real paid fal generation} {--replace : Replace the selected demo slot}', function (DemoAiVideo $demo) {
    $slot = (string) $this->option('slot');
    $frame = match ($slot) {
        'A' => resource_path('js/assets/ai-ref-intro-a.webp'),
        'B' => resource_path('js/assets/ai-ref-intro-b.webp'),
        'body' => resource_path('js/assets/ai-ref-body.webp'),
        default => resource_path('js/assets/mira.webp'),
    };
    try {
        $result = match ($this->argument('action')) {
            'status' => DB::table('demo_ai_videos')->get(['slot', 'provider', 'model', 'request_id', 'status', 'generated_at', 'ad_path'])->all(),
            'submit' => $this->option('live')
                ? $demo->submit(
                    $slot,
                    (string) $this->option('prompt'),
                    (string) ($this->option('image') ?: $frame),
                    (bool) $this->option('replace'),
                )
                : throw new \RuntimeException('A paid fal request requires --live and authorized source media.'),
            'sync' => $demo->sync($slot),
            'render' => $demo->renderAds($this->option('audio') ?: null),
            default => throw new \RuntimeException('Action must be status, submit, sync or render.'),
        };
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        return 0;
    } catch (\Throwable $error) {
        $this->error($error instanceof \Illuminate\Validation\ValidationException
            ? implode(' ', $error->validator->errors()->all()) : $error->getMessage());
        return 1;
    }
})->purpose('Prepare authentic fal-generated AI video intros/body and render the demo A/B ads');
