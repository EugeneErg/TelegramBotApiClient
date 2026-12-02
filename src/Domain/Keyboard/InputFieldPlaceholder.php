<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard;

use InvalidArgumentException;

/**
 * Text shown in the input field while a keyboard or a forced reply is active, 1-64 characters.
 */
final readonly class InputFieldPlaceholder
{
    public function __construct(public string $value)
    {
        $length = mb_strlen($value, 'UTF-8');

        if ($length < 1 || $length > 64) {
            throw new InvalidArgumentException('Input field placeholder must be 1-64 characters long.');
        }
    }
}
