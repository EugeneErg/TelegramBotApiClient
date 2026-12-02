<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LocationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * Sends a location (possibly live), or the given content instead of it.
 */
final readonly class Location extends InlineResult
{
    public ?Thumbnail $thumbnail;

    public function __construct(
        InlineResultId|string $id,
        public string $title,
        public LocationMessage $location,
        Thumbnail|Url|string|null $thumbnail = null,
        ?InlineKeyboard $keyboard = null,
        public ?InlineMessageContent $content = null,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
        $this->thumbnail = $thumbnail === null ? null : Thumbnail::of($thumbnail);
    }
}
