<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward\ForwardOrigin;

/**
 * A message the reply points to that lives in another chat or forum topic.
 */
final readonly class ExternalReply
{
    /**
     * @param ?Chat $chat null if the original chat is private or hidden
     * @param ?MessageId $messageId null if the original chat is private or hidden
     * @param ?MessageContent $content null for a text message: Telegram sends only its link preview options
     */
    public function __construct(
        public ForwardOrigin $origin,
        public ?Chat $chat = null,
        public ?MessageId $messageId = null,
        public ?MessageContent $content = null,
        public ?LinkPreviewOptions $linkPreview = null,
    ) {}
}
