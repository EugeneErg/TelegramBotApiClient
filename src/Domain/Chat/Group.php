<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

/**
 * Basic group. Migrates to a {@see Supergroup} when it grows or gets more settings.
 */
final readonly class Group extends Chat
{
    public function __construct(ChatId $id, public string $title)
    {
        parent::__construct($id);
    }

    public function displayName(): string
    {
        return $this->title;
    }
}
