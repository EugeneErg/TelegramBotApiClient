<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InlineBotTest extends TestCase
{
    public function testAnswersInlineQuery(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);

        Gateways::bot($client)->answerInlineQuery(new InlineQueryId('q'), InlineAnswer::of(new Article('a', 'Hi', new TextMessage('Hi')))->personal());

        $call = $client->lastCall();
        self::assertInstanceOf(M\AnswerInlineQuery::class, $call);
        self::assertSame('q', $call->inlineQueryId);
        self::assertTrue($call->isPersonal);
        self::assertEquals([new W\InlineQueryResultArticle('a', 'Hi', new W\InputTextMessageContent('Hi'))], $call->results);
    }

    public function testAnswersWebAppQuery(): void
    {
        $client = new FakeRawClient(static fn(): W\SentWebAppMessage => new W\SentWebAppMessage('im'));

        $sent = Gateways::bot($client)->answerWebAppQuery('wq', new Article('a', 'Hi', new TextMessage('Hi')));

        self::assertSame('im', $sent?->value);
        $call = $client->lastCall();
        self::assertInstanceOf(M\AnswerWebAppQuery::class, $call);
        self::assertSame('wq', $call->webAppQueryId);
    }

    public function testSavesPreparedMessage(): void
    {
        $client = new FakeRawClient(static fn(): W\PreparedInlineMessage => new W\PreparedInlineMessage('pm', 1700000000));

        $prepared = Gateways::bot($client)->savePreparedInlineMessage(42, new Article('a', 'Hi', new TextMessage('Hi')), allowUsers: true, allowGroups: true);

        self::assertSame('pm', $prepared->id->value);
        self::assertSame(1700000000, $prepared->expiresAt->getTimestamp());
        $call = $client->lastCall();
        self::assertInstanceOf(M\SavePreparedInlineMessage::class, $call);
        self::assertSame(42, $call->userId);
        self::assertTrue($call->allowUserChats);
        self::assertNull($call->allowBotChats);
        self::assertTrue($call->allowGroupChats);
    }

    public function testPreparedMessageMustBeShareableSomewhere(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->savePreparedInlineMessage(42, new Article('a', 'Hi', new TextMessage('Hi')));
    }
}
