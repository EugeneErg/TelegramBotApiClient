<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Sticker;

use EugeneErg\TelegramBotApiClient\Domain\File\FileSource;
use EugeneErg\TelegramBotApiClient\Domain\File\MaskPosition;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use InvalidArgumentException;

/**
 * A sticker to add to a set: the file, its format and emoji; keywords for regular and custom emoji stickers,
 * a mask position for masks.
 */
final readonly class NewSticker
{
    /** @var non-empty-list<string> */
    public array $emoji;

    /** @var list<string> */
    public array $keywords;

    /**
     * @param FileSource $file .WEBP or .PNG image, .TGS animation or .WEBM video, per the format
     * @param non-empty-list<string> $emoji 1-20 emoji
     * @param list<string> $keywords 0-20 search keywords, up to 64 characters in total
     */
    public function __construct(
        public FileSource $file,
        public StickerFormat $format,
        array $emoji,
        array $keywords = [],
        public ?MaskPosition $maskPosition = null,
    ) {
        Elements::check($emoji, 'Sticker emoji', 'string');
        Elements::check($keywords, 'Sticker keywords', 'string');

        if ($emoji === [] || count($emoji) > 20) {
            throw new InvalidArgumentException('A sticker has 1-20 emoji.');
        }

        if (count($keywords) > 20 || mb_strlen(implode('', $keywords)) > 64) {
            throw new InvalidArgumentException('A sticker has up to 20 keywords of up to 64 characters in total.');
        }

        if ($keywords !== [] && $maskPosition !== null) {
            throw new InvalidArgumentException('Masks have no keywords.');
        }

        $this->emoji = array_values($emoji);
        $this->keywords = array_values($keywords);
    }
}
