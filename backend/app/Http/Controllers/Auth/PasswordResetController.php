<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /**
     * Send password reset link
     */
    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'captcha_token' => ['required', 'string'],
        ]);

        $email = strtolower($validated['email']);

        // Rate limiting
        $key = 'password-reset:' . $email;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => ["Prea multe cereri. Încearcă din nou în {$seconds} secunde."],
            ]);
        }

        // Verify CAPTCHA
        if (!$this->verifyCaptcha($validated['captcha_token'], $request->ip())) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages([
                'captcha_token' => ['Verificarea CAPTCHA a eșuat.'],
            ]);
        }

        $user = User::where('email', $email)->first();

        // Always return success to prevent user enumeration
        if (!$user) {
            RateLimiter::hit($key, 3600);
            return response()->json([
                'message' => 'Dacă emailul este înregistrat, vei primi instrucțiuni de resetare.',
            ]);
        }

        // Generate reset token
        $token = Str::random(64);

        \DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'email' => $email,
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        // Send email
        Mail::to($user->email)->queue(new PasswordResetMail($user, $token));

        RateLimiter::hit($key, 3600);

        return response()->json([
            'message' => 'Dacă emailul este înregistrat, vei primi instrucțiuni de resetare.',
        ]);
    }

    /**
     * Reset password with token
     */
    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised()],
        ]);

        $email = strtolower($validated['email']);

        // Rate limiting
        $key = 'password-reset-attempt:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => ["Prea multe încercări. Încearcă din nou în {$seconds} secunde."],
            ]);
        }

        // Find reset token
        $resetRecord = \DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (!$resetRecord || !Hash::check($validated['token'], $resetRecord->token)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'token' => ['Token-ul de resetare este invalid sau a expirat.'],
            ]);
        }

        // Check if token is expired (15 minutes)
        if (now()->diffInMinutes($resetRecord->created_at) > 15) {
            \DB::table('password_reset_tokens')->where('email', $email)->delete();
            throw ValidationException::withMessages([
                'token' => ['Token-ul de resetare a expirat. Solicită unul nou.'],
            ]);
        }

        // Update password
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['Utilizatorul nu a fost găsit.'],
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'password_changed_at' => now(),
        ]);

        // Delete reset token
        \DB::table('password_reset_tokens')->where('email', $email)->delete();

        // Revoke all existing tokens for security
        $user->tokens()->delete();

        RateLimiter::clear($key);

        return response()->json([
            'message' => 'Parola a fost resetată cu succes.',
        ]);
    }

    /**
     * Change password for authenticated user
     */
    public function change(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised()],
        ]);

        $user = $request->user();

        // Verify current password
        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Parola curentă este incorectă.'],
            ]);
        }

        // Check if new password is different from current
        if (Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Parola nouă trebuie să fie diferită de cea curentă.'],
            ]);
        }

        // Update password
        $user->update([
            'password' => $validated['password'],
            'password_changed_at' => now(),
        ]);

        // Revoke all other tokens except current
        $user->tokens()->where('id', '!=', $request->user()->currentAccessToken()->id)->delete();

        return response()->json([
            'message' => 'Parola a fost schimbată cu succes.',
        ]);
    }

    private function verifyCaptcha(string $token, string $ip): bool
    {
        $secret = config('services.hcaptcha.secret');

        if (!$secret) {
            return true; // Skip in development
        }

        $response = \Http::asForm()->post('https://hcaptcha.com/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);

        return $response->successful() && $response->json('success') === true;
    }
}
