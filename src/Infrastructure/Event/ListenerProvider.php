<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Event;

use Closure;
use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * Minimal PSR-14 listener provider: listeners subscribe to a class or an interface
 * and are called in the order of registration. Use your framework's provider instead if you have one.
 */
final class ListenerProvider implements ListenerProviderInterface
{
    /** @var list<array{class-string, Closure(object): void}> */
    private array $listeners = [];

    /**
     * @template T of object
     *
     * @param class-string<T> $eventClass
     * @param callable(T): void $listener
     */
    public function listen(string $eventClass, callable $listener): self
    {
        /** @var Closure(object): void $closure */
        $closure = Closure::fromCallable($listener);
        $this->listeners[] = [$eventClass, $closure];

        return $this;
    }

    /**
     * @return iterable<Closure(object): void>
     */
    public function getListenersForEvent(object $event): iterable
    {
        foreach ($this->listeners as [$eventClass, $listener]) {
            if ($event instanceof $eventClass) {
                yield $listener;
            }
        }
    }
}
