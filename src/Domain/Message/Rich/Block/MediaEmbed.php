<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AnimationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\AudioMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DocumentMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VideoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use InvalidArgumentException;

/**
 * A photo, video, animation, audio, document or voice note to send inside a rich message.
 * The block caption replaces the media's own caption, which is rejected (Telegram would drop it);
 * the spoiler is taken from the media (PhotoMessage::$hasSpoiler and the like).
 * A received MediaBlock can be sent back as is: its files are reused by their FileId.
 */
final readonly class MediaEmbed implements RichBlock
{
    public function __construct(
        public PhotoMessage|VideoMessage|AnimationMessage|AudioMessage|DocumentMessage|VoiceMessage $media,
        public ?Caption $caption = null,
    ) {
        if ($media->caption !== null) {
            throw new InvalidArgumentException('Media inside a rich message cannot have its own caption: use the block caption.');
        }
    }

    public function isStoredOnTelegram(): bool
    {
        return RichMedia::storedOnTelegram($this->media);
    }
}
