<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Keeps automated spam out of the public forms (contact, student registration) without bothering people:
 *  - a hidden field ("website") that people never see or fill in, but bots do;
 *  - the time the page was opened, signed by the site: a form sent back in under MIN_SECONDS, or with no
 *    valid time at all, was not filled in by a person.
 * Spam is not told it was caught: the controller answers as if it was saved, and saves nothing.
 * The form includes it with @include('partials.spam-guard').
 */
class SpamGuard
{
    public const MIN_SECONDS = 3;

    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    public static function isSpam(Request $request): bool
    {
        if (filled($request->input('website'))) {
            return true;
        }
        try {
            $openedAt = (int) Crypt::decryptString((string) $request->input('_started'));
        } catch (DecryptException) {
            return true;
        }

        return time() - $openedAt < self::MIN_SECONDS;
    }
}
