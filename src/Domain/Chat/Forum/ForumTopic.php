<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Forum;

use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;

final readonly class ForumTopic
{
    /**
     * @param MessageThreadId $id send messages to the topic with SendOptions::inThread()
     * @param ?TopicIconColor $color null for a color unknown to the library
     * @param bool $nameImplicit the name was not set explicitly and may need to be changed
     */
    public function __construct(
        public MessageThreadId $id,
        public string $name,
        public ?TopicIconColor $color,
        public ?CustomEmojiId $icon = null,
        public bool $nameImplicit = false,
    ) {}
}
