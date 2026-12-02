<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Update;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Port\ApiClientInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ServerErrorException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\Method\GetUpdates;
use EugeneErg\TelegramBotApiClient\Domain\Type\Update;
use Generator;
use InvalidArgumentException;

/**
 * Receives updates with getUpdates and keeps track of the offset, so every update is confirmed exactly once.
 *
 * An update is confirmed (and will not be returned again by Telegram) only after the consumer
 * has finished handling it, so a crash while handling leads to redelivery rather than loss.
 */
final class LongPolling
{
    private ?int $offset;

    /** @var Closure(int): void */
    private readonly Closure $sleep;

    /**
     * @param int<0, max> $timeout long polling timeout in seconds
     * @param int<1, 100> $limit
     * @param list<string> $allowedUpdates see {@see \EugeneErg\TelegramBotApiClient\Domain\Enum\UpdateType}
     * @param (callable(int): void)|null $sleep used to wait between retries, sleep() by default
     */
    public function __construct(
        private readonly ApiClientInterface $client,
        private readonly int $timeout = 30,
        private readonly int $limit = 100,
        private readonly array $allowedUpdates = [],
        ?int $offset = null,
        ?callable $sleep = null,
    ) {
        if ($timeout < 0) {
            throw new InvalidArgumentException('Timeout must not be negative.');
        }

        if ($limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Limit must be between 1 and 100.');
        }

        $this->offset = $offset;
        $this->sleep = $sleep !== null
            ? Closure::fromCallable($sleep)
            : static function (int $seconds): void {
                sleep($seconds);
            };
    }

    public function getOffset(): ?int
    {
        return $this->offset;
    }

    /**
     * Fetches one batch of updates and confirms all of them at once.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Update>
     */
    public function poll(): array
    {
        $updates = $this->fetch();

        foreach ($updates as $update) {
            $this->confirm($update);
        }

        return $updates;
    }

    /**
     * Endless stream of updates. Rate limits and Telegram server errors are waited out;
     * any other error is rethrown. Stop by breaking out of the foreach loop.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return Generator<int, Update, mixed, never>
     */
    public function listen(): Generator
    {
        while (true) {
            try {
                $updates = $this->fetch();
            } catch (TooManyRequestsException $exception) {
                ($this->sleep)($exception->getRetryAfter());

                continue;
            } catch (ServerErrorException) {
                ($this->sleep)(1);

                continue;
            }

            foreach ($updates as $update) {
                yield $update->updateId => $update;
                $this->confirm($update);
            }
        }
    }

    /**
     * @return list<Update>
     */
    private function fetch(): array
    {
        return $this->client->call(new GetUpdates(
            offset: $this->offset,
            limit: $this->limit,
            timeout: $this->timeout,
            allowedUpdates: $this->allowedUpdates === [] ? null : $this->allowedUpdates,
        ));
    }

    private function confirm(Update $update): void
    {
        $this->offset = max($this->offset ?? 0, $update->updateId + 1);
    }
}
