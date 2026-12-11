<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Forward;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

/**
 * The original message was sent on behalf of a chat (e.g. by an anonymous administrator).
 */
final readonly class ChatOrigin extends ForwardOrigin
{
    public function __construct(DateTimeImmutable $sentAt, public Chat $chat, public ?string $authorSignature = null)
    {
        parent::__construct($sentAt);
    }
}
