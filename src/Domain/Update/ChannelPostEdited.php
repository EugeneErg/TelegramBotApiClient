<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * A channel post known to the bot was edited.
 */
final readonly class ChannelPostEdited implements MessageEvent
{
    public function __construct(public Message $message) {}

    public function message(): Message
    {
        return $this->message;
    }
}
