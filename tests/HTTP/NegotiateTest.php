<?php

declare(strict_types=1);

namespace Sabre\HTTP;

use PHPUnit\Framework\Attributes\DataProvider;

class NegotiateTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @param array<mixed, mixed> $available
     */
    #[DataProvider('negotiateData')]
    public function testNegotiate(?string $acceptHeader, array $available, ?string $expected): void
    {
        self::assertEquals(
            $expected,
            negotiateContentType($acceptHeader, $available)
        );
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public static function negotiateData(): array
    {
        return [
            [ // simple
                'application/xml',
                ['application/xml'],
                'application/xml',
            ],
            [ // no header
                null,
                ['application/xml'],
                'application/xml',
            ],
            [ // 2 options
                'application/json',
                ['application/xml', 'application/json'],
                'application/json',
            ],
            [ // 2 choices
                'application/json, application/xml',
                ['application/xml'],
                'application/xml',
            ],
            [ // quality
                'application/xml;q=0.2, application/json',
                ['application/xml', 'application/json'],
                'application/json',
            ],
            [ // wildcard
                'image/jpeg, image/png, */*',
                ['application/xml', 'application/json'],
                'application/xml',
            ],
            [ // wildcard + quality
                'image/jpeg, image/png; q=0.5, */*',
                ['application/xml', 'application/json', 'image/png'],
                'application/xml',
            ],
            [ // no match
                'image/jpeg',
                ['application/xml'],
                null,
            ],
            [ // This is used in sabre/dav
                'text/vcard; version=4.0',
                [
                    // Most often used mime-type. Version 3
                    'text/x-vcard',
                    // The correct standard mime-type. Defaults to version 3 as
                    // well.
                    'text/vcard',
                    // vCard 4
                    'text/vcard; version=4.0',
                    // vCard 3
                    'text/vcard; version=3.0',
                    // jCard
                    'application/vcard+json',
                ],
                'text/vcard; version=4.0',
            ],
            [ // rfc7231 example 1
                'audio/*; q=0.2, audio/basic',
                [
                    'audio/pcm',
                    'audio/basic',
                ],
                'audio/basic',
            ],
            [ // Lower quality after
                'audio/pcm; q=0.2, audio/basic; q=0.1',
                [
                    'audio/pcm',
                    'audio/basic',
                ],
                'audio/pcm',
            ],
            [ // Random parameter, should be ignored
                'audio/pcm; hello; q=0.2, audio/basic; q=0.1',
                [
                    'audio/pcm',
                    'audio/basic',
                ],
                'audio/pcm',
            ],
            [ // No whitespace after type, should pick the one that is the most specific.
                'text/vcard;version=3.0, text/vcard',
                [
                    'text/vcard',
                    'text/vcard; version=3.0',
                ],
                'text/vcard; version=3.0',
            ],
            [ // Same as last one, but order is different
                'text/vcard, text/vcard;version=3.0',
                [
                    'text/vcard; version=3.0',
                    'text/vcard',
                ],
                'text/vcard; version=3.0',
            ],
            [ // Charset should be ignored here.
                'text/vcard; charset=utf-8; version=3.0, text/vcard',
                [
                    'text/vcard',
                    'text/vcard; version=3.0',
                ],
                'text/vcard; version=3.0',
            ],
            [ // Undefined offset issue.
                'text/html, image/gif, image/jpeg, *; q=.2, */*; q=.2',
                ['application/xml', 'application/json', 'image/png'],
                'application/xml',
            ],
            [ // explicit q=1.0 on a wildcard must not beat a more specific range without q
                '*/*;q=1.0, text/html',
                ['application/json', 'text/html'],
                'text/html',
            ],
            [ // explicit q=1 on a wildcard must not beat a more specific range without q
                '*/*;q=1, text/html',
                ['application/json', 'text/html'],
                'text/html',
            ],
            [ // explicit q=1.0 and no q are the same quality, so the first available option wins
                'text/plain;q=1.0, text/html',
                ['text/html', 'text/plain'],
                'text/html',
            ],
            [ // same as above with the explicit q=1.0 second
                'text/plain, text/html;q=1.0',
                ['text/html', 'text/plain'],
                'text/html',
            ],
            [ // the most specific range determines the quality, not the wildcard
                'text/plain;q=0.2, */*;q=0.8',
                ['text/plain', 'text/html'],
                'text/html',
            ],
            [ // same as above with a subtype wildcard first
                'text/*, text/plain;q=0.9',
                ['text/plain', 'text/html'],
                'text/html',
            ],
            [ // q=0 excludes a type that the wildcard would accept
                'text/plain;q=0, */*',
                ['text/plain', 'text/html'],
                'text/html',
            ],
            [ // q=0 for the only available option
                '*/*, text/plain;q=0',
                ['text/plain'],
                null,
            ],
            [ // empty list elements are ignored
                'text/html, , text/plain;q=0.5,',
                ['text/plain', 'text/html'],
                'text/html',
            ],
            [ // broken values are ignored
                'foo, text/plain',
                ['text/html', 'text/plain'],
                'text/plain',
            ],
        ];
    }
}
