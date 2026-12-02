<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\UnauthorizedException;
use EugeneErg\TelegramBotApiClient\Domain\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Domain\Type\ResponseParameters;
use EugeneErg\TelegramBotApiClient\Domain\Type\Update;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeApiClient;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class LongPollingTest extends TestCase
{
    public function testPollConfirmsWholeBatch(): void
    {
        $client = $this->client([[new Update(10), new Update(11)], []]);
        $polling = new LongPolling($client, timeout: 25, limit: 50, allowedUpdates: ['message']);

        self::assertCount(2, $polling->poll());
        self::assertSame(12, $polling->getOffset());
        self::assertSame([], $polling->poll());

        self::assertEquals([
            new GetUpdates(offset: null, limit: 50, timeout: 25, allowedUpdates: ['message']),
            new GetUpdates(offset: 12, limit: 50, timeout: 25, allowedUpdates: ['message']),
        ], $client->calls);
    }

    public function testListenConfirmsAfterHandling(): void
    {
        $client = $this->client([[new Update(1), new Update(2)], [new Update(3)]]);
        $polling = new LongPolling($client, offset: 1);
        $seen = [];

        foreach ($polling->listen() as $id => $update) {
            $seen[] = [$id, $polling->getOffset()];

            if ($update->updateId === 3) {
                break;
            }
        }

        self::assertSame([[1, 1], [2, 2], [3, 3]], $seen);
        self::assertEquals([
            new GetUpdates(offset: 1, timeout: 30, limit: 100),
            new GetUpdates(offset: 3, timeout: 30, limit: 100),
        ], $client->calls);
    }

    public function testListenWaitsOutRateLimitsAndServerErrors(): void
    {
        $slept = [];
        $client = $this->client([
            ApiException::fromResponse('getUpdates', 429, 'Too Many Requests', new ResponseParameters(retryAfter: 7)),
            ApiException::fromResponse('getUpdates', 502, 'Bad Gateway'),
            [new Update(5)],
        ]);
        $polling = new LongPolling($client, sleep: static function (int $seconds) use (&$slept): void {
            $slept[] = $seconds;
        });

        foreach ($polling->listen() as $update) {
            self::assertSame(5, $update->updateId);

            break;
        }

        self::assertSame([7, 1], $slept);
    }

    public function testListenRethrowsOtherErrors(): void
    {
        $polling = new LongPolling($this->client([ApiException::fromResponse('getUpdates', 401, 'Unauthorized')]));

        $this->expectException(UnauthorizedException::class);

        foreach ($polling->listen() as $update) {
            self::fail('No updates expected');
        }
    }

    public function testValidatesArguments(): void
    {
        $client = $this->client([]);

        $this->expectException(InvalidArgumentException::class);

        new LongPolling($client, limit: 101); // @phpstan-ignore argument.type (runtime validation is tested)
    }

    public function testRejectsNegativeTimeout(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LongPolling($this->client([]), timeout: -1); // @phpstan-ignore argument.type (runtime validation is tested)
    }

    /**
     * @param list<list<Update>|ApiException> $responses
     */
    private function client(array $responses): FakeApiClient
    {
        return new FakeApiClient(static function (MethodInterface $method) use (&$responses): array {
            if (!$method instanceof GetUpdates) {
                throw new LogicException('Unexpected method');
            }

            $response = array_shift($responses) ?? throw new LogicException('No more responses');

            if ($response instanceof ApiException) {
                throw $response;
            }

            return $response;
        });
    }
}
