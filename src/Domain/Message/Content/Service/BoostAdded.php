<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * A user boosted the chat.
 */
final readonly class BoostAdded implements ServiceEvent
{
    /**
     * @param int $count number of boosts added
     */
    public function __construct(
        public int $count,
    ) {}
}
