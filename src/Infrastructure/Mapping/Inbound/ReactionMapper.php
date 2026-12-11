<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class ReactionMapper
{
    public function __construct(private UserMapper $users) {}

    public function change(W\MessageReactionUpdated $update): Reaction\ReactionChange
    {
        $by = match (true) {
            $update->user !== null => $this->users->user($update->user),
            $update->actorChat !== null => $this->users->chat($update->actorChat),
            default => throw MappingException::because('Reaction update has neither a user nor an actor chat.'),
        };

        return new Reaction\ReactionChange(
            $this->users->chat($update->chat),
            new MessageId($update->messageId),
            $by,
            UserMapper::date($update->date),
            array_map($this->reaction(...), $update->oldReaction),
            array_map($this->reaction(...), $update->newReaction),
        );
    }

    public function counts(W\MessageReactionCountUpdated $update): Reaction\ReactionCounts
    {
        return new Reaction\ReactionCounts(
            $this->users->chat($update->chat),
            new MessageId($update->messageId),
            UserMapper::date($update->date),
            array_map(fn(W\ReactionCount $count): Reaction\ReactionCount => new Reaction\ReactionCount($this->reaction($count->type), $count->totalCount), $update->reactions),
        );
    }

    public function reaction(W\ReactionType $reaction): Reaction\Reaction
    {
        try {
            return match (true) {
                $reaction instanceof W\ReactionTypeEmoji => new Reaction\EmojiReaction($reaction->emoji),
                $reaction instanceof W\ReactionTypeCustomEmoji => new Reaction\CustomEmojiReaction(new CustomEmojiId($reaction->customEmojiId)),
                $reaction instanceof W\ReactionTypePaid => new Reaction\PaidReaction(),
                $reaction instanceof W\UnknownReactionType => throw MappingException::unknown('reaction', $reaction->getDiscriminator()),
            };
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid reaction.', $exception);
        }
    }
}
