<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

final readonly class FillBackground implements Background
{
    /**
     * @param int $darkThemeDimming percentage, 0-100
     */
    public function __construct(public BackgroundFill $fill, public int $darkThemeDimming) {}
}
