<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use LogicException;

/**
 * @internal
 */
final readonly class ReactionMapper
{
    public function reaction(Reaction\Reaction $reaction): W\ReactionType
    {
        return match (true) {
            $reaction instanceof Reaction\EmojiReaction => new W\ReactionTypeEmoji($reaction->emoji),
            $reaction instanceof Reaction\CustomEmojiReaction => new W\ReactionTypeCustomEmoji($reaction->emoji->value),
            $reaction instanceof Reaction\PaidReaction => new W\ReactionTypePaid(),
            default => throw new LogicException(sprintf('Unsupported reaction %s.', $reaction::class)),
        };
    }
}
