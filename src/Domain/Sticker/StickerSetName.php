<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Sticker;

use InvalidArgumentException;

/**
 * Short name of a sticker set, as in t.me/addstickers/<name>. Sets created by a bot must end in "_by_<bot username>".
 */
final readonly class StickerSetName
{
    public function __construct(public string $value)
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/D', $value) !== 1 || str_contains($value, '__')) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid sticker set name.', $value));
        }
    }

    public static function of(self|string $name): self
    {
        return is_string($name) ? new self($name) : $name;
    }
}
