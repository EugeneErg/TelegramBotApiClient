<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\ReplyMarkup;

/**
 * Removes the reply keyboard and shows the system keyboard.
 */
final readonly class RemoveKeyboard implements ReplyMarkup
{
    /**
     * @param bool $selective remove only for mentioned users and the sender of the replied message
     */
    public function __construct(public bool $selective = false) {}
}
