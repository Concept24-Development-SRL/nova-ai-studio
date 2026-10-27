<?php

namespace Concept24\NovaAiStudio\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Optional read of the host shop's AI profile — the brief its AI tools follow — through the container binding
 * `concept24.brand_book` (AI Marketing in C24CMS). The package never depends on the host: when the binding is
 * absent, disabled in config, gives nothing or fails, every prompt stays exactly what it is without it. A text over a
 * cap (none for text roles by default) is fitted to whole lines, never dropped. The text is opaque here: the host
 * decides what each role gets (only verified, publishable facts) and escapes it.
 */
final class BrandProfile
{
    public const BINDING = 'concept24.brand_book';

    public const TEXTS = 'texts';

    public const TRANSLATIONS = 'translations';

    public const IMAGES = 'images';

    public const VIDEO = 'video';

    /** Every role this package asks for; the host's contract test reads it. */
    public const ROLES = [self::TEXTS, self::TRANSLATIONS, self::IMAGES, self::VIDEO];

    /** Roles whose text goes into a generation model's prompt: kept short. */
    public const MEDIA_ROLES = [self::IMAGES, self::VIDEO];

    private const OPENING_TAG = '<profil_brand>';

    private const CLOSING_TAG = '</profil_brand>';

    private const CONFIG = 'nova-ai-studio.brand_profile';

    public static function forRole(string $role): ?string
    {
        if (! config(self::CONFIG.'.enabled', true) || ! app()->bound(self::BINDING)) {
            return null;
        }

        try {
            $text = app(self::BINDING)->forRole($role);
        } catch (Throwable $e) {
            self::reportOncePerRequest($e);

            return null;
        }

        if (! is_string($text) || ($text = trim($text)) === '') {
            return null;
        }

        $max = in_array($role, self::MEDIA_ROLES, true)
            ? (int) config(self::CONFIG.'.media_max_chars', 1500)
            : (int) config(self::CONFIG.'.max_chars');

        return $max > 0 && mb_strlen($text) > $max ? self::fit($text, $role, $max) : $text;
    }

    /**
     * A text over its cap is fitted, never dropped: whole lines from the top are kept while they fit with room for the
     * closing tag; when not even the first content line fits, it is cut at a word boundary with an ellipsis.
     */
    private static function fit(string $text, string $role, int $max): string
    {
        $closing = str_ends_with($text, self::CLOSING_TAG) ? self::CLOSING_TAG : '';
        $body = $closing === '' ? $text : rtrim(mb_substr($text, 0, mb_strlen($text) - mb_strlen($closing)));
        $budget = $max - ($closing === '' ? 0 : mb_strlen($closing) + 1);

        $lines = explode("\n", $body);
        $kept = [];
        $used = 0;

        foreach ($lines as $line) {
            $next = $used + mb_strlen($line) + ($kept === [] ? 0 : 1);

            if ($next > $budget) {
                break;
            }

            $kept[] = $line;
            $used = $next;
        }

        if ($kept === [] || $kept === [self::OPENING_TAG]) {
            $room = $budget - $used - ($kept === [] ? 0 : 1) - 1;
            $cut = $room > 0 ? mb_substr($lines[count($kept)], 0, $room) : '';

            if (($space = mb_strrpos($cut, ' ')) !== false && $space > 0) {
                $cut = mb_substr($cut, 0, $space);
            }

            if ($cut !== '') {
                $kept[] = rtrim($cut).'…';
            }
        }

        $fitted = implode("\n", $kept).($closing === '' ? '' : "\n".$closing);
        $fitted = mb_strlen($fitted) > $max ? mb_substr($fitted, 0, $max) : $fitted;

        self::logFitOncePerRequest($role, mb_strlen($text), mb_strlen($fitted), $max);

        return $fitted;
    }

    /** One info line per role and request (scoped: an Octane or queue worker starts each request / job fresh). */
    private static function logFitOncePerRequest(string $role, int $original, int $kept, int $max): void
    {
        app()->scopedIf(self::BINDING.'.fit_logged', fn (): object => new \stdClass);
        $flag = app(self::BINDING.'.fit_logged');
        $flag->roles ??= [];

        if (! isset($flag->roles[$role])) {
            $flag->roles[$role] = true;
            Log::info('nova-ai-studio: the AI profile text is over the cap and was fitted to whole lines.', ['role' => $role, 'chars' => $original, 'kept' => $kept, 'max' => $max]);
        }
    }

    /**
     * A failing host read is reported once per request (scoped, so an Octane worker or queue worker starts each
     * request / job with a fresh flag), not once per prompt built.
     */
    private static function reportOncePerRequest(Throwable $e): void
    {
        app()->scopedIf(self::BINDING.'.failure_reported', fn (): object => new \stdClass);
        $flag = app(self::BINDING.'.failure_reported');

        if (! isset($flag->reported)) {
            $flag->reported = true;
            report($e);
        }
    }

    /** The prompt with the role's profile text after it; the very same string when there is none. */
    public static function appendTo(string $prompt, string $role, string $glue = "\n\n"): string
    {
        $text = self::forRole($role);

        return $text === null ? $prompt : rtrim($prompt).$glue.$text;
    }
}
