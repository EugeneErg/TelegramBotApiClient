<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * A giveaway without public winners was completed.
 */
final readonly class GiveawayCompleted implements ServiceEvent
{
    public function __construct(
        public int $winnerCount,
        public ?int $unclaimedPrizeCount = null,
        public ?Message $giveaway = null,
        public bool $starGiveaway = false,
    ) {}
}
