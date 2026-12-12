<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\EmailVerificationMail;
use App\Models\User;
use App\Models\LoginAttempt;
use App\Models\EmailVerificationToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $request)
    {
        // Rate limiting per IP
        $key = 'register:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => ["Prea multe înregistrări. Încearcă din nou în {$seconds} secunde."],
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\p{L}\s\-\']+$/u'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised()],
            'captcha_token' => ['required', 'string'],
            'terms_accepted' => ['required', 'accepted'],
        ]);

        // Verify CAPTCHA
        if (!$this->verifyCaptcha($validated['captcha_token'], $request->ip())) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages([
                'captcha_token' => ['Verificarea CAPTCHA a eșuat. Încearcă din nou.'],
            ]);
        }

        // Create user
        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => $validated['password'],
            'email_verified' => false,
            'password_changed_at' => now(),
        ]);

        // Generate verification token
        $token = $this->generateVerificationToken($user);

        // Send verification email
        Mail::to($user->email)->queue(new EmailVerificationMail($user, $token));

        RateLimiter::hit($key, 3600);

        return response()->json([
            'message' => 'Contul a fost creat. Verifică emailul pentru a activa contul.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => false,
            ],
        ], 201);
    }

    /**
     * Login user
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'captcha_token' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $email = strtolower($validated['email']);
        $ipAddress = $request->ip();

        // Check rate limiting
        $key = 'login:' . $email;
        $ipKey = 'login-ip:' . $ipAddress;

        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            $this->logLoginAttempt($email, $ipAddress, $request->userAgent(), false, 'rate_limited');

            $seconds = max(RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey));
            throw ValidationException::withMessages([
                'email' => ["Prea multe încercări. Încearcă din nou în {$seconds} secunde."],
            ]);
        }

        // Verify CAPTCHA
        if (!$this->verifyCaptcha($validated['captcha_token'], $ipAddress)) {
            RateLimiter::hit($key);
            RateLimiter::hit($ipKey);
            $this->logLoginAttempt($email, $ipAddress, $request->userAgent(), false, 'captcha_failed');

            throw ValidationException::withMessages([
                'captcha_token' => ['Verificarea CAPTCHA a eșuat.'],
            ]);
        }

        // Find user
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 900);
            RateLimiter::hit($ipKey, 900);
            $this->logLoginAttempt($email, $ipAddress, $request->userAgent(), false, 'invalid_credentials');

            throw ValidationException::withMessages([
                'email' => ['Credențialele sunt incorecte.'],
            ]);
        }

        // Check if account is locked
        if ($user->account_locked && $user->locked_until && $user->locked_until->isFuture()) {
            $this->logLoginAttempt($email, $ipAddress, $request->userAgent(), false, 'account_locked');

            throw ValidationException::withMessages([
                'email' => ['Contul este blocat temporar. Încearcă mai târziu.'],
            ]);
        }

        // Check if email is verified
        if (!$user->email_verified) {
            $this->logLoginAttempt($email, $ipAddress, $request->userAgent(), false, 'email_not_verified');

            throw ValidationException::withMessages([
                'email' => ['Trebuie să verifici adresa de email înainte de autentificare.'],
            ]);
        }

        // Check 2FA
        if ($user->two_factor_enabled) {
            // Store temporary session for 2FA verification
            $tempToken = Str::random(64);
            cache()->put("2fa:pending:{$tempToken}", [
                'user_id' => $user->id,
                'ip' => $ipAddress,
                'user_agent' => $request->userAgent(),
            ], now()->addMinutes(10));

            return response()->json([
                'requires_2fa' => true,
                'temp_token' => $tempToken,
            ]);
        }

        // Successful login
        $this->completeLogin($user, $request, $validated['remember'] ?? false);

        return response()->json([
            'message' => 'Autentificare reușită.',
            'user' => $this->getUserData($user),
            'token' => $user->createToken('auth-token')->plainTextToken,
        ]);
    }

    /**
     * Verify 2FA code
     */
    public function verify2FA(Request $request)
    {
        $validated = $request->validate([
            'temp_token' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $pending = cache()->get("2fa:pending:{$validated['temp_token']}");

        if (!$pending) {
            throw ValidationException::withMessages([
                'code' => ['Sesiunea a expirat. Încearcă să te autentifici din nou.'],
            ]);
        }

        $user = User::find($pending['user_id']);

        if (!$user || !$this->verify2FACode($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => ['Codul 2FA este incorect.'],
            ]);
        }

        cache()->forget("2fa:pending:{$validated['temp_token']}");

        $this->completeLogin($user, $request);

        return response()->json([
            'message' => 'Autentificare reușită.',
            'user' => $this->getUserData($user),
            'token' => $user->createToken('auth-token')->plainTextToken,
        ]);
    }

    /**
     * Verify email with token
     */
    public function verifyEmail(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
        ]);

        $verificationToken = EmailVerificationToken::where('token', $validated['token'])
            ->where('expires_at', '>', now())
            ->whereNull('verified_at')
            ->first();

        if (!$verificationToken) {
            throw ValidationException::withMessages([
                'token' => ['Token-ul de verificare este invalid sau a expirat.'],
            ]);
        }

        $user = $verificationToken->user;
        $user->update([
            'email_verified' => true,
            'email_verified_at' => now(),
        ]);

        $verificationToken->update(['verified_at' => now()]);

        return response()->json([
            'message' => 'Adresa de email a fost verificată cu succes.',
            'user' => $this->getUserData($user),
        ]);
    }

    /**
     * Resend verification email
     */
    public function resendVerification(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);
        $user = User::where('email', $email)->first();

        if (!$user) {
            // Don't reveal if user exists
            return response()->json([
                'message' => 'Dacă emailul este înregistrat, vei primi un link de verificare.',
            ]);
        }

        if ($user->email_verified) {
            throw ValidationException::withMessages([
                'email' => ['Emailul este deja verificat.'],
            ]);
        }

        // Rate limit resends
        $key = 'resend:' . $email;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => ["Prea multe cereri. Încearcă din nou în {$seconds} secunde."],
            ]);
        }

        $token = $this->generateVerificationToken($user);
        Mail::to($user->email)->queue(new EmailVerificationMail($user, $token));

        RateLimiter::hit($key, 3600);

        return response()->json([
            'message' => 'Email de verificare trimis.',
        ]);
    }

    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Deconectat cu succes.',
        ]);
    }

    /**
     * Get current user
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->getUserData($request->user()),
        ]);
    }

    // Helper methods

    private function verifyCaptcha(string $token, string $ip): bool
    {
        // Implement hCaptcha or reCAPTCHA verification
        $secret = config('services.hcaptcha.secret');

        if (!$secret) {
            return true; // Skip in development
        }

        $response = Http::asForm()->post('https://hcaptcha.com/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);

        return $response->successful() && $response->json('success') === true;
    }

    private function generateVerificationToken(User $user): string
    {
        // Invalidate old tokens
        EmailVerificationToken::where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        $token = Str::random(64);

        EmailVerificationToken::create([
            'user_id' => $user->id,
            'token' => $token,
            'expires_at' => now()->addHours(24),
        ]);

        return $token;
    }

    private function logLoginAttempt(string $email, string $ip, ?string $userAgent, bool $successful, ?string $reason = null): void
    {
        LoginAttempt::create([
            'email' => $email,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'successful' => $successful,
            'failure_reason' => $reason,
            'attempted_at' => now(),
        ]);
    }

    private function completeLogin(User $user, Request $request, bool $remember = false): void
    {
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->logLoginAttempt(
            $user->email,
            $request->ip(),
            $request->userAgent(),
            true
        );

        RateLimiter::clear('login:' . $user->email);
        RateLimiter::clear('login-ip:' . $request->ip());
    }

    private function verify2FACode(User $user, string $code): bool
    {
        // Implement TOTP verification
        $secret = decrypt($user->twoFactorSecret->encrypted_secret);

        $google2fa = app(\PragmaRX\Google2FA\Google2FA::class);
        return $google2fa->verifyKey($secret, $code, 2);
    }

    private function getUserData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->email_verified,
            'two_factor_enabled' => $user->two_factor_enabled,
            'locale' => $user->locale,
            'timezone' => $user->timezone,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
        ];
    }
}
