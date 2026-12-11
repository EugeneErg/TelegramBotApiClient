<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatAction;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\DocumentFile;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileInfo;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;
use EugeneErg\TelegramBotApiClient\Domain\File\MediaFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Exception\FileNotAvailableException;
use EugeneErg\TelegramBotApiClient\Exception\FileWriteException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeHttpClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class BotTest extends TestCase
{
    public function testSendReturnsDomainMessage(): void
    {
        $client = (new FakeRawClient())->willReturn($this->wireMessage(5, ['text' => 'Hi']));

        $message = Gateways::bot($client)->send(TextMessage::plain('Hi'), new ChatId(42));

        self::assertInstanceOf(Text::class, $message->content);
        self::assertEquals(new M\SendMessage(text: 'Hi', chatId: 42), $client->lastCall());
    }

    public function testAcceptsUnambiguousPrimitives(): void
    {
        $client = new FakeRawClient(fn(M\MethodInterface $method): W\Message|bool => $method instanceof M\SendMessage ? $this->wireMessage(1, ['text' => 'Hi']) : true);
        $bot = Gateways::bot($client);

        $bot->send(new TextMessage('<b>not markup</b>'), 42);
        $bot->deleteMany(42, 1, new MessageId(2));

        self::assertEquals(new M\SendMessage(text: '<b>not markup</b>', chatId: 42), $client->calls[0]);
        self::assertEquals(new M\DeleteMessages(42, [1, 2]), $client->calls[1]);
    }

    public function testReplyKeepsTopicAndBusinessConnection(): void
    {
        $client = (new FakeRawClient())->willReturn($this->wireMessage(6, ['text' => 'ok']));
        $incoming = $this->domainMessage(['message_thread_id' => 9, 'is_topic_message' => true, 'business_connection_id' => 'bc', 'text' => 'q']);

        Gateways::bot($client)->reply($incoming, TextMessage::plain('ok'));

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $call);
        self::assertSame(42, $call->chatId);
        self::assertSame(9, $call->messageThreadId);
        self::assertSame('bc', $call->businessConnectionId);
        self::assertSame(1, $call->replyParameters?->messageId);
    }

    public function testAlbum(): void
    {
        $client = (new FakeRawClient())->willReturn([
            $this->wireMessage(1, ['photo' => [Fixtures::photoSize('a', 10)]]),
            $this->wireMessage(2, ['photo' => [Fixtures::photoSize('b', 10)]]),
        ]);

        $messages = Gateways::bot($client)->sendAlbum(new Album(new PhotoMessage(new FileId('a')), new PhotoMessage(new FileId('b'))), new ChatId(1));

        self::assertCount(2, $messages);
        self::assertInstanceOf(M\SendMediaGroup::class, $client->lastCall());
    }

    public function testEditingChatAndInlineMessages(): void
    {
        $client = (new FakeRawClient())->willReturn($this->wireMessage(1, ['text' => 'new']), true);
        $bot = Gateways::bot($client);
        $keyboard = InlineKeyboard::singleButton(new CallbackButton('Again', new CallbackData('again')));

        $edited = $bot->editText($this->domainMessage(['text' => 'old', 'business_connection_id' => 'bc']), MessageText::plain('new'), $keyboard);
        $inline = $bot->editText(new InlineMessageId('im'), MessageText::plain('new'));

        self::assertInstanceOf(Message::class, $edited);
        self::assertNull($inline);
        self::assertInstanceOf(M\EditMessageText::class, $client->calls[0]);
        self::assertSame('bc', $client->calls[0]->businessConnectionId);
        self::assertSame(42, $client->calls[0]->chatId);
        self::assertNotNull($client->calls[0]->replyMarkup);
        self::assertInstanceOf(M\EditMessageText::class, $client->calls[1]);
        self::assertSame('im', $client->calls[1]->inlineMessageId);
    }

    public function testEditCaptionAndKeyboard(): void
    {
        $client = (new FakeRawClient())->willReturn($this->wireMessage(1, ['text' => 'x']), $this->wireMessage(1, ['text' => 'x']));
        $target = new ChatMessage(new ChatId(1), new MessageId(1));

        Gateways::bot($client)->editCaption($target, null);
        Gateways::bot($client)->editKeyboard($target, null);

        self::assertEquals(new M\EditMessageCaption(chatId: 1, messageId: 1), $client->calls[0]);
        self::assertEquals(new M\EditMessageReplyMarkup(chatId: 1, messageId: 1), $client->calls[1]);
    }

    public function testStopPoll(): void
    {
        $client = (new FakeRawClient())->willReturn(Wire::hydrate([
            'id' => 'p', 'question' => 'Q', 'options' => [['persistent_id' => 'a', 'text' => 'A', 'voter_count' => 3]],
            'total_voter_count' => 3, 'is_closed' => true, 'is_anonymous' => true, 'type' => 'regular',
            'allows_multiple_answers' => false, 'allows_revoting' => true, 'members_only' => false,
        ], W\Poll::class));

        $poll = Gateways::bot($client)->stopPoll(new ChatMessage(new ChatId(1), new MessageId(2)));

        self::assertTrue($poll->closed);
        self::assertSame(3, $poll->options[0]->voterCount);
        self::assertEquals(new M\StopPoll(1, 2), $client->lastCall());
    }

    public function testDeletesInBatches(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $ids = array_map(static fn(int $id): MessageId => new MessageId($id), range(1, 150));

        Gateways::bot($client)->deleteMany(new ChatId(1), ...$ids);
        Gateways::bot($client)->delete(new ChatMessage(new ChatId(1), new MessageId(7)));

        self::assertCount(3, $client->calls);
        self::assertInstanceOf(M\DeleteMessages::class, $client->calls[0]);
        self::assertCount(100, $client->calls[0]->messageIds);
        self::assertInstanceOf(M\DeleteMessages::class, $client->calls[1]);
        self::assertCount(50, $client->calls[1]->messageIds);
        self::assertEquals(new M\DeleteMessage(1, 7), $client->calls[2]);
    }

    public function testSmallOperations(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);

        $bot->pin(new ChatMessage(new ChatId(1), new MessageId(2)), silent: true);
        $bot->unpin(new ChatId(1));
        $bot->showAction(new ChatId(1), ChatAction::UploadPhoto);
        $bot->answerCallbackQuery(new CallbackQueryId('cb'), 'Done', alert: true, url: new Url('https://t.me/bot?start=x'), cacheTime: Duration::seconds(5));
        $bot->deleteWebhook(true);

        self::assertEquals([
            new M\PinChatMessage(1, 2, disableNotification: true),
            new M\UnpinChatMessage(1),
            new M\SendChatAction(1, 'upload_photo'),
            new M\AnswerCallbackQuery('cb', 'Done', true, 'https://t.me/bot?start=x', 5),
            new M\DeleteWebhook(true),
        ], $client->calls);
    }

    public function testForwardAndCopy(): void
    {
        $client = (new FakeRawClient())->willReturn($this->wireMessage(3, ['text' => 'x']), new W\MessageId(8));
        $bot = Gateways::bot($client);

        $bot->forward($this->domainMessage(['text' => 'x']), new ChatId(2));
        $copy = $bot->copy(new ChatMessage(new ChatId(1), new MessageId(1)), new ChatId(2));

        self::assertSame(8, $copy->value);
        self::assertEquals(new M\ForwardMessage(chatId: 2, fromChatId: 42, messageId: 1), $client->calls[0]);
    }

    public function testWebhookSettings(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);

        Gateways::bot($client)->setWebhook(new WebhookSettings(
            new Url('https://example.com/hook'),
            new WebhookSecret('s3cret'),
            maxConnections: 10,
            allowedUpdates: [UpdateType::Message, UpdateType::CallbackQuery],
        ));

        self::assertEquals(
            new M\SetWebhook('https://example.com/hook', maxConnections: 10, allowedUpdates: ['message', 'callback_query'], secretToken: 's3cret'),
            $client->lastCall(),
        );
    }

    public function testMe(): void
    {
        $client = (new FakeRawClient())->willReturn(Wire::hydrate(Fixtures::botInfo(), W\BotFullInfo::class));

        self::assertSame('test_bot', Gateways::bot($client)->me()->username?->value);
    }

    public function testDownloadPreparesFileFirst(): void
    {
        $client = (new FakeRawClient())->willReturn(new W\File('f', 'u', 3, 'docs/a.txt'));
        $http = (new FakeHttpClient())->willReturn(new Response(200, [], 'abc'));

        self::assertSame('abc', Gateways::bot($client, $http)->download(new FileId('f')));
        self::assertEquals(new M\GetFile('f'), $client->lastCall());
    }

    public function testDownloadsAnyFileOfAMessage(): void
    {
        $client = (new FakeRawClient())->willReturn(new W\File('doc', 'u', 3, 'docs/a.txt'));
        $http = (new FakeHttpClient())->willReturn(new Response(200, [], 'abc'));
        $document = new DocumentFile(new MediaFile(new FileInfo(new FileId('doc'), new FileUniqueId('u'), 3), 'a.txt'));

        self::assertSame('abc', Gateways::bot($client, $http)->download($document));
        self::assertEquals(new M\GetFile('doc'), $client->lastCall());
    }

    public function testDownloadUnavailableFile(): void
    {
        $client = (new FakeRawClient())->willReturn(new W\File('f', 'u'));

        $this->expectException(FileNotAvailableException::class);

        Gateways::bot($client)->download(new FileId('f'));
    }

    public function testDownloadToPath(): void
    {
        $client = (new FakeRawClient())->willReturn(new W\File('f', 'u', 3, 'a.txt'));
        $http = (new FakeHttpClient())->willReturn(new Response(200, [], 'abc'));
        $path = sys_get_temp_dir() . '/tg-' . bin2hex(random_bytes(4));

        try {
            Gateways::bot($client, $http)->downloadTo(new FileId('f'), $path);
            self::assertSame('abc', file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testDownloadToAnUnwritablePathFails(): void
    {
        $client = (new FakeRawClient())->willReturn(new W\File('f', 'u', 3, 'a.txt'));
        $http = (new FakeHttpClient())->willReturn(new Response(200, [], 'abc'));

        $this->expectException(FileWriteException::class);
        $this->expectExceptionMessage('Unable to write file "/no/such/dir/a.txt".');

        Gateways::bot($client, $http)->downloadTo(new FileId('f'), '/no/such/dir/a.txt');
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function wireMessage(int $id, array $extra): W\Message
    {
        return Wire::hydrate(Fixtures::message($id, $extra), W\Message::class);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function domainMessage(array $extra): Message
    {
        return Mappers::messages()->message($this->wireMessage(1, $extra));
    }
}
