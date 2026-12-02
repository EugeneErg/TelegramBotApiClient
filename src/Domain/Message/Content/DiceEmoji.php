<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

enum DiceEmoji: string
{
    case Die = '🎲';
    case Darts = '🎯';
    case Bowling = '🎳';
    case Basketball = '🏀';
    case Football = '⚽';
    case SlotMachine = '🎰';

    public function maxValue(): int
    {
        return match ($this) {
            self::Die, self::Darts, self::Bowling => 6,
            self::Basketball, self::Football => 5,
            self::SlotMachine => 64,
        };
    }
}
