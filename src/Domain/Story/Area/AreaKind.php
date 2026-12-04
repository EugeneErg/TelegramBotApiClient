<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

/**
 * What a story area shows: {@see LocationArea}, {@see ReactionArea}, {@see LinkArea}, {@see WeatherArea} or {@see UniqueGiftArea}.
 *
 * @phpstan-sealed LinkArea|LocationArea|ReactionArea|UniqueGiftArea|WeatherArea
 */
interface AreaKind {}
