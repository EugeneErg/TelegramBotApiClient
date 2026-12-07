<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

/**
 * Totals of anonymous reactions to a message; updates are grouped and may come with a delay of a few minutes.
 */
final readonly class ReactionCounts
{
    /**
     * @param list<ReactionCount> $counts
     */
    public function __construct(
        public Chat $chat,
        public MessageId $messageId,
        public DateTimeImmutable $at,
        public array $counts,
    ) {
        Elements::check($counts, 'Reaction counts counts', ReactionCount::class);
    }
}
