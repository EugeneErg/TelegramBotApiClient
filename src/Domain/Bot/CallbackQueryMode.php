<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

/**
 * How a callback query refers to the message with the button when the bot cannot access that message.
 */
enum CallbackQueryMode: string
{
    /** Always the message; an inaccessible one if the bot cannot see it. */
    case Default = 'default';
    /** The inline message id when the message is inaccessible. */
    case Auto = 'auto';
    /** Always the inline message id. */
    case Inline = 'inline';
}
