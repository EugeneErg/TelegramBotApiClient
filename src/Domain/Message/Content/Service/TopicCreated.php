<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

/**
 * A forum topic was created.
 */
final readonly class TopicCreated implements ServiceEvent
{
    public function __construct(
        public string $name,
        public ?TopicIconColor $color,
        public ?CustomEmojiId $icon = null,
        public bool $nameImplicit = false,
    ) {}
}
