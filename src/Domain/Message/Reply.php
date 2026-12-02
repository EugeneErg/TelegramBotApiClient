<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

/**
 * What a message replies to. The replied message is absent if it was deleted.
 */
final readonly class Reply
{
    public function __construct(
        public ?Message $message,
        public ?Quote $quote = null,
    ) {}
}
