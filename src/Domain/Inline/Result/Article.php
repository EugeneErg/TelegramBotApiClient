<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * A line in the list (title, description, picture) that sends the given message.
 */
final readonly class Article extends InlineResult
{
    public ?Url $url;

    public ?Thumbnail $thumbnail;

    /**
     * @param Url|string|null $url link shown with the result
     */
    public function __construct(
        InlineResultId|string $id,
        public string $title,
        public InlineMessageContent $content,
        public ?string $description = null,
        Url|string|null $url = null,
        Thumbnail|Url|string|null $thumbnail = null,
        ?InlineKeyboard $keyboard = null,
    ) {
        parent::__construct(InlineResultId::of($id), $keyboard);
        $this->url = is_string($url) ? new Url($url) : $url;
        $this->thumbnail = $thumbnail === null ? null : Thumbnail::of($thumbnail);
    }
}
