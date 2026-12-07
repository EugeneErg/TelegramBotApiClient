<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;

/**
 * An event about a message: listen to this interface to handle new and edited messages and posts alike.
 *
 * @phpstan-sealed BusinessMessageEdited|BusinessMessageReceived|ChannelPostEdited|ChannelPostPublished|MessageEdited|MessageReceived
 */
interface MessageEvent extends UpdateEvent
{
    public function message(): Message;
}
