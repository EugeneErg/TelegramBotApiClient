<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

use EugeneErg\TelegramBotApiClient\Domain\File\DocumentFile;

final readonly class WallpaperBackground implements Background
{
    /**
     * @param int $darkThemeDimming percentage, 0-100
     */
    public function __construct(
        public DocumentFile $image,
        public int $darkThemeDimming,
        public bool $blurred = false,
        public bool $moving = false,
    ) {}
}
