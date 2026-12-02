<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use InvalidArgumentException;

final readonly class Dice implements MessageContent
{
    public function __construct(
        public DiceEmoji $emoji,
        public int $value,
    ) {
        if ($value < 1 || $value > $emoji->maxValue()) {
            throw new InvalidArgumentException(sprintf('Dice value %d is out of range for %s.', $value, $emoji->value));
        }
    }
}
