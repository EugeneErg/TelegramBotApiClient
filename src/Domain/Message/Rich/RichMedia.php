<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VoiceMessage;
use InvalidArgumentException;

/**
 * A media file embedded in HTML or Markdown of a rich message by a link with its id:
 * tg://photo?id=…, tg://video?id=…, tg://document?id=… or tg://audio?id=….
 *
 * Only the file and its properties are used: a caption is rejected, because Telegram
 * would silently drop it. Captions belong to the rich text around the media.
 */
final readonly class RichMedia
{
    /**
     * @param string $id 1-64 characters: A-Z, a-z, 0-9, _ and -
     */
    public function __construct(
        public string $id,
        public PhotoMessage|VideoMessage|AnimationMessage|AudioMessage|DocumentMessage|VoiceMessage $media,
    ) {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid rich media id: use 1-64 characters A-Z, a-z, 0-9, _ and -.', $id));
        }

        if ($media->caption !== null) {
            throw new InvalidArgumentException('Media inside a rich message cannot have its own caption: put the text into the rich message.');
        }
    }

    /**
     * Whether the media only refers to files already on Telegram's servers: drafts accept nothing else.
     */
    public function isStoredOnTelegram(): bool
    {
        return self::storedOnTelegram($this->media);
    }

    /**
     * @internal whether every file of the media is a FileId
     */
    public static function storedOnTelegram(PhotoMessage|VideoMessage|AnimationMessage|AudioMessage|DocumentMessage|VoiceMessage $media): bool
    {
        $files = match (true) {
            $media instanceof PhotoMessage => [$media->photo],
            $media instanceof VideoMessage => [$media->video, $media->thumbnail, $media->cover],
            $media instanceof AnimationMessage => [$media->animation, $media->thumbnail],
            $media instanceof AudioMessage => [$media->audio, $media->thumbnail],
            $media instanceof DocumentMessage => [$media->document, $media->thumbnail],
            $media instanceof VoiceMessage => [$media->voice],
        };

        foreach ($files as $file) {
            if ($file !== null && !$file instanceof FileId) {
                return false;
            }
        }

        return true;
    }
}
