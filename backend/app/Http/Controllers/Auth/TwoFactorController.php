<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TwoFactorSecret;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = app(Google2FA::class);
    }

    /**
     * Enable 2FA - Generate QR code and secret
     */
    public function enable(Request $request)
    {
        $user = $request->user();

        if ($user->two_factor_enabled) {
            throw ValidationException::withMessages([
                'message' => ['Autentificarea în doi pași este deja activată.'],
            ]);
        }

        // Generate secret
        $secret = $this->google2fa->generateSecretKey();

        // Generate QR code URL
        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        // Store encrypted secret (not enabled yet)
        TwoFactorSecret::updateOrCreate(
            ['user_id' => $user->id],
            [
                'encrypted_secret' => Crypt::encryptString($secret),
                'enabled' => false,
            ]
        );

        return response()->json([
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl,
            'message' => 'Scanează codul QR cu aplicația de autentificare și confirmă codul.',
        ]);
    }

    /**
     * Confirm 2FA with verification code
     */
    public function confirm(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        $twoFactorSecret = TwoFactorSecret::where('user_id', $user->id)
            ->where('enabled', false)
            ->first();

        if (!$twoFactorSecret) {
            throw ValidationException::withMessages([
                'message' => ['Trebuie mai întâi să generezi un secret 2FA.'],
            ]);
        }

        $secret = Crypt::decryptString($twoFactorSecret->encrypted_secret);

        // Verify code
        if (!$this->google2fa->verifyKey($secret, $validated['code'], 2)) {
            throw ValidationException::withMessages([
                'code' => ['Codul de verificare este incorect.'],
            ]);
        }

        // Generate recovery codes
        $recoveryCodes = $this->generateRecoveryCodes();

        // Enable 2FA
        $twoFactorSecret->update([
            'enabled' => true,
            'enabled_at' => now(),
            'recovery_codes' => Hash::make(json_encode($recoveryCodes)),
        ]);

        $user->update([
            'two_factor_enabled' => true,
        ]);

        return response()->json([
            'message' => 'Autentificarea în doi pași a fost activată cu succes.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    /**
     * Disable 2FA
     */
    public function disable(Request $request)
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        // Verify password
        if (!Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Parola este incorectă.'],
            ]);
        }

        // Delete 2FA secret
        TwoFactorSecret::where('user_id', $user->id)->delete();

        $user->update([
            'two_factor_enabled' => false,
        ]);

        return response()->json([
            'message' => 'Autentificarea în doi pași a fost dezactivată.',
        ]);
    }

    /**
     * Get recovery codes
     */
    public function recoveryCodes(Request $request)
    {
        $user = $request->user();

        $twoFactorSecret = TwoFactorSecret::where('user_id', $user->id)
            ->where('enabled', true)
            ->first();

        if (!$twoFactorSecret || !$twoFactorSecret->recovery_codes) {
            throw ValidationException::withMessages([
                'message' => ['Codurile de recuperare nu sunt disponibile.'],
            ]);
        }

        // Note: In production, recovery codes should be shown only once
        // and require re-authentication to view again
        return response()->json([
            'message' => 'Salvează aceste coduri într-un loc sigur. Fiecare poate fi folosit o singură dată.',
            'recovery_codes' => json_decode($twoFactorSecret->recovery_codes),
        ]);
    }

    /**
     * Regenerate recovery codes
     */
    public function regenerateRecoveryCodes(Request $request)
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        // Verify password
        if (!Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Parola este incorectă.'],
            ]);
        }

        $twoFactorSecret = TwoFactorSecret::where('user_id', $user->id)
            ->where('enabled', true)
            ->first();

        if (!$twoFactorSecret) {
            throw ValidationException::withMessages([
                'message' => ['2FA nu este activat.'],
            ]);
        }

        // Generate new recovery codes
        $recoveryCodes = $this->generateRecoveryCodes();

        $twoFactorSecret->update([
            'recovery_codes' => Hash::make(json_encode($recoveryCodes)),
        ]);

        return response()->json([
            'message' => 'Codurile de recuperare au fost regenerate.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    /**
     * Generate 10 recovery codes
     */
    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = strtoupper(Str::random(4) . '-' . Str::random(4));
        }
        return $codes;
    }
}
