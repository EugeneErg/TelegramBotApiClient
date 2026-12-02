<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Raw;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;

interface RawClientInterface
{
    /**
     * @template TResult
     *
     * @param MethodInterface<TResult> $method
     *
     * @throws TelegramExceptionInterface
     *
     * @return TResult
     */
    public function call(MethodInterface $method): mixed;
}
