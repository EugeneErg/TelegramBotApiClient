<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Update;

use EugeneErg\TelegramBotApiClient\Application\Port\Sleeper;
use EugeneErg\TelegramBotApiClient\Application\Port\UpdateGateway;
use EugeneErg\TelegramBotApiClient\Domain\Exception\RetryableExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateId;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use Generator;
use InvalidArgumentException;

/**
 * Receives updates with getUpdates and keeps track of the offset.
 *
 * An update is confirmed only after the consumer has handled it, so a crash while handling
 * leads to redelivery rather than loss. Getting updates is read-only, so temporary failures
 * (flood control, server and network errors) are waited out and retried.
 */
final class LongPolling
{
    /** Shorter than the default HTTP timeout of the bundled cURL client (60 s). */
    public const DEFAULT_TIMEOUT = 25;

    private ?UpdateId $offset;

    private readonly Duration $timeout;

    private readonly Duration $retryDelay;

    /**
     * @param ?Duration $timeout how long Telegram holds the request open; {@see DEFAULT_TIMEOUT} seconds by default.
     *                           The HTTP client timeout must be longer.
     * @param int<1, 100> $limit
     * @param list<UpdateType> $allowedUpdates empty keeps the previous setting
     * @param ?Duration $retryDelay pause after a server or network error, 1 second by default
     *
     * @internal created by Telegram; use Telegram::longPolling()
     */
    public function __construct(
        private readonly UpdateGateway $updates,
        private readonly Sleeper $sleeper,
        ?Duration $timeout = null,
        private readonly int $limit = 100,
        private readonly array $allowedUpdates = [],
        ?UpdateId $offset = null,
        ?Duration $retryDelay = null,
    ) {
        if ($limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Limit must be between 1 and 100.');
        }

        Elements::check($allowedUpdates, 'Allowed updates', UpdateType::class);

        $this->offset = $offset;
        $this->timeout = $timeout ?? Duration::seconds(self::DEFAULT_TIMEOUT);
        $this->retryDelay = $retryDelay ?? Duration::seconds(1);
    }

    public function offset(): ?UpdateId
    {
        return $this->offset;
    }

    /**
     * Fetches one batch and confirms all of it.
     *
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<Update>
     */
    public function poll(): array
    {
        $updates = $this->updates->fetch($this->offset, $this->limit, $this->timeout, $this->allowedUpdates);

        foreach ($updates as $update) {
            $this->confirm($update);
        }

        return $updates;
    }

    /**
     * Endless stream of updates. Break out of the foreach loop to stop.
     *
     *
     * @throws TelegramExceptionInterface on non-temporary errors, e.g. an invalid token or an active webhook
     *
     * @return Generator<int, Update, mixed, never>
     */
    public function listen(): Generator
    {
        while (true) {
            try {
                $updates = $this->updates->fetch($this->offset, $this->limit, $this->timeout, $this->allowedUpdates);
            } catch (TooManyRequestsException $exception) {
                $this->sleeper->sleep($exception->getRetryAfter()->toInterval());

                continue;
            } catch (RetryableExceptionInterface) {
                $this->sleeper->sleep($this->retryDelay->toInterval());

                continue;
            }

            foreach ($updates as $update) {
                yield $update->id->value => $update;
                $this->confirm($update);
            }
        }
    }

    private function confirm(Update $update): void
    {
        $next = $update->id->value + 1;

        if ($this->offset === null || $next > $this->offset->value) {
            $this->offset = new UpdateId($next);
        }
    }
}
