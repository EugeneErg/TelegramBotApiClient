<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

/**
 * A chat as seen in messages and updates: {@see PrivateChat}, {@see Group}, {@see Supergroup} or {@see Channel}.
 *
 * @phpstan-sealed Channel|Group|PrivateChat|Supergroup
 */
abstract readonly class Chat
{
    public function __construct(public ChatId $id) {}

    /**
     * Human-readable name: the title of a group or channel, the full name of a user.
     */
    abstract public function displayName(): string;
}
