<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ServerErrorException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\RetryingRawClient;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DeliveryUnknownException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMe;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\SendMessage;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeSleeper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RetryingRawClientTest extends TestCase
{
    public function testRetriesFloodControlForAnyMethod(): void
    {
        $inner = (new FakeRawClient())->willReturn(ApiException::fromResponse('sendMessage', 429, 'Too Many Requests', retryAfter: 7), 'sent');
        $sleeper = new FakeSleeper();

        self::assertSame('sent', (new RetryingRawClient($inner, $sleeper))->call(new SendMessage(text: 'x', chatId: 1)));
        self::assertSame([7], $sleeper->slept);
    }

    public function testRetriesServerAndNetworkErrorsForReadOnlyMethods(): void
    {
        $inner = (new FakeRawClient())->willReturn(
            ApiException::fromResponse('getMe', 502, 'Bad Gateway'),
            new DeliveryUnknownException('timeout'),
            'me',
        );
        $sleeper = new FakeSleeper();

        self::assertSame('me', (new RetryingRawClient($inner, $sleeper))->call(new GetMe()));
        self::assertSame([1, 1], $sleeper->slept);
    }

    public function testDoesNotRepeatSendingAfterAmbiguousFailure(): void
    {
        $inner = (new FakeRawClient())->willReturn(new DeliveryUnknownException('timeout'));
        $sleeper = new FakeSleeper();

        try {
            (new RetryingRawClient($inner, $sleeper))->call(new SendMessage(text: 'x', chatId: 1));
            self::fail('Exception expected');
        } catch (TransportException) {
            self::assertCount(1, $inner->calls);
            self::assertSame([], $sleeper->slept);
        }
    }

    public function testDoesNotRepeatSendingAfterServerError(): void
    {
        $inner = (new FakeRawClient())->willReturn(ApiException::fromResponse('sendMessage', 500, 'Internal'));

        $this->expectException(ServerErrorException::class);

        (new RetryingRawClient($inner, new FakeSleeper()))->call(new SendMessage(text: 'x', chatId: 1));
    }

    public function testGivesUpAfterMaxAttempts(): void
    {
        $inner = (new FakeRawClient())->willReturn(
            ApiException::fromResponse('getMe', 429, 'Flood', retryAfter: 1),
            ApiException::fromResponse('getMe', 429, 'Flood', retryAfter: 1),
        );

        try {
            (new RetryingRawClient($inner, new FakeSleeper(), maxAttempts: 2))->call(new GetMe());
            self::fail('Exception expected');
        } catch (TooManyRequestsException) {
            self::assertCount(2, $inner->calls);
        }
    }

    public function testOtherErrorsAreNotRetried(): void
    {
        $inner = (new FakeRawClient())->willReturn(ApiException::fromResponse('getMe', 401, 'Unauthorized'));

        $this->expectException(ApiException::class);

        (new RetryingRawClient($inner, new FakeSleeper()))->call(new GetMe());
    }

    public function testValidatesAttempts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RetryingRawClient(new FakeRawClient(), new FakeSleeper(), 0); // @phpstan-ignore argument.type (runtime validation is tested)
    }
}
