<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\Widget\Widget;

/**
 * A received message with an HTML widget.
 */
final readonly class WidgetContent implements MessageContent
{
    public function __construct(
        public Widget $widget,
        public ?FormattedText $caption = null,
        public bool $captionAboveMedia = false,
    ) {}
}
