<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * The user chose a chat with a request button.
 */
final readonly class ChatShared implements ServiceEvent
{
    /**
     * @param int $requestId identifies the button
     */
    public function __construct(
        public int $requestId,
        public SharedChat $chat,
    ) {}
}
