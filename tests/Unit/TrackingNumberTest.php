<?php

namespace Tests\Unit;

use App\Support\TrackingNumber;
use PHPUnit\Framework\TestCase;

class TrackingNumberTest extends TestCase
{
    public function test_body_is_16_characters_with_letters_only_in_allowed_places(): void
    {
        $withLetters = 0;
        for ($i = 0; $i < 2000; $i++) {
            $body = TrackingNumber::body();
            $this->assertSame(16, strlen($body));
            preg_match_all('/[A-Z]/', $body, $m, PREG_OFFSET_CAPTURE);
            if ($m[0]) {
                $withLetters++;
                $this->assertCount(2, $m[0]);
                $this->assertSame(0, $m[0][0][1]);
                $this->assertContains($m[0][1][1], [6, 7, 8, 9]);
            } else {
                $this->assertMatchesRegularExpression('/^[1-9][0-9]{15}$/', $body);
            }
            $this->assertDoesNotMatchRegularExpression('/[IO]/', $body);
        }
        $this->assertGreaterThan(800, $withLetters);
        $this->assertLessThan(1200, $withLetters);
    }

    public function test_normalise_and_pretty(): void
    {
        $this->assertSame('GWK48291M650218374', TrackingNumber::normalise(' gw k482 91m6-5021 8374 '));
        $this->assertNull(TrackingNumber::normalise('GW123'));
        $this->assertNull(TrackingNumber::normalise('GWK4829173650218374582'));
        $this->assertSame('GW K482 91M6 5021 8374', TrackingNumber::pretty('GWK48291M650218374'));
        $this->assertSame('ZX', TrackingNumber::cleanPrefix('zx'));
        $this->assertSame('Z9', TrackingNumber::cleanPrefix('z9'));
        $this->assertSame('GW7', TrackingNumber::cleanPrefix('gw-7'));
        $this->assertSame('GW', TrackingNumber::cleanPrefix('X'));
        $this->assertSame('GW', TrackingNumber::cleanPrefix('ABCDEFG'));
        $n = 'GW7'.TrackingNumber::body();
        $this->assertSame(19, strlen($n));
        $this->assertSame($n, TrackingNumber::normalise(strtolower($n)));
        $this->assertStringStartsWith('GW7 ', TrackingNumber::pretty($n));
        $this->assertSame('GW K482 9173 M502 1837', TrackingNumber::pretty('GWK4829173M5021837'));
    }
}
