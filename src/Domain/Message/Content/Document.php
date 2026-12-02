<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\DocumentFile;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;

final readonly class Document implements MessageContent, Media
{
    public function __construct(
        public DocumentFile $document,
        public ?FormattedText $caption = null,
    ) {}
}
