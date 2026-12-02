<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method;

/**
 * A Bot API method call: an immutable set of parameters with a statically known result type.
 *
 * @template-covariant TResult
 */
interface MethodInterface
{
    /**
     * Name of the method as it appears in the request URL, e.g. "sendMessage".
     */
    public static function getName(): string;
}
