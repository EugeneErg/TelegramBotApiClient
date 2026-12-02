<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * Where a mask sticker is placed on faces.
 */
final readonly class MaskPosition
{
    /**
     * @param 'forehead'|'eyes'|'mouth'|'chin'|string $point
     * @param float $xShift shift by X-axis measured in widths of the mask scaled to the face size
     * @param float $yShift shift by Y-axis measured in heights of the mask scaled to the face size
     */
    public function __construct(
        public string $point,
        public float $xShift,
        public float $yShift,
        public float $scale,
    ) {}
}
