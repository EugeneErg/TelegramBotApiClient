<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\File\AnimationFile;
use EugeneErg\TelegramBotApiClient\Domain\File\AudioFile;
use EugeneErg\TelegramBotApiClient\Domain\File\DocumentFile;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\File\VideoFile;
use EugeneErg\TelegramBotApiClient\Domain\File\VoiceFile;

/**
 * A photo, video, animation, audio, document or voice note in a received rich message.
 */
final readonly class MediaBlock implements RichBlock
{
    public function __construct(
        public PhotoSizes|VideoFile|AnimationFile|AudioFile|DocumentFile|VoiceFile $file,
        public ?Caption $caption = null,
        public bool $hasSpoiler = false,
    ) {}
}
