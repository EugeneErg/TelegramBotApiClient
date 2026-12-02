<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;

/**
 * Sends a sticker stored on Telegram servers, or the given content instead of it.
 */
final readonly class Sticker extends InlineResult
{
    public function __construct(
        InlineResultId|string $id,
        public FileId $sticker,
        ?InlineKeyboard $keyboard = null,
        public ?InlineMessageContent $content = null,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
    }
}
