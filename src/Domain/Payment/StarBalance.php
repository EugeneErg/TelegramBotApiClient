<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;

/**
 * An amount of Telegram Stars with fractions: whole stars and billionths of a star. May be negative.
 */
final readonly class StarBalance
{
    /**
     * @param int $nanostars -999999999..999999999; has the same sign as $stars unless $stars is 0
     */
    public function __construct(
        public int $stars,
        public int $nanostars = 0,
    ) {
        if ($nanostars < -999999999 || $nanostars > 999999999 || ($stars > 0 && $nanostars < 0) || ($stars < 0 && $nanostars > 0)) {
            throw new InvalidArgumentException('Nanostars must be within one star and have the sign of the stars.');
        }
    }
}
