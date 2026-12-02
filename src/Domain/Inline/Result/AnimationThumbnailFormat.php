<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

enum AnimationThumbnailFormat: string
{
    case Jpeg = 'image/jpeg';
    case Gif = 'image/gif';
    case Mp4 = 'video/mp4';
}
