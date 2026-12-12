<?php

use App\Services\Ai\FalGateway;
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
