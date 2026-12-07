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
