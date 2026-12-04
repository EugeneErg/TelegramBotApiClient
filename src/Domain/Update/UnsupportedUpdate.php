<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

/**
 * An update the domain model cannot represent, kept as received: either a kind the library
 * does not cover yet, or a known kind whose content breaks the model (then {@see $reason} says why).
 * Such an update still moves the polling offset, so it never blocks the updates after it.
 */
final readonly class UnsupportedUpdate implements UpdateEvent
{
    /**
     * @param string $type the update field name, e.g. "inline_query" (see {@see UpdateType})
     * @param array<string, mixed> $data the update exactly as received from Telegram
     * @param ?string $reason why a known kind of update could not be mapped; null for an unknown kind
     */
    public function __construct(
        public string $type,
        public array $data,
        public ?string $reason = null,
    ) {}

    public function updateType(): ?UpdateType
    {
        return UpdateType::tryFrom($this->type);
    }
}
