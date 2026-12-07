<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

use EugeneErg\TelegramBotApiClient\Domain\File\AudioFile;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class ProfileAudios
{
    /**
     * @param int $total number of audios on the user's profile
     * @param list<AudioFile> $audios the requested page
     */
    public function __construct(
        public int $total,
        public array $audios,
    ) {
        Elements::check($audios, 'Profile audios audios', AudioFile::class);
    }
}
