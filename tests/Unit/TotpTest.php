<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Security\Totp;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class TotpTest extends TestCase
{
    // The secret of the test vectors of RFC 6238, "12345678901234567890", in base32.
    private const string SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function testTheCodesAreTheLastSixDigitsOfTheRfcVectors(): void
    {
        self::assertSame('287082', (new Totp(new MockClock('@59')))->code(self::SECRET));
        self::assertSame('081804', (new Totp(new MockClock('@1111111109')))->code(self::SECRET));
        self::assertSame('050471', (new Totp(new MockClock('@1111111111')))->code(self::SECRET));
    }

    public function testACodeOfTheStepBeforeOrAfterIsRight(): void
    {
        $totp = new Totp(new MockClock('@1111111111'));
        $now = intdiv(1111111111, 30);

        self::assertSame($now - 1, $totp->step(self::SECRET, $totp->code(self::SECRET, -1)));
        self::assertSame($now, $totp->step(self::SECRET, $totp->code(self::SECRET)));
        self::assertSame($now + 1, $totp->step(self::SECRET, $totp->code(self::SECRET, 1)));
        self::assertNull($totp->step(self::SECRET, $totp->code(self::SECRET, 2)));
        self::assertNull($totp->step(self::SECRET, '000000'));
    }
}
