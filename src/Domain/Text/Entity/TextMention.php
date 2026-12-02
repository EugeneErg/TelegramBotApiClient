<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Mention of a user without a username.
 */
final readonly class TextMention extends MessageEntity
{
    public function __construct(int $offset, int $length, public User $user)
    {
        parent::__construct($offset, $length);
    }
}
