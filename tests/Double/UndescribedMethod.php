<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;

/**
 * A method that is not part of the Bot API schema.
 *
 * @implements MethodInterface<bool>
 */
final readonly class UndescribedMethod implements MethodInterface
{
    public static function getName(): string
    {
        return 'doMagic';
    }
}
