<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;

/**
 * The chat photo was changed.
 */
final readonly class PhotoChanged implements ServiceEvent
{
    public function __construct(public PhotoSizes $photo) {}
}
