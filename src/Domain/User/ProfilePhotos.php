<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class ProfilePhotos
{
    /**
     * @param int $total number of photos the user has
     * @param list<PhotoSizes> $photos the requested page, newest first
     */
    public function __construct(
        public int $total,
        public array $photos,
    ) {
        Elements::check($photos, 'Profile photos photos', PhotoSizes::class);
    }
}
