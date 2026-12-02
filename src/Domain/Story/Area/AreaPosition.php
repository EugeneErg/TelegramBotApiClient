<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

/**
 * Where an area is on a story; all values are percentages of the media size except the angle.
 */
final readonly class AreaPosition
{
    /**
     * @param float $x center, % of the width
     * @param float $y center, % of the height
     * @param float $rotation clockwise, 0-360 degrees
     * @param float $cornerRadius % of the width
     */
    public function __construct(
        public float $x,
        public float $y,
        public float $width,
        public float $height,
        public float $rotation = 0.0,
        public float $cornerRadius = 0.0,
    ) {}
}
