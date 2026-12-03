<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;

use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;

/**
 * A map centred on a point.
 */
final readonly class MapBlock implements RichBlock
{
    /**
     * @param ?int $zoom 0-24
     */
    public function __construct(
        public GeoPoint $center,
        public ?int $zoom = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?Caption $caption = null,
    ) {}
}
