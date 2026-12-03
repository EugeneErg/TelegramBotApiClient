<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

/**
 * Colors of a gift or share-screen backdrop, each as 0xRRGGBB.
 */
final readonly class BackdropColors
{
    public function __construct(
        public int $center,
        public int $edge,
        public int $symbol,
        public int $text,
    ) {}
}
