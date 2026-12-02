<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\VideoFile;

final readonly class PaidMediaVideo implements PaidMediaItem
{
    public function __construct(public VideoFile $video) {}
}
