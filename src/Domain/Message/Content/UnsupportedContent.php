<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

/**
 * Content that the domain model does not cover yet. Nothing is lost: the whole
 * message is kept as received, and {@see $kind} names the field that carries the content.
 */
final readonly class UnsupportedContent implements MessageContent, Media
{
    /**
     * @param array<string, mixed> $data the message exactly as received from Telegram
     */
    public function __construct(
        public string $kind,
        public array $data,
    ) {}
}
