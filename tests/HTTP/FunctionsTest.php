<?php

declare(strict_types=1);

namespace Sabre\HTTP;

use PHPUnit\Framework\Attributes\DataProvider;

class FunctionsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @param array<int, string> $result
     * @param array<int, string> $values1
     * @param array<int, string> $values2
     */
    #[DataProvider('getHeaderValuesDataOnValues2')]
    public function testGetHeaderValuesOnValues2(array $result, array $values1, array $values2): void
    {
        self::assertEquals($result, getHeaderValues($values1, $values2));
    }

    /**
     * @return array<int, array<int, array<int, string>>>
     */
    public static function getHeaderValuesDataOnValues2(): array
    {
        return [
            [
                ['a', 'b'],
                ['a'],
                ['b'],
            ],
            [
                ['a', 'b', 'c', 'd', 'e'],
                ['a', 'b', 'c'],
                ['d', 'e'],
            ],
        ];
    }

    /**
     * @param string            $input
     * @param array<int, mixed> $output
     */
    #[DataProvider('getHeaderValuesData')]
    public function testGetHeaderValues($input, array $output): void
    {
        self::assertEquals(
            $output,
            getHeaderValues($input)
        );
    }

    /**
     * @return array<int, mixed>
     */
    public static function getHeaderValuesData(): array
    {
        return [
            [
                'a',
                ['a'],
            ],
            [
                'a,b',
                ['a', 'b'],
            ],
            [
                'a, b',
                ['a', 'b'],
            ],
            [
                ['a, b'],
                ['a', 'b'],
            ],
            [
                ['a, b', 'c', 'd,e'],
                ['a', 'b', 'c', 'd', 'e'],
            ],
        ];
    }

    /**
     * @param string            $input
     * @param array<int, mixed> $output
     */
    #[DataProvider('preferData')]
    public function testPrefer($input, array $output): void
    {
        self::assertEquals(
            $output,
            parsePrefer($input)
        );
    }

    /**
     * @return array<int, mixed>
     */
    public static function preferData(): array
    {
        return [
            [
                'foo; bar',
                ['foo' => true],
            ],
            [
                'foo; bar=""',
                ['foo' => true],
            ],
            [
                'foo=""; bar',
                ['foo' => true],
            ],
            [
                'FOO',
                ['foo' => true],
            ],
            [
                'respond-async',
                ['respond-async' => true],
            ],
            [
                ['respond-async, wait=100', 'handling=lenient'],
                ['respond-async' => true, 'wait' => 100, 'handling' => 'lenient'],
            ],
            [
                ['respond-async, wait=100, handling=lenient'],
                ['respond-async' => true, 'wait' => 100, 'handling' => 'lenient'],
            ],
            // Old values
            [
                'return-asynch, return-representation',
                ['respond-async' => true, 'return' => 'representation'],
            ],
            [
                'return-minimal',
                ['return' => 'minimal'],
            ],
            [
                'strict',
                ['handling' => 'strict'],
            ],
            [
                'lenient',
                ['handling' => 'lenient'],
            ],
            // Only the first instance of a preference counts
            [
                'return=minimal, return=representation',
                ['return' => 'minimal'],
            ],
            [
                ['wait=10', 'foo, Wait=100'],
                ['wait' => 10, 'foo' => true],
            ],
            [
                'return-minimal, return=representation',
                ['return' => 'minimal'],
            ],
            // Invalid token
            [
                ['foo=%bar%'],
                [],
            ],
        ];
    }

    public function testParseHTTPDate(): void
    {
        $times = [
            'Wed, 13 Oct 2010 10:26:00 GMT',
            'Wednesday, 13-Oct-10 10:26:00 GMT',
            'Wed Oct 13 10:26:00 2010',
        ];

        $expected = 1286965560;

        foreach ($times as $time) {
            $result = parseDate($time);
            self::assertEquals($expected, $result->format('U'));
        }

        $result = parseDate('Wed Oct  6 10:26:00 2010');
        self::assertEquals(1286360760, $result->format('U'));
    }

    public function testParseHTTPDateFail(): void
    {
        $times = [
            // random string
            'NOW',
            // not-GMT timezone
            'Wednesday, 13-Oct-10 10:26:00 UTC',
            // No space before the 6
            'Wed Oct 6 10:26:00 2010',
            // Invalid day
            'Wed Oct  0 10:26:00 2010',
            'Wed Oct 32 10:26:00 2010',
            'Wed, 0 Oct 2010 10:26:00 GMT',
            'Wed, 32 Oct 2010 10:26:00 GMT',
            'Wednesday, 32-Oct-10 10:26:00 GMT',
            // Invalid hour
            'Wed, 13 Oct 2010 24:26:00 GMT',
            'Wednesday, 13-Oct-10 24:26:00 GMT',
            'Wed Oct 13 24:26:00 2010',
        ];

        foreach ($times as $time) {
            self::assertFalse(parseDate($time), 'We used the string: '.$time);
        }
    }

    public function testTimezones(): void
    {
        $default = date_default_timezone_get();
        date_default_timezone_set('Europe/Amsterdam');

        $this->testParseHTTPDate();

        date_default_timezone_set($default);
    }

    public function testToHTTPDate(): void
    {
        $dt = new \DateTime('2011-12-10 12:00:00 +0200');

        self::assertEquals(
            'Sat, 10 Dec 2011 10:00:00 GMT',
            toDate($dt)
        );
    }

    public function testParseMimeTypeOnInvalidMimeType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Not a valid mime-type: invalid_mime_type');

        parseMimeType('invalid_mime_type');
    }
}
