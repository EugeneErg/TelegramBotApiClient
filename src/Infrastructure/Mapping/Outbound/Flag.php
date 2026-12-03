<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

/**
 * Optional boolean parameters are omitted when false, as the Bot API treats a missing flag as false.
 *
 * @internal
 */
final class Flag
{
    public static function orNull(bool $value): ?bool
    {
        return $value ? true : null;
    }
}
