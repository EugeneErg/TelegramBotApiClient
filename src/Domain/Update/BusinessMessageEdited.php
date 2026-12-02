<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * A message in a chat of a connected business account was edited.
 */
final readonly class BusinessMessageEdited implements MessageEvent
{
    public function __construct(public Message $message) {}

    public function message(): Message
    {
        return $this->message;
    }
}
