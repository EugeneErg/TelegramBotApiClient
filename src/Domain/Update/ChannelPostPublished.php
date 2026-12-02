<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * A new post in a channel.
 */
final readonly class ChannelPostPublished implements MessageEvent
{
    public function __construct(public Message $message) {}

    public function message(): Message
    {
        return $this->message;
    }
}
