<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * A file stored on Telegram servers; Bot::download() accepts any of them.
 *
 * @phpstan-sealed AnimationFile|AudioFile|DocumentFile|FileInfo|LivePhotoFile|MediaFile|PhotoSize|StickerFile|StoredFile|VideoFile|VideoNoteFile|VideoQuality|VoiceFile
 */
interface TelegramFile
{
    public function info(): FileInfo;
}
