<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use Closure;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;
use LogicException;
use Throwable;

/**
 * Records called methods; answers with the configured responder or queued results.
 */
final class FakeRawClient implements RawClientInterface
{
    /** @var list<MethodInterface<mixed>> */
    public array $calls = [];

    /** @var list<mixed> */
    private array $queue = [];

    /**
     * @param (Closure(MethodInterface<mixed>): mixed)|null $responder
     */
    public function __construct(private readonly ?Closure $responder = null) {}

    public function willReturn(mixed ...$results): self
    {
        $this->queue = [...$this->queue, ...array_values($results)];

        return $this;
    }

    public function call(MethodInterface $method): mixed
    {
        $this->calls[] = $method;

        if ($this->responder !== null) {
            $result = ($this->responder)($method);
        } elseif ($this->queue !== []) {
            $result = array_shift($this->queue);
        } else {
            throw new LogicException('No result configured for ' . $method::getName());
        }

        if ($result instanceof Throwable) {
            throw $result;
        }

        return $result;
    }

    /**
     * @return MethodInterface<mixed>
     */
    public function lastCall(): MethodInterface
    {
        return $this->calls[array_key_last($this->calls) ?? throw new LogicException('No calls.')];
    }
}
