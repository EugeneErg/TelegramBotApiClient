<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\VideoNoteFile;

final readonly class VideoNote implements MessageContent
{
    public function __construct(public VideoNoteFile $videoNote) {}
}
