<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\InputFieldPlaceholder;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;

/**
 * Shows the reply interface to the user, as if they selected "Reply" on the bot's message.
 */
final readonly class ForceReply implements ReplyMarkup
{
    public function __construct(
        public ?InputFieldPlaceholder $placeholder = null,
        public bool $selective = false,
    ) {}
}
