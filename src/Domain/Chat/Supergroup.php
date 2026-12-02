<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

final readonly class Supergroup extends Chat
{
    /**
     * @param bool $isForum the supergroup has topics enabled
     * @param bool $isDirectMessages the supergroup is the direct messages chat of a channel
     */
    public function __construct(
        ChatId $id,
        public string $title,
        public ?ChatUsername $username = null,
        public bool $isForum = false,
        public bool $isDirectMessages = false,
    ) {
        parent::__construct($id);
    }

    public function displayName(): string
    {
        return $this->title;
    }
}
