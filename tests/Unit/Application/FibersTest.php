<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\SuspendingClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\SuspendingSleeper;
use Fiber;
use PHPUnit\Framework\TestCase;

/**
 * With an asynchronous PSR-18 client (AMPHP, ReactPHP, any fiber-based one) the library does not block:
 * a request suspends only the fiber that made it, and requests from other fibers go on meanwhile.
 * The only waiting the library does itself goes through Sleeper, which such an application replaces.
 */
final class FibersTest extends TestCase
{
    public function testRequestsFromDifferentFibersRunConcurrently(): void
    {
        $fake = new FakeTelegram();
        $client = new SuspendingClient($fake);
        $bot = Telegram::create(FakeTelegram::TOKEN, httpClient: $client)->bot();

        $first = new Fiber(static fn(): mixed => $bot->send(TextMessage::plain('one'), 1));
        $second = new Fiber(static fn(): mixed => $bot->send(TextMessage::plain('two'), 2));
        $first->start();
        $second->start();

        // both requests are on the way before either has an answer
        self::assertSame(['sendMessage', 'sendMessage'], $client->inFlight);
        self::assertTrue($first->isSuspended());
        self::assertTrue($second->isSuspended());

        $second->resume();
        $first->resume();

        self::assertTrue($first->isTerminated());
        self::assertTrue($second->isTerminated());
        $sent = $first->getReturn();
        self::assertInstanceOf(Message::class, $sent);
        self::assertSame(1, $sent->chat->id->value);
        // answered in the order the fibers were resumed, not the order they were started
        self::assertSame(['two', 'one'], array_map(static fn($call): mixed => $call->parameter('text'), $fake->calls('sendMessage')));
    }

    public function testPollingWaitsOutFloodControlWithoutBlocking(): void
    {
        $fake = (new FakeTelegram())
            ->willFail('getUpdates', 429, 'Too Many Requests: retry after 3', retryAfter: 3)
            ->willReturn('getUpdates', [['update_id' => 5, 'message' => ['message_id' => 1, 'date' => 1, 'chat' => ['id' => 1, 'type' => 'private'], 'text' => 'hi']]]);
        $sleeper = new SuspendingSleeper();
        $updates = Telegram::create(FakeTelegram::TOKEN, httpClient: $fake, sleeper: $sleeper)->longPolling()->listen();

        $polling = new Fiber(static fn(): mixed => $updates->current());
        $polling->start();

        // the wait suspended the polling fiber instead of the whole process
        self::assertTrue($polling->isSuspended());
        self::assertSame([3], $sleeper->waits);

        $polling->resume();

        self::assertTrue($polling->isTerminated());
        $update = $polling->getReturn();
        self::assertInstanceOf(Update::class, $update);
        self::assertSame(5, $update->id->value);
    }
}
