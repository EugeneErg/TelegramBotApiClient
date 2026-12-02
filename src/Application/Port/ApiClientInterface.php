<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;

interface ApiClientInterface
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
