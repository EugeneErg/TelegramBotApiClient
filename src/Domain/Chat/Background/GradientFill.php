<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

final readonly class GradientFill implements BackgroundFill
{
    /**
     * @param int $rotationAngle clockwise, in degrees: 0-359
     */
    public function __construct(public int $topColor, public int $bottomColor, public int $rotationAngle) {}
}
