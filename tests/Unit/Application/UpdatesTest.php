<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use ArrayObject;
use EugeneErg\TelegramBotApiClient\Application\Exception\InvalidWebhookRequestException;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\UnauthorizedException;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\CallbackQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageEvent;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\UnsupportedUpdate;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateId;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\EventDispatcher;
use EugeneErg\TelegramBotApiClient\Infrastructure\Event\ListenerProvider;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\DeliveryUnknownException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Gateway\JsonUpdateDeserializer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Gateway\UpdateAdapter;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Update as WireUpdate;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeSleeper;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;
use RuntimeException;
use Throwable;

final class UpdatesTest extends TestCase
{
    public function testPollConfirmsBatch(): void
    {
        $client = (new FakeRawClient())->willReturn([$this->update(10), $this->update(11)], []);
        $polling = $this->polling($client, new FakeSleeper(), [UpdateType::Message]);

        self::assertCount(2, $polling->poll());
        self::assertSame(12, $polling->offset()?->value);
        self::assertSame([], $polling->poll());
        self::assertEquals([
            new GetUpdates(null, 100, 25, ['message']),
            new GetUpdates(12, 100, 25, ['message']),
        ], $client->calls);
    }

    public function testUnmappableUpdateDoesNotBlockTheOnesAfterIt(): void
    {
        $broken = Wire::hydrate(Fixtures::update(10, ['message' => Fixtures::message(1, ['chat' => ['id' => 1, 'type' => 'galaxy']])]), WireUpdate::class);
        $client = (new FakeRawClient())->willReturn([$broken, $this->update(11)]);
        $polling = $this->polling($client, new FakeSleeper());

        [$first, $second] = $polling->poll();

        self::assertInstanceOf(UnsupportedUpdate::class, $first->event);
        self::assertSame(UpdateType::Message, $first->event->updateType());
        self::assertNotNull($first->event->reason);
        self::assertSame(11, $second->id->value);
        self::assertSame(12, $polling->offset()?->value);
    }

    public function testListenConfirmsAfterHandlingAndWaitsOutFailures(): void
    {
        $client = (new FakeRawClient())->willReturn(
            ApiException::fromResponse('getUpdates', 429, 'Flood', retryAfter: 4),
            new DeliveryUnknownException('timeout'),
            [$this->update(1), $this->update(2)],
            [$this->update(3)],
        );
        $sleeper = new FakeSleeper();
        $polling = $this->polling($client, $sleeper);
        $seen = [];

        foreach ($polling->listen() as $id => $update) {
            $seen[] = [$id, $polling->offset()?->value];

            if ($update->id->value === 3) {
                break;
            }
        }

        self::assertSame([[1, null], [2, 2], [3, 3]], $seen);
        self::assertSame([4, 1], $sleeper->slept);
    }

    public function testListenStopsOnPermanentErrors(): void
    {
        $polling = $this->polling((new FakeRawClient())->willReturn(ApiException::fromResponse('getUpdates', 401, 'Unauthorized')), new FakeSleeper());

        $this->expectException(UnauthorizedException::class);

        foreach ($polling->listen() as $update) {
            self::fail('No updates expected');
        }
    }

    public function testValidatesLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LongPolling(new UpdateAdapter(new FakeRawClient(), Mappers::updates()), new FakeSleeper(), limit: 0); // @phpstan-ignore argument.type (runtime validation is tested)
    }

    public function testStartsFromGivenOffset(): void
    {
        $client = (new FakeRawClient())->willReturn([]);

        (new LongPolling(new UpdateAdapter($client, Mappers::updates()), new FakeSleeper(), Duration::seconds(5), 10, [], new UpdateId(77)))->poll();

        self::assertEquals(new GetUpdates(77, 10, 5), $client->lastCall());
    }

    public function testWebhookSecret(): void
    {
        $parser = $this->webhookParser(new WebhookSecret('s3cret'));
        $body = json_encode(Fixtures::update(5), JSON_THROW_ON_ERROR);

        self::assertSame(5, $parser->parse($body, 's3cret')->id->value);

        $this->expectException(InvalidWebhookRequestException::class);
        $parser->parse($body, 'wrong');
    }

    public function testWebhookRejectsInvalidBody(): void
    {
        $this->expectException(HydrationException::class);

        $this->webhookParser()->parse('not json');
    }

    public function testDispatchesEventsToListenersByClassAndInterface(): void
    {
        $handled = [];
        $provider = (new ListenerProvider())
            ->listen(MessageReceived::class, static function (MessageReceived $event) use (&$handled): void {
                $handled[] = 'received:' . $event->message->id->value;
            })
            ->listen(MessageEvent::class, static function (MessageEvent $event) use (&$handled): void {
                $handled[] = 'any:' . $event->message()->id->value;
            })
            ->listen(CallbackQueryReceived::class, static function () use (&$handled): void {
                $handled[] = 'callback';
            });
        $updates = array_map(static fn(WireUpdate $update) => Mappers::updates()->update($update), [$this->update(1), $this->update(2)]);

        (new UpdateDispatcher(new EventDispatcher($provider)))->dispatchAll($updates);

        self::assertSame(['received:1', 'any:1', 'received:2', 'any:2'], $handled);
    }

    public function testFailingUpdateIsReportedConfirmedAndSkipped(): void
    {
        $client = (new FakeRawClient())->willReturn(
            [$this->update(1), $this->update(2)],
            [$this->update(3)],
            ApiException::fromResponse('getUpdates', 401, 'Unauthorized'),
        );
        $polling = $this->polling($client, new FakeSleeper());
        $handled = [];
        /** @var ArrayObject<int, array{int, string}> $failed */
        $failed = new ArrayObject();
        $provider = (new ListenerProvider())->listen(MessageReceived::class, static function (MessageReceived $event) use (&$handled): void {
            if ($event->message->id->value === 2) {
                throw new RuntimeException('broken');
            }

            $handled[] = $event->message->id->value;
        });

        try {
            (new UpdateDispatcher(new EventDispatcher($provider)))->dispatchAll(
                $polling->listen(),
                static function (Throwable $error, Update $update) use ($failed): void {
                    $failed[] = [$update->id->value, $error->getMessage()];
                },
            );
            self::fail('The polling loop ends only on the permanent error.');
        } catch (UnauthorizedException) {
        }

        self::assertSame([1, 3], $handled);
        self::assertSame([[2, 'broken']], $failed->getArrayCopy());
        self::assertSame(4, $polling->offset()?->value);
    }

    public function testWithoutErrorHandlerFailingUpdateStopsTheLoopUnconfirmed(): void
    {
        $polling = $this->polling((new FakeRawClient())->willReturn([$this->update(1), $this->update(2)]), new FakeSleeper());
        $provider = (new ListenerProvider())->listen(MessageReceived::class, static function (MessageReceived $event): void {
            if ($event->message->id->value === 2) {
                throw new RuntimeException('broken');
            }
        });

        try {
            (new UpdateDispatcher(new EventDispatcher($provider)))->dispatchAll($polling->listen());
            self::fail('Exception expected');
        } catch (RuntimeException) {
        }

        self::assertSame(2, $polling->offset()?->value);
    }

    public function testListenersAfterTheStopAreNotEvenFetched(): void
    {
        $event = new StoppableCounter();
        $provider = new class implements ListenerProviderInterface {
            public int $fetched = 0;

            /**
             * @return iterable<callable(StoppableCounter): void>
             */
            public function getListenersForEvent(object $event): iterable
            {
                for ($i = 0; $i < 3; ++$i) {
                    ++$this->fetched;

                    yield static function (StoppableCounter $e): void {
                        ++$e->calls;
                    };
                }
            }
        };

        (new EventDispatcher($provider))->dispatch($event);

        self::assertSame(1, $event->calls);
        self::assertSame(2, $provider->fetched);
    }

    public function testDispatcherHonoursStoppableEvents(): void
    {
        $event = new StoppableCounter();
        $provider = (new ListenerProvider())
            ->listen(StoppableCounter::class, static function (StoppableCounter $e): void {
                ++$e->calls;
            })
            ->listen(StoppableCounter::class, static function (StoppableCounter $e): void {
                ++$e->calls;
            });

        (new EventDispatcher($provider))->dispatch($event);

        self::assertSame(1, $event->calls);
    }

    /**
     * @param list<UpdateType> $allowed
     */
    private function polling(FakeRawClient $client, FakeSleeper $sleeper, array $allowed = []): LongPolling
    {
        return new LongPolling(new UpdateAdapter($client, Mappers::updates()), $sleeper, allowedUpdates: $allowed);
    }

    private function update(int $id): WireUpdate
    {
        return Wire::hydrate(Fixtures::update($id), WireUpdate::class);
    }

    private function webhookParser(?WebhookSecret $secret = null): WebhookRequestParser
    {
        return new WebhookRequestParser(new JsonUpdateDeserializer(new Hydrator(Wire::schema()), Mappers::updates()), $secret);
    }
}

final class StoppableCounter implements StoppableEventInterface
{
    public int $calls = 0;

    public function isPropagationStopped(): bool
    {
        return $this->calls > 0;
    }
}
