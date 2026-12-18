<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

class Turnstile implements ValidationRule
{
    public static function isEnabled(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isEnabled()) {
            return;
        }

        if (! is_string($value) || trim($value) === '') {
            $fail('Silakan selesaikan verifikasi keamanan (Cloudflare Turnstile) terlebih dahulu.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => (string) config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if (! $response->successful() || ! (bool) $response->json('success')) {
                $fail('Verifikasi keamanan gagal atau kedaluwarsa. Silakan ulangi centang verifikasi.');
            }
        } catch (\Throwable) {
            $fail('Gagal menghubungi layanan verifikasi keamanan. Silakan coba beberapa saat lagi.');
        }
    }
}
