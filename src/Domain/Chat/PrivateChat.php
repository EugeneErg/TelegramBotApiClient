<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

final readonly class PrivateChat extends Chat
{
    public function __construct(
        ChatId $id,
        public string $firstName,
        public ?string $lastName = null,
        public ?ChatUsername $username = null,
    ) {
        parent::__construct($id);
    }

    public function displayName(): string
    {
        return trim($this->firstName . ' ' . ($this->lastName ?? ''));
    }
}
