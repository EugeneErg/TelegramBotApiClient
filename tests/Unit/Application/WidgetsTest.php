<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\WidgetContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\SharedWidgetQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\WidgetQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Widget\DataQuery;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SentTransactionQuery;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SharedWidgetMessage;
use EugeneErg\TelegramBotApiClient\Domain\Widget\SignedDataQuery;
use EugeneErg\TelegramBotApiClient\Domain\Widget\UnsupportedWidgetQueryKind;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetId;
use EugeneErg\TelegramBotApiClient\Domain\Widget\WidgetMessage;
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

final class WidgetsTest extends TestCase
{
    public function testSendingWidgetsAndReadingThemBack(): void
    {
        $client = $this->client();
        $bot = Gateways::bot($client);

        $sent = $bot->send(new WidgetMessage('<b>счётчик</b>', height: 120, publicData: '{"n":1}', caption: 'Виджет', allowQueries: true, shared: true), new ChatId(42), options: (new SendOptions())->silently());
        self::assertEquals(new M\SendWidget(
            chatId: 42,
            html: '<b>счётчик</b>',
            height: 120,
            publicData: '{"n":1}',
            caption: 'Виджет',
            allowQueries: true,
            isShared: true,
            disableNotification: true,
        ), $client->lastCall());

        self::assertInstanceOf(WidgetContent::class, $sent->content);
        self::assertTrue($sent->content->widget->isShared());
        self::assertSame('w1', $sent->content->widget->id?->value);
        self::assertSame('Виджет', $sent->content->caption?->value);

        $bot->send(new SharedWidgetMessage(new WidgetId('w1'), chatData: 'мой'), new ChatId(43));
        self::assertEquals(new M\SendSharedWidget(43, 'w1', chatData: 'мой'), $client->lastCall());
    }

    public function testLimitsAndUnsupportedOptions(): void
    {
        foreach ([
            static fn(): WidgetMessage => new WidgetMessage(''),
            static fn(): WidgetMessage => new WidgetMessage(str_repeat('x', 32_769)),
            static fn(): WidgetMessage => new WidgetMessage(bin2hex(random_bytes(8_000))),
            static fn(): WidgetMessage => new WidgetMessage('<b/>', publicData: str_repeat('я', 513)),
            static fn(): WidgetMessage => new WidgetMessage('<b/>', height: 0),
            static fn(): SharedWidgetMessage => new SharedWidgetMessage(new WidgetId('w'), chatData: str_repeat('x', 1025)),
        ] as $i => $create) {
            try {
                $create();
                self::fail("Invalid widget #{$i} was accepted.");
            } catch (InvalidArgumentException) {
            }
        }

        $this->expectException(InvalidArgumentException::class);
        Gateways::bot($this->client())->send(new WidgetMessage('<b/>'), new ChatId(42), options: (new SendOptions())->forBusinessConnection(new BusinessConnectionId('b')));
    }

    public function testQueriesAreReadAndAnswered(): void
    {
        $updates = Mappers::updates();
        $query = $updates->update(Wire::hydrate(Fixtures::update(1, ['widget_query' => [
            'id' => 'q1',
            'from' => Fixtures::user(7),
            'chat' => Fixtures::chat(42),
            'message_id' => 5,
            'chat_instance' => 'ci',
            'type' => ['type' => 'sign_data', 'wallet' => ['address' => 'EQ', 'amount' => '1000', 'public_key' => 'ab', 'state_init' => 'c3'], 'sign_data' => '{}'],
            'data' => 'go',
            'widget_id' => 'w1',
        ]]), W\Update::class))->event;

        self::assertInstanceOf(WidgetQueryReceived::class, $query);
        self::assertEquals(new ChatMessage(new ChatId(42), new MessageId(5)), $query->query->origin);
        self::assertInstanceOf(SignedDataQuery::class, $query->query->kind);
        self::assertSame('1000', $query->query->kind->wallet->balance);

        $shared = $updates->update(Wire::hydrate(Fixtures::update(2, ['shared_widget_query' => [
            'id' => 'q2',
            'from' => Fixtures::user(8),
            'type' => ['type' => 'data', 'wallet_card' => ['address' => 'EQ2', 'amount' => '5', 'stickers' => []]],
            'data' => 'x',
            'widget_id' => 'w1',
        ]]), W\Update::class))->event;
        self::assertInstanceOf(SharedWidgetQueryReceived::class, $shared);
        self::assertNull($shared->query->origin);
        self::assertInstanceOf(DataQuery::class, $shared->query->kind);
        self::assertSame('EQ2', $shared->query->kind->walletCard?->address);

        $kind = static fn(array $type): object => $updates->update(Wire::hydrate(Fixtures::update(3, ['shared_widget_query' => [
            'id' => 'q3', 'from' => Fixtures::user(8), 'type' => $type, 'data' => 'x', 'widget_id' => 'w1',
        ]]), W\Update::class))->event;
        $sent = $kind(['type' => 'sent_transaction', 'wallet' => ['address' => 'EQ', 'amount' => '1'], 'msg_hash' => 'h']);
        self::assertInstanceOf(SharedWidgetQueryReceived::class, $sent);
        self::assertInstanceOf(SentTransactionQuery::class, $sent->query->kind);
        $future = $kind(['type' => 'hologram']);
        self::assertInstanceOf(SharedWidgetQueryReceived::class, $future);
        self::assertInstanceOf(UnsupportedWidgetQueryKind::class, $future->query->kind);

        $client = $this->client();
        $bot = Gateways::bot($client);
        $bot->answerWidgetQuery($query->query, 'ok');
        $bot->editWidgetData(new ChatMessage(new ChatId(42), new MessageId(5)), chatData: '');
        $bot->editWidgetData(new InlineMessageId('im'), publicData: '{"n":2}');
        $bot->editSharedWidgetData(new WidgetId('w1'), '{"n":3}', Duration::minutes(1));

        self::assertEquals([
            new M\AnswerWidgetQuery('q1', 'ok'),
            new M\EditMessageWidgetData(42, 5, chatData: ''),
            new M\EditMessageWidgetData(inlineMessageId: 'im', publicData: '{"n":2}'),
            new M\EditSharedWidgetData('w1', '{"n":3}', 60),
        ], $client->calls);
    }

    public function testEditingNothingAndBadCacheTimeAreRejected(): void
    {
        $bot = Gateways::bot($this->client());

        try {
            $bot->editWidgetData(new InlineMessageId('im'));
            self::fail('An edit without data was accepted.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $bot->editSharedWidgetData(new WidgetId('w1'), '', Duration::seconds(4));
    }

    public function testWidgetsAndRichMessagesAsInlineResults(): void
    {
        $inline = Mappers::graph()->outInline();

        self::assertEquals(new W\InputSharedWidgetMessageContent('w1', caption: 'c'), $inline->content(new SharedWidgetMessage(new WidgetId('w1'), caption: 'c')));
        self::assertEquals(new W\InputWidgetMessageContent('<b/>', width: 300), $inline->content(new WidgetMessage('<b/>', width: 300)));
        self::assertEquals(new W\InputRichMessageContent(new W\InputRichMessage(html: '<p>x</p>')), $inline->content(RichMessage::html('<p>x</p>')));

        $this->expectException(InvalidArgumentException::class);
        $inline->content(RichMessage::html('<img src="tg://photo?id=p">', [new RichMedia('p', new PhotoMessage(LocalFile::fromContents('p', 'p.png')))]));
    }

    private function client(): FakeRawClient
    {
        return new FakeRawClient(static fn(MethodInterface $method): mixed => match (true) {
            $method instanceof M\SendWidget => Wire::hydrate(Fixtures::message(1, [
                'widget' => ['id' => 'w1', 'html' => $method->html, 'height' => 120, 'public_data' => '{"n":1}'],
                'caption' => $method->caption,
            ]), W\Message::class),
            $method instanceof M\SendSharedWidget => Wire::hydrate(Fixtures::message(2, ['widget' => ['id' => 'w1', 'html' => '<b/>']]), W\Message::class),
            default => true,
        });
    }
}
