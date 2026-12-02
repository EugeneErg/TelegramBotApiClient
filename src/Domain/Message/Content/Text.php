<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\Message\LinkPreviewOptions;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Text implements MessageContent
{
    public function __construct(
        public FormattedText $text,
        public ?LinkPreviewOptions $linkPreview = null,
    ) {}
}
