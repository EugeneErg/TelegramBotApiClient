<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Testing;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Channel;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Update\CallbackQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * What FakeTelegram answers on the wire, request by request.
 */
final class FakeTelegramWireTest extends TestCase
{
    public function testFailureAnswersWithItsErrorCodeAsTheStatus(): void
    {
        $fake = (new FakeTelegram())->willFail('getMe', 403, 'Forbidden', retryAfter: 5);

        $response = $fake->sendRequest(self::request('/botT/getMe'));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame(
            ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden', 'parameters' => ['retry_after' => 5]],
            json_decode((string) $response->getBody(), true),
        );
        self::assertSame(200, $fake->sendRequest(self::request('/botT/getMe'))->getStatusCode());
    }

    public function testUnknownMethodsAreRefusedUpFront(): void
    {
        $this->expectException(LogicException::class);

        (new FakeTelegram())->willFail('sendTelepathy', 400, 'Bad Request');
    }

    public function testOnlyBotApiPathsAreAnswered(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Not a Bot API request: /botT/getMe/extra');

        (new FakeTelegram())->sendRequest(self::request('/botT/getMe/extra'));
    }

    public function testFilesAreServedByTheirIdAndOthersAreNotFound(): void
    {
        $fake = (new FakeTelegram())->withFile('doc id', 'contents');

        $found = $fake->sendRequest(self::request('/file/botT/files/doc%20id'));
        $missing = $fake->sendRequest(self::request('/file/botT/files/other'));

        self::assertSame([200, 'contents'], [$found->getStatusCode(), (string) $found->getBody()]);
        self::assertSame([404, 'Not Found'], [$missing->getStatusCode(), (string) $missing->getBody()]);
    }

    public function testTextIsAnsweredUnescaped(): void
    {
        $fake = (new FakeTelegram())->willReturn('getMe', ['first_name' => 'Zoë']);

        self::assertStringContainsString('Zoë', (string) $fake->sendRequest(self::request('/botT/getMe'))->getBody());
    }

    public function testTextMessagesComeFromTheUserInTheirChatOrAGroup(): void
    {
        $fake = new FakeTelegram();
        $private = $fake->textMessage('hi', 5)->event;
        $group = $fake->textMessage('hi', 5, -100)->event;

        self::assertInstanceOf(MessageReceived::class, $private);
        self::assertInstanceOf(MessageReceived::class, $group);
        self::assertInstanceOf(PrivateChat::class, $private->message->chat);
        self::assertSame(5, $private->message->chat->id->value);
        self::assertInstanceOf(Supergroup::class, $group->message->chat);
        self::assertSame(-100, $group->message->chat->id->value);
        self::assertInstanceOf(UserSender::class, $group->message->sender);
        self::assertSame([5, false, 'Test'], [$group->message->sender->user->id->value, $group->message->sender->user->isBot, $group->message->sender->user->firstName]);
    }

    public function testOnlyALeadingCommandIsMarked(): void
    {
        $fake = new FakeTelegram();
        $command = self::text($fake->textMessage('/start@my_bot now')->event);
        $plain = self::text($fake->textMessage('say /start')->event);

        self::assertCount(1, $command->text->entities);
        self::assertInstanceOf(BotCommand::class, $command->text->entities[0]);
        self::assertSame([0, 13], [$command->text->entities[0]->offset, $command->text->entities[0]->length]);
        self::assertSame([], $plain->text->entities);
    }

    public function testCallbackQueriesComeOnAMessageOfTheBot(): void
    {
        $event = (new FakeTelegram())->callbackQuery('data', 5, -100)->event;

        self::assertInstanceOf(CallbackQueryReceived::class, $event);
        self::assertStringStartsWith('query-', $event->query->id->value);
        self::assertSame('instance--100', $event->query->chatInstance);
        self::assertEquals(new CallbackData('data'), $event->query->payload);
        self::assertSame(5, $event->query->from->id->value);
        $message = $event->query->origin;
        self::assertInstanceOf(Message::class, $message);
        self::assertSame(-100, $message->chat->id->value);
        self::assertInstanceOf(UserSender::class, $message->sender);
        self::assertSame([1, true, 'Bot'], [$message->sender->user->id->value, $message->sender->user->isBot, $message->sender->user->firstName]);
    }

    public function testSentMessagesGoToAChannelByUsername(): void
    {
        $fake = new FakeTelegram();
        $message = $fake->telegram()->bot()->send(new TextMessage('hi'), new ChatUsername('@news'));

        self::assertInstanceOf(Channel::class, $message->chat);
        self::assertSame('news', $message->chat->username?->value);
        self::assertLessThan(0, $message->chat->id->value);
        self::assertTrue($message->sender instanceof UserSender && $message->sender->user->isBot);
    }

    public function testAlbumsAndCopiesAnswerOneMessagePerItem(): void
    {
        $fake = new FakeTelegram();
        $bot = $fake->telegram()->bot();

        self::assertCount(3, $bot->copyMany(-100, [1, 2, 3], 42));
        self::assertCount(2, $bot->forwardMany(-100, [1, 2], 42));
    }

    public function testEveryIdIsNew(): void
    {
        $fake = new FakeTelegram();
        $first = $fake->textMessage('a');
        $second = $fake->textMessage('b');

        self::assertNotSame($first->id->value, $second->id->value);
        self::assertTrue($first->event instanceof MessageReceived && $second->event instanceof MessageReceived);
        self::assertNotSame($first->event->message->id->value, $second->event->message->id->value);
    }

    public function testGivenResultsAreCompletedByTheirType(): void
    {
        $fake = (new FakeTelegram())
            ->willReturn('getUpdates', [['message' => ['text' => 'hi', 'date' => 1]]])
            ->willReturn('editMessageText', ['text' => 'edited'], true);

        $updates = self::answer($fake, 'getUpdates');
        $edited = self::answer($fake, 'editMessageText');

        self::assertIsArray($updates);
        self::assertIsArray($updates[0]);
        self::assertIsInt($updates[0]['update_id']);
        self::assertIsArray($updates[0]['message']);
        self::assertSame('hi', $updates[0]['message']['text']);
        self::assertArrayHasKey('chat', $updates[0]['message']);
        self::assertIsArray($edited);
        self::assertSame('edited', $edited['text']);
        self::assertArrayHasKey('message_id', $edited);
        self::assertTrue(self::answer($fake, 'editMessageText'));
    }

    public function testEditsOfInlineMessagesAnswerTrueAndOfChatMessagesTheMessage(): void
    {
        $fake = new FakeTelegram();

        self::assertTrue(self::answer($fake, 'editMessageText', ['inline_message_id' => 'im', 'text' => 'x']));
        $edited = self::answer($fake, 'editMessageText', ['chat_id' => -100, 'message_id' => 77, 'text' => 'x']);
        self::assertIsArray($edited);
        self::assertSame(77, $edited['message_id']);
        self::assertSame('x', $edited['text']);
        self::assertSame(['id' => 1, 'is_bot' => true, 'first_name' => 'Bot'], $edited['from']);
        self::assertSame(['id' => -100, 'type' => 'supergroup', 'title' => 'Chat'], $edited['chat']);
    }

    public function testSentToAUsernameLandsInThatChannel(): void
    {
        $sent = self::answer(new FakeTelegram(), 'sendMessage', ['chat_id' => '@news', 'text' => 'x']);

        self::assertIsArray($sent);
        self::assertIsArray($sent['chat']);
        self::assertSame(['channel', 'news'], [$sent['chat']['type'], $sent['chat']['username']]);
    }

    public function testFilesAreDescribedByTheirId(): void
    {
        $file = self::answer(new FakeTelegram(), 'getFile', ['file_id' => 'abc']);

        self::assertIsArray($file);
        self::assertSame(['abc', 'files/abc'], [$file['file_id'], $file['file_path']]);
    }

    public function testAlbumsAnswerOneMessagePerItem(): void
    {
        $album = self::answer(new FakeTelegram(), 'sendMediaGroup', ['chat_id' => 1, 'media' => [[], [], []]]);

        self::assertIsArray($album);
        self::assertCount(3, $album);
    }

    public function testMultipartValuesKeepTheirTypes(): void
    {
        $fake = new FakeTelegram();
        $boundary = 'XyZ';
        $body = "--$boundary\r\nContent-Disposition: form-data; name=\"chat_id\"\r\n\r\n42\r\n"
            . "--$boundary\r\nContent-Disposition: form-data; name=\"caption\"\r\n\r\n123\r\n"
            . "--$boundary\r\nContent-Disposition: form-data; name=\"photo\"; filename=\"a.jpg\"\r\nContent-Type: image/jpeg\r\n\r\njpeg\r\n"
            . "--$boundary--\r\n";
        $factory = new Psr17Factory();

        $fake->sendRequest($factory->createRequest('POST', 'https://api.telegram.org/botT/sendPhoto')
            ->withHeader('Content-Type', 'multipart/form-data; boundary=' . $boundary)
            ->withBody($factory->createStream($body)));
        $call = $fake->lastCall('sendPhoto');

        self::assertSame(42, $call->parameter('chat_id'));
        self::assertSame('123', $call->parameter('caption'));
        self::assertSame(['a.jpg', 'image/jpeg', 'jpeg'], [$call->uploads['photo']->filename, $call->uploads['photo']->mimeType, $call->uploads['photo']->contents]);
    }

    public function testQueuedResultsComeOneByOneThenTheDefault(): void
    {
        $fake = (new FakeTelegram())->willReturn('getMe', ['first_name' => 'One'], ['first_name' => 'Two']);

        $first = self::answer($fake, 'getMe');
        $second = self::answer($fake, 'getMe');
        $third = self::answer($fake, 'getMe');

        self::assertIsArray($first);
        self::assertIsArray($second);
        self::assertIsArray($third);
        self::assertSame(['One', 'Two'], [$first['first_name'], $second['first_name']]);
        self::assertNotSame('Two', $third['first_name']);
    }

    public function testBotTokensAreAnsweredForBothTokenMethods(): void
    {
        $fake = new FakeTelegram();

        foreach (['getManagedBotToken', 'replaceManagedBotToken'] as $method) {
            $token = self::answer($fake, $method, ['user_id' => 5]);
            self::assertIsString($token);
            self::assertMatchesRegularExpression('/^\d+:[\w-]+$/', $token);
        }
    }

    public function testMultipartValuesMaySpanLines(): void
    {
        $fake = new FakeTelegram();
        $factory = new Psr17Factory();
        $body = "--B\r\nContent-Disposition: form-data; name=\"caption\"\r\n\r\nline one\r\nline two\r\n--B--\r\n";

        $fake->sendRequest($factory->createRequest('POST', 'https://api.telegram.org/botT/sendPhoto')
            ->withHeader('Content-Type', 'multipart/form-data; boundary=B')
            ->withBody($factory->createStream($body)));

        self::assertSame("line one\r\nline two", $fake->lastCall('sendPhoto')->parameter('caption'));
    }

    public function testGivenResultsOfAnotherShapeAreKeptAsGiven(): void
    {
        $fake = (new FakeTelegram())
            ->willReturn('getMe', ['not', 'an object'])
            ->willReturn('getUpdates', ['not' => 'a list']);

        self::assertSame(['not', 'an object'], self::answer($fake, 'getMe'));
        self::assertSame(['not' => 'a list'], self::answer($fake, 'getUpdates'));
    }

    public function testMessagesNotSentToAChatComeFromAChannel(): void
    {
        $messages = (new FakeTelegram())->telegram()->bot()->user(7)->personalChatMessages();

        self::assertCount(1, $messages);
        self::assertInstanceOf(Channel::class, $messages[0]->chat);
        self::assertLessThan(0, $messages[0]->chat->id->value);
    }

    public function testTheGivenResponseFactoryIsUsed(): void
    {
        $factory = new class implements ResponseFactoryInterface {
            public int $created = 0;

            public function createResponse(int $code = 200, string $reasonPhrase = ''): ResponseInterface
            {
                ++$this->created;

                return (new Psr17Factory())->createResponse($code, $reasonPhrase);
            }
        };

        (new FakeTelegram($factory))->sendRequest(self::request('/botT/getMe'));

        self::assertSame(1, $factory->created);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private static function answer(FakeTelegram $fake, string $method, array $parameters = []): mixed
    {
        $factory = new Psr17Factory();
        $response = $fake->sendRequest($factory->createRequest('POST', 'https://api.telegram.org/botT/' . $method)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($factory->createStream(json_encode($parameters, JSON_THROW_ON_ERROR))));
        $answer = json_decode((string) $response->getBody(), true);

        return is_array($answer) ? $answer['result'] ?? null : null;
    }

    private static function text(mixed $event): Text
    {
        self::assertInstanceOf(MessageReceived::class, $event);
        self::assertInstanceOf(Text::class, $event->message->content);

        return $event->message->content;
    }

    private static function request(string $path): RequestInterface
    {
        return (new Psr17Factory())->createRequest('POST', 'https://api.telegram.org' . $path);
    }
}
