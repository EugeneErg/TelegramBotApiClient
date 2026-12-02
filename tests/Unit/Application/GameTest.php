<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\GameButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RemoveKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Game;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\GameMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GameTest extends TestCase
{
    private const GAME = ['title' => 'Snake', 'description' => 'Eat apples', 'photo' => [['file_id' => 'p', 'file_unique_id' => 'u', 'width' => 1, 'height' => 1]]];

    public function testSendsGame(): void
    {
        $client = new FakeRawClient(static fn(): W\Message => Wire::hydrate(Fixtures::message(1, ['game' => self::GAME + ['text' => 'Top: 10']]), W\Message::class));

        $sent = Gateways::bot($client)->send(new GameMessage('snake'), 42, InlineKeyboard::singleButton(new GameButton('Play')));

        self::assertInstanceOf(Game::class, $sent->content);
        self::assertSame('Top: 10', $sent->content->text?->value);
        $call = $client->lastCall();
        self::assertInstanceOf(M\SendGame::class, $call);
        self::assertSame('snake', $call->gameShortName);
        self::assertNotNull($call->replyMarkup);
    }

    public function testGameNeedsInlineKeyboard(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->send(new GameMessage('snake'), 42, new RemoveKeyboard());
    }

    public function testScores(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);

        self::assertNull($bot->setGameScore(new InlineMessageId('im'), 7, 100, force: true, editMessage: false));

        $client = new FakeRawClient(static fn(): array => [new W\GameHighScore(1, Wire::hydrate(Fixtures::user(7), W\User::class), 100)]);
        $scores = Gateways::bot($client)->gameHighScores(new ChatMessage(new ChatId(42), new MessageId(5)), 7);

        self::assertSame(100, $scores[0]->score);
        self::assertSame(7, $scores[0]->user->id->value);
        self::assertEquals(new M\GetGameHighScores(7, 42, 5), $client->lastCall());
    }

    public function testScoreTargetsNeedNumericChat(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->gameHighScores(new ChatMessage(new ChatUsername('@channel'), new MessageId(5)), 7);
    }

    public function testMapsReceivedGame(): void
    {
        $game = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['game' => self::GAME]), W\Message::class))->content;

        self::assertInstanceOf(Game::class, $game);
        self::assertSame('Snake', $game->title);
        self::assertNull($game->text);
    }
}
