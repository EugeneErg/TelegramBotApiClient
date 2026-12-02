<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

final readonly class WeatherArea implements AreaKind
{
    /**
     * @param float $temperature in degrees Celsius
     * @param int $backgroundColor ARGB
     */
    public function __construct(
        public float $temperature,
        public string $emoji,
        public int $backgroundColor,
    ) {}
}
