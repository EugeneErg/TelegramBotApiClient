<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user (or a chat on behalf of which an anonymous administrator acts) changed their reactions to a message.
 */
final readonly class ReactionChange
{
    /**
     * @param list<Reaction> $old
     * @param list<Reaction> $new
     */
    public function __construct(
        public Chat $chat,
        public MessageId $messageId,
        public User|Chat $by,
        public DateTimeImmutable $at,
        public array $old,
        public array $new,
    ) {
        Elements::check($old, 'Reaction change old', Reaction::class);
        Elements::check($new, 'Reaction change new', Reaction::class);
    }

    /**
     * @return list<Reaction>
     */
    public function added(): array
    {
        return self::diff($this->new, $this->old);
    }

    /**
     * @return list<Reaction>
     */
    public function removed(): array
    {
        return self::diff($this->old, $this->new);
    }

    /**
     * @param list<Reaction> $from
     * @param list<Reaction> $without
     *
     * @return list<Reaction>
     */
    private static function diff(array $from, array $without): array
    {
        return array_values(array_filter(
            $from,
            static fn(Reaction $reaction): bool => array_filter($without, $reaction->equals(...)) === [],
        ));
    }
}
