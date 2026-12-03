<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Update;

use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use Psr\EventDispatcher\EventDispatcherInterface;
use Throwable;

/**
 * Hands the event of every update to listeners through any PSR-14 dispatcher.
 *
 * Listeners subscribe to event classes such as MessageReceived or CallbackQueryReceived,
 * or to the MessageEvent interface to handle new and edited messages alike.
 */
final readonly class UpdateDispatcher
{
    public function __construct(private EventDispatcherInterface $dispatcher) {}

    public function dispatch(Update $update): void
    {
        $this->dispatcher->dispatch($update->event);
    }

    /**
     * Without $onError the first failing listener stops the loop, and with long polling the update stays unconfirmed:
     * it comes again after a restart and fails again. With $onError the failure is handed over, the update counts as
     * handled and the loop goes on.
     *
     * @param iterable<Update> $updates e.g. {@see LongPolling::listen()}
     * @param ?callable(Throwable, Update): mixed $onError e.g. logging (the result is ignored); rethrow to stop the loop
     */
    public function dispatchAll(iterable $updates, ?callable $onError = null): void
    {
        foreach ($updates as $update) {
            try {
                $this->dispatch($update);
            } catch (Throwable $exception) {
                if ($onError === null) {
                    throw $exception;
                }

                $onError($exception, $update);
            }
        }
    }
}
