<?php

namespace Concept24\NovaAiStudio\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Optional read of the host shop's AI profile — the brief its AI tools follow — through the container binding
 * `concept24.brand_book` (AI Marketing in C24CMS). The package never depends on the host: when the binding is absent,
 * disabled in config, gives nothing, fails, or gives more than the cap, every prompt stays exactly what it is without
 * it. The text is opaque here: the host decides what each role gets (only verified, publishable facts) and escapes it.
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
            : (int) config(self::CONFIG.'.max_chars', 8000);

        if (mb_strlen($text) > $max) {
            Log::warning('nova-ai-studio: the AI profile text is over the cap and is not used.', ['role' => $role, 'chars' => mb_strlen($text), 'max' => $max]);

            return null;
        }

        return $text;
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
