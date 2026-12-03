<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\GameGateway;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Game\GameHighScore;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\MessageMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\Flag;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class GameAdapter implements GameGateway
{
    public function __construct(
        private RawClientInterface $client,
        private MessageMapper $messages,
        private UserMapper $users,
    ) {}

    public function setScore(ChatMessage|InlineMessageId $game, UserId $user, int $score, bool $force, bool $editMessage): ?Message
    {
        $result = $this->client->call(new M\SetGameScore(...[
            'userId' => $user->value,
            'score' => $score,
            'force' => Flag::orNull($force),
            'disableEditMessage' => $editMessage ? null : true,
            ...self::target($game),
        ]));

        if ($game instanceof InlineMessageId) {
            return null;
        }

        return $result instanceof W\Message ? $this->messages->message($result) : throw MappingException::because('Telegram did not return the game message.');
    }

    public function highScores(ChatMessage|InlineMessageId $game, UserId $user): array
    {
        return array_map(
            fn(W\GameHighScore $score): GameHighScore => new GameHighScore($score->position, $this->users->user($score->user), $score->score),
            $this->client->call(new M\GetGameHighScores(...['userId' => $user->value, ...self::target($game)])),
        );
    }

    /**
     * Game methods address the chat by its numeric id only.
     *
     * @return array{chatId?: int, messageId?: int, inlineMessageId?: string}
     */
    private static function target(ChatMessage|InlineMessageId $game): array
    {
        if ($game instanceof InlineMessageId) {
            return ['inlineMessageId' => $game->value];
        }

        return $game->chat instanceof ChatId
            ? ['chatId' => $game->chat->value, 'messageId' => $game->messageId->value]
            : throw new InvalidArgumentException('A game message is addressed by the numeric chat id.');
    }
}
