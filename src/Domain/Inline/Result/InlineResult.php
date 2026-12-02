<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;

/**
 * One result of an inline query, a Web App query or a prepared message.
 */
abstract readonly class InlineResult
{
    public function __construct(
        public InlineResultId $id,
        public ?InlineKeyboard $keyboard,
    ) {}
}
