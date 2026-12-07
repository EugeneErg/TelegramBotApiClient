<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;

/**
 * Where a boost came from: {@see PremiumBoost}, {@see GiftCodeBoost} or {@see GiveawayBoost}.
 *
 * @phpstan-sealed GiftCodeBoost|GiveawayBoost|PremiumBoost
 */
interface BoostSource {}
