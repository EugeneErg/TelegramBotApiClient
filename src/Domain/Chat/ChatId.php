<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Numeric chat identifier. May exceed 32 bits (up to 52 significant bits).
 */
final readonly class ChatId implements ChatReference
{
    public function __construct(public int $value) {}

    /**
     * The id of a chat given in any of the forms the API accepts.
     */
    public static function of(Chat|self|int $chat): self
    {
        return match (true) {
            $chat instanceof Chat => $chat->id,
            $chat instanceof self => $chat,
            default => new self($chat),
        };
    }

    /**
     * The private chat with a user: it has the user's id.
     */
    public static function privateWith(PrivateChat|User|self|int $chat): self
    {
        return match (true) {
            $chat instanceof User => new self($chat->id->value),
            default => self::of($chat),
        };
    }

    /**
     * A chat given by id, username or object, as a reference the API accepts.
     */
    public static function reference(Chat|ChatReference|int $chat): ChatReference
    {
        return match (true) {
            $chat instanceof Chat => $chat->id,
            $chat instanceof ChatReference => $chat,
            default => new self($chat),
        };
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
