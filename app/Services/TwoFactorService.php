<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(private Google2FA $totp) {}

    /** Secret waiting for its first valid code. */
    public function prepare(User $user): string
    {
        if (! $user->two_factor_secret) {
            $user->forceFill(['two_factor_secret' => $this->totp->generateSecretKey(32)])->save();
        }

        return $user->two_factor_secret;
    }

    public function qrCode(User $user): string
    {
        $url = $this->totp->getQRCodeUrl(config('app.name'), $user->email, $user->two_factor_secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** @return list<string>|null recovery codes, shown once, or null when the code is wrong */
    public function confirm(User $user, string $code): ?array
    {
        if (! $this->checkCode($user, $code)) {
            return null;
        }

        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(fn (string $code) => Hash::make($code), $codes),
        ])->save();

        return $codes;
    }

    /** Accepts a code of the application, or a recovery code that then stops working. */
    public function verify(User $user, string $code): bool
    {
        return $this->checkCode($user, $code) || $this->useRecoveryCode($user, $code);
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    private function checkCode(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        // The row is locked so the same code cannot pass twice at the same moment.
        return DB::transaction(function () use ($user, $code) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            // With null instead of 0 the library answers true, not the step, and the first code could be replayed.
            $step = $this->totp->verifyKeyNewer($fresh->two_factor_secret, $code, $fresh->two_factor_last_step ?? 0);

            if ($step === false) {
                return false;
            }

            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        });
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            $hashes = $fresh->two_factor_recovery_codes ?? [];

            foreach ($hashes as $index => $hash) {
                if (Hash::check(Str::lower(trim($code)), $hash)) {
                    unset($hashes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();

                    return true;
                }
            }

            return false;
        });
    }
}
