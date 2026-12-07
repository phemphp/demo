<?php

namespace App\Security;

use Psr\Clock\ClockInterface;

final class Totp
{
    // RFC 6238 with the defaults of the authenticator apps: 6 digits, a new code each 30 seconds.
    private const int PERIOD = 30;
    private const int DIGITS = 6;

    public function __construct(
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @param int $offset 0 for the code of now, -1 for the code before it
     */
    public function code(string $secret, int $offset = 0): string
    {
        return $this->codeAt($secret, $this->now() + $offset);
    }

    /**
     * The time step of the code: the step of now, or the step before or after it, as the clock of
     * a phone can differ from the clock of the server. Null for a wrong code.
     */
    public function step(string $secret, string $code): ?int
    {
        $now = $this->now();

        foreach ([$now - 1, $now, $now + 1] as $step) {
            if (hash_equals($this->codeAt($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    private function now(): int
    {
        return intdiv($this->clock->now()->getTimestamp(), self::PERIOD);
    }

    private function codeAt(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::decode($secret), true);

        // The dynamic truncation of RFC 4226: 31 bits at the offset that the last 4 bits give.
        $offset = \ord($hash[19]) & 0xF;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 10 ** self::DIGITS), self::DIGITS, '0', \STR_PAD_LEFT);
    }

    private static function decode(string $base32): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(strtoupper(rtrim($base32, '='))) as $char) {
            $bits .= str_pad(decbin((int) strpos($alphabet, $char)), 5, '0', \STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $byte) {
            if (8 === \strlen($byte)) {
                $bytes .= \chr((int) bindec($byte));
            }
        }

        return $bytes;
    }
}
