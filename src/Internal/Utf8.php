<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Internal;

/**
 * Replaces invalid UTF-8 sequences with U+FFFD: both the Protobuf and the JSON codec reject such strings.
 *
 * @internal
 */
final readonly class Utf8
{
    /**
     * The branches differ in memory and speed, not in what a test can check.
     *
     * @infection-ignore-all
     */
    public static function scrub(string $value): string
    {
        // The extension is checked rather than the function: symfony/polyfill-mbstring defines mb_scrub() as well,
        // but drops the invalid bytes
        return match (true) {
            \preg_match('//u', $value) === 1 => $value,
            \extension_loaded('mbstring') => self::withMbstring($value),
            default => self::withJson($value),
        };
    }

    public static function withMbstring(string $value): string
    {
        // Process-wide setting, `?` by default
        $substitute = \mb_substitute_character();
        \mb_substitute_character(0xFFFD);
        try {
            return \mb_scrub($value, 'UTF-8');
        } finally {
            \mb_substitute_character($substitute);
        }
    }

    /**
     * Holds several copies of the string at once, so it is only the fallback: a large binary value can exhaust
     * the memory limit. The number of replacement characters per sequence may differ from {@see withMbstring()}.
     */
    public static function withJson(string $value): string
    {
        /** @var string A JSON string literal decodes to a string. */
        return \json_decode(\json_encode($value, \JSON_THROW_ON_ERROR | \JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
