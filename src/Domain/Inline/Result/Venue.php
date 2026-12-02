<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VenueMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * Sends a venue, or the given content instead of it; the list shows the venue title.
 */
final readonly class Venue extends InlineResult
{
    public ?Thumbnail $thumbnail;

    public function __construct(
        InlineResultId|string $id,
        public VenueMessage $venue,
        Thumbnail|Url|string|null $thumbnail = null,
        ?InlineKeyboard $keyboard = null,
        public ?InlineMessageContent $content = null,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
        $this->thumbnail = $thumbnail === null ? null : Thumbnail::of($thumbnail);
    }
}
