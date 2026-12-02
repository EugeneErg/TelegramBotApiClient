<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;

final readonly class PaidMediaPhoto implements PaidMediaItem
{
    public function __construct(public PhotoSizes $photo) {}
}
