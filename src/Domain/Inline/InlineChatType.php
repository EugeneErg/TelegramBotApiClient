<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

/**
 * Where the inline query was typed.
 */
enum InlineChatType: string
{
    /** The private chat of the user with the bot itself. */
    case Sender = 'sender';
    case Private = 'private';
    case Group = 'group';
    case Supergroup = 'supergroup';
    case Channel = 'channel';
}
