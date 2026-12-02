<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Shared;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Non-negative length of time with second precision (the unit used by the Bot API).
 */
final readonly class Duration
{
    private function __construct(public int $seconds) {}

    public static function seconds(int $seconds): self
    {
        if ($seconds < 0) {
            throw new InvalidArgumentException('Duration must not be negative.');
        }

        return new self($seconds);
    }

    public static function minutes(int $minutes): self
    {
        return self::seconds($minutes * 60);
    }

    /**
     * Converts a fixed-length interval. Months and years have no fixed length and are rejected.
     */
    public static function fromInterval(DateInterval $interval): self
    {
        if ($interval->y !== 0 || $interval->m !== 0) {
            throw new InvalidArgumentException('Intervals with months or years have no fixed length.');
        }

        $epoch = new DateTimeImmutable('@0');

        return self::seconds($epoch->add($interval)->getTimestamp() - $epoch->getTimestamp());
    }

    public function toInterval(): DateInterval
    {
        return new DateInterval('PT' . $this->seconds . 'S');
    }

    public function equals(self $other): bool
    {
        return $this->seconds === $other->seconds;
    }
}
