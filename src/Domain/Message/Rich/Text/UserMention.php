<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A mention of a user without a username, by their identifier.
 */
final readonly class UserMention implements RichText
{
    public function __construct(public RichText $text, public User $user) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
