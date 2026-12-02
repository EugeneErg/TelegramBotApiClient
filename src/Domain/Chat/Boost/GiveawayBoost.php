<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;

use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A giveaway of the chat: 4 boosts per Premium prize, or for Telegram Star prizes as many as stars / 500.
 */
final readonly class GiveawayBoost implements BoostSource
{
    /**
     * @param ?User $winner absent until the prize is claimed, or for unclaimed prizes
     */
    public function __construct(
        public MessageId $giveawayMessage,
        public ?User $winner = null,
        public ?int $prizeStars = null,
        public bool $unclaimed = false,
    ) {}
}
