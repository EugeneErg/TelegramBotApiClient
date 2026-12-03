<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

final readonly class SolidFill implements BackgroundFill
{
    public function __construct(public int $color) {}
}
