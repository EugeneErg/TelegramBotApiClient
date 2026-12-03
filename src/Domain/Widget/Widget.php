<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

/**
 * A widget as received in a message.
 */
final readonly class Widget
{
    /**
     * @param ?WidgetId $id set for shared widgets
     */
    public function __construct(
        public string $html,
        public ?WidgetId $id = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $publicData = null,
        public ?string $chatData = null,
    ) {}

    public function isShared(): bool
    {
        return $this->id !== null;
    }
}
