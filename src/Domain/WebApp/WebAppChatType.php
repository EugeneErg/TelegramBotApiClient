<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\WebApp;

/**
 * The kind of chat a Mini App was opened from.
 */
enum WebAppChatType: string
{
    /** A private chat with the user who opened the Mini App. */
    case Sender = 'sender';
    case Private = 'private';
    case Group = 'group';
    case Supergroup = 'supergroup';
    case Channel = 'channel';
}
