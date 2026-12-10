<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Cloudflare's check that a form was sent by a person. It is on only with both keys set.
 */
class Turnstile
{
    private const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /**
     * The key the widget is drawn with, or null while the check is off.
     */
    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');

        return filled($siteKey) && filled(config('services.turnstile.secret_key')) ? (string) $siteKey : null;
    }

    /**
     * Whether Cloudflare accepts the token. A token works once, and anything but a clear yes is a no.
     */
    public function passes(string $token, ?string $ip): bool
    {
        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post(self::VERIFY_URL, [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
