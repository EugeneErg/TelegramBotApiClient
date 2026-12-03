<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestManagedBotButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ManagedBotCreated;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\ManagedBotChanged;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class ManagedBotsTest extends TestCase
{
    private const TOKEN = '987654:' . 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghi';

    public function testRequestButtonAndEvents(): void
    {
        $client = new FakeRawClient(static fn(): W\Message => Wire::hydrate(Fixtures::message(1, ['text' => 'x']), W\Message::class));
        Gateways::bot($client)->send(TextMessage::plain('Создайте бота'), new ChatId(42), new ReplyKeyboard([[new RequestManagedBotButton('Создать', 5, 'Помощник', 'my_helper_bot')]]));

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $call);
        self::assertInstanceOf(W\ReplyKeyboardMarkup::class, $call->replyMarkup);
        self::assertEquals(new W\KeyboardButtonRequestManagedBot(5, 'Помощник', 'my_helper_bot'), $call->replyMarkup->keyboard[0][0]->requestManagedBot);

        $created = Mappers::messages()->message(Wire::hydrate(Fixtures::message(2, ['managed_bot_created' => ['bot' => Fixtures::user(987654) + ['is_bot' => true]]]), W\Message::class))->content;
        self::assertInstanceOf(ManagedBotCreated::class, $created);
        self::assertSame(987654, $created->bot->id->value);

        $changed = Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, ['managed_bot' => ['user' => Fixtures::user(7), 'bot' => Fixtures::user(987654)]]), W\Update::class))->event;
        self::assertInstanceOf(ManagedBotChanged::class, $changed);
        self::assertSame(7, $changed->owner->id->value);

        $this->expectException(InvalidArgumentException::class);
        new RequestManagedBotButton('x', 1, suggestedUsername: '@bad');
    }

    public function testTokenAndAccess(): void
    {
        $client = new FakeRawClient(static fn(MethodInterface $method): mixed => match (true) {
            $method instanceof M\GetManagedBotToken, $method instanceof M\ReplaceManagedBotToken => self::TOKEN,
            $method instanceof M\GetManagedBotAccessSettings => Wire::hydrate(['is_access_restricted' => true, 'added_users' => [Fixtures::user(8)]], W\BotAccessSettings::class),
            default => true,
        });
        $managed = Gateways::bot($client)->managedBot(987654);

        self::assertSame(self::TOKEN, $managed->token()->value());
        self::assertSame(987654, $managed->replaceToken()->botId());
        $access = $managed->access();
        self::assertTrue($access->restricted);
        self::assertSame(8, $access->users[0]->id->value);

        $managed->restrictAccess([8, new UserId(9)]);
        $managed->openAccess();

        self::assertEquals([
            new M\SetManagedBotAccessSettings(987654, true, [8, 9]),
            new M\SetManagedBotAccessSettings(987654, false),
        ], array_slice($client->calls, -2));
    }

    public function testLimitsAndBrokenTokens(): void
    {
        $managed = Gateways::bot(new FakeRawClient(static fn(): string => 'not-a-token'))->managedBot(1);

        try {
            $managed->restrictAccess(range(1, 11));
            self::fail('More than 10 users were accepted.');
        } catch (InvalidArgumentException) {
        }

        try {
            (new ReflectionMethod($managed, 'restrictAccess'))->invoke($managed, ['seven']);
            self::fail('A string user was accepted.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(MappingException::class);
        $managed->token();
    }

    public function testPreparedKeyboardButton(): void
    {
        $client = new FakeRawClient(static fn(): W\PreparedKeyboardButton => new W\PreparedKeyboardButton('pk1'));

        $id = Gateways::bot($client)->user(7)->prepareKeyboardButton(new RequestManagedBotButton('Создать', 3));

        self::assertSame('pk1', $id->value);
        self::assertEquals(new M\SavePreparedKeyboardButton(7, new W\KeyboardButton('Создать', requestManagedBot: new W\KeyboardButtonRequestManagedBot(3))), $client->lastCall());
    }
}
