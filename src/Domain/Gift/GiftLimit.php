<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

/**
 * How many gifts of a limited kind can be sent in total and how many are left.
 */
final readonly class GiftLimit
{
    public function __construct(
        public int $total,
        public int $remaining,
    ) {}
}
