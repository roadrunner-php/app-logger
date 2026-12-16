<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Tests\Internal;

use RoadRunner\Logger\Internal\Utf8;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
final class Utf8Test
{
    public static function strings(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'valid' => ['/path ж', '/path ж'];
        yield 'invalid byte' => ["/v\xFF ж", "/v\u{FFFD} ж"];
        yield 'cut character at the end' => ["a\xE2\x82", "a\u{FFFD}"];
        yield 'only an invalid byte' => ["\xE9", "\u{FFFD}"];
    }

    #[DataProvider('strings')]
    public function scrubReplacesInvalidSequences(string $value, string $expected): void
    {
        Assert::same(Utf8::scrub($value), $expected);
    }

    #[DataProvider('strings')]
    public function mbstringReplacesInvalidSequences(string $value, string $expected): void
    {
        Assert::same(Utf8::withMbstring($value), $expected);
    }

    #[DataProvider('strings')]
    public function jsonFallbackReplacesInvalidSequences(string $value, string $expected): void
    {
        Assert::same(Utf8::withJson($value), $expected);
    }

    public function substituteCharacterIsRestored(): void
    {
        $initial = \mb_substitute_character();
        \mb_substitute_character(0x23);

        try {
            Utf8::scrub("\xFF");

            Assert::same(\mb_substitute_character(), 0x23);
        } finally {
            \mb_substitute_character($initial);
        }
    }
}
