<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;

/**
 * A live photo inside a {@see PaidMediaMessage}.
 */
final readonly class PaidLivePhoto implements PaidMediaFile
{
    public function __construct(public FileSource $video, public FileSource $photo) {}
}
