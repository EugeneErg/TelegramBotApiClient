<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Background;

/**
 * How a background is filled. Colors are RGB24 integers.
 *
 * @phpstan-sealed FreeformGradientFill|GradientFill|SolidFill
 */
interface BackgroundFill {}
