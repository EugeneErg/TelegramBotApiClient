<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

/**
 * Background of a regular gift, each color as 0xRRGGBB.
 */
final readonly class GiftBackground
{
    public function __construct(public int $center, public int $edge, public int $text) {}
}
