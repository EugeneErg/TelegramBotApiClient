<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use InvalidArgumentException;

/**
 * @internal
 */
final class RequestId
{
    public static function check(int $id): void
    {
        if ($id < -2147483648 || $id > 2147483647) {
            throw new InvalidArgumentException('Request id must be a signed 32-bit number.');
        }
    }
}
