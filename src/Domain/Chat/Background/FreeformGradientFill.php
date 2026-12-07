<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class FreeformGradientFill implements BackgroundFill
{
    /**
     * @param list<int> $colors three or four base colors
     */
    public function __construct(public array $colors)
    {
        Elements::check($colors, 'Freeform gradient fill colors', 'int');
    }
}
