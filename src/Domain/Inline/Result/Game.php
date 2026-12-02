<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use InvalidArgumentException;

/**
 * Sends a game registered in @BotFather.
 */
final readonly class Game extends InlineResult
{
    /**
     * @param ?InlineKeyboard $keyboard its first button must launch the game; a "Play" button is added if omitted
     */
    public function __construct(
        InlineResultId|string $id,
        public string $shortName,
        ?InlineKeyboard $keyboard = null,
    ) {
        if ($shortName === '') {
            throw new InvalidArgumentException('Game short name must not be empty.');
        }

        parent::__construct(InlineResultId::of($id), $keyboard);
    }
}
