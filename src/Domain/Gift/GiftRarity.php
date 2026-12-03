<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

/**
 * Rarity of a crafted unique gift model.
 */
enum GiftRarity: string
{
    case Uncommon = 'uncommon';
    case Rare = 'rare';
    case Epic = 'epic';
    case Legendary = 'legendary';
}
