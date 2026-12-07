<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Widget;

use InvalidArgumentException;

/**
 * @internal byte limits of widget data and code
 */
final class WidgetData
{
    public const MAX_DATA_BYTES = 1024;

    public static function check(?string $data, string $what): ?string
    {
        if ($data !== null && strlen($data) > self::MAX_DATA_BYTES) {
            throw new InvalidArgumentException(sprintf('%s must be at most %d bytes.', $what, self::MAX_DATA_BYTES));
        }

        return $data;
    }

    public static function html(string $html): string
    {
        if ($html === '' || strlen($html) > 32_768) {
            throw new InvalidArgumentException('Widget HTML must be 1-32768 bytes.');
        }

        // @infection-ignore-all the level and the exact limit only show with HTML of a hand-picked size
        $compressed = gzcompress($html, 9);

        // @infection-ignore-all see above
        if ($compressed === false || strlen($compressed) > 4096) {
            throw new InvalidArgumentException('Widget HTML must not exceed 4096 bytes when compressed by zlib at the maximum level.');
        }

        return $html;
    }
}
