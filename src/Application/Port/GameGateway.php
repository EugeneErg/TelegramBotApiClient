<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Game\GameHighScore;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * Scores of games.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface GameGateway
{
    public function setScore(ChatMessage|InlineMessageId $game, UserId $user, int $score, bool $force, bool $editMessage): ?Message;

    /**
     * @return list<GameHighScore>
     */
    public function highScores(ChatMessage|InlineMessageId $game, UserId $user): array;
}
