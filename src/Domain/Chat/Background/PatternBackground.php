<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

use EugeneErg\TelegramBotApiClient\Domain\File\DocumentFile;

final readonly class PatternBackground implements Background
{
    /**
     * @param int $intensity of the pattern over the fill, 0-100
     * @param bool $inverted the pattern is a transparent mask over a black background
     */
    public function __construct(
        public DocumentFile $pattern,
        public BackgroundFill $fill,
        public int $intensity,
        public bool $inverted = false,
        public bool $moving = false,
    ) {}
}
