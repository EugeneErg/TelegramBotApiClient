<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Game;

use EugeneErg\TelegramBotApiClient\Domain\User\User;

final readonly class GameHighScore
{
    /**
     * @param int $position place in the high score table, from 1
     */
    public function __construct(
        public int $position,
        public User $user,
        public int $score,
    ) {}
}
