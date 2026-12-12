<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class Captcha
{
    public static function verify(string $token): bool
    {
        if (app()->environment('local') && config('captcha.hcaptcha.site_key') === '' && config('hcaptcha.allow_local_bypass')) {
            return true;
        }

        $response = Http::timeout(config('captcha.hcaptcha.timeout', 5))
            ->post(config('captcha.hcaptcha.verify_url'), [
                'secret' => config('captcha.hcaptcha.secret'),
                'response' => $token,
            ]);

        if (!$response->successful()) {
            return false;
        }

        return $response->json('success') === true;
    }
}
