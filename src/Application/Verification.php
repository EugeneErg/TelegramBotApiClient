<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * @internal
 */
final class Verification
{
    public static function description(MessageText|string|null $description): ?MessageText
    {
        if ($description === null) {
            return null;
        }

        $description = MessageText::of($description);

        if (mb_strlen($description->text) > 70) {
            throw new InvalidArgumentException('Verification description must be at most 70 characters.');
        }

        return $description;
    }
}
