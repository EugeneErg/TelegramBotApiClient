<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

/**
 * An update kind that the domain model does not cover yet, kept as received.
 */
final readonly class UnsupportedUpdate implements UpdateEvent
{
    /**
     * @param string $type the update field name, e.g. "inline_query" (see {@see UpdateType})
     * @param array<string, mixed> $data the update exactly as received from Telegram
     */
    public function __construct(
        public string $type,
        public array $data,
    ) {}

    public function updateType(): ?UpdateType
    {
        return UpdateType::tryFrom($this->type);
    }
}
