<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use EugeneErg\TelegramBotApiClient\Domain\File\LivePhotoFile;

final readonly class PaidMediaLivePhoto implements PaidMediaItem
{
    public function __construct(public LivePhotoFile $livePhoto) {}
}
