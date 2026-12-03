<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use EugeneErg\TelegramBotApiClient\Domain\File\StickerFile;

/**
 * Model, symbol or backdrop of a unique gift.
 */
final readonly class UniqueGiftPart
{
    /**
     * @param ?StickerFile $sticker absent for a backdrop
     * @param int $rarityPerMille how many gifts of the kind have it, per thousand
     */
    public function __construct(
        public string $name,
        public int $rarityPerMille,
        public ?StickerFile $sticker = null,
        public ?BackdropColors $colors = null,
        public ?GiftRarity $rarity = null,
    ) {}
}
