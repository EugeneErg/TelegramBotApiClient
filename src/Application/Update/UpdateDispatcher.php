<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Update;

use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use Psr\EventDispatcher\EventDispatcherInterface;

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
     * @param iterable<Update> $updates e.g. {@see LongPolling::listen()}
     */
    public function dispatchAll(iterable $updates): void
    {
        foreach ($updates as $update) {
            $this->dispatch($update);
        }
    }
}
