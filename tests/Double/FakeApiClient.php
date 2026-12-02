<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Port\ApiClientInterface;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;

final class FakeApiClient implements ApiClientInterface
{
    /** @var list<MethodInterface<mixed>> */
    public array $calls = [];

    /**
     * @param Closure(MethodInterface<mixed>): mixed $responder
     */
    public function __construct(private readonly Closure $responder) {}

    public function call(MethodInterface $method): mixed
    {
        $this->calls[] = $method;

        return ($this->responder)($method);
    }
}
