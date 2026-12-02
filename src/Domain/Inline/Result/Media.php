<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline\Result;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * @internal shared by the media results
 */
final class Media
{
    public static function url(Url|string $url): Url
    {
        $url = is_string($url) ? new Url($url) : $url;

        if (str_starts_with(strtolower($url->value), 'tg://')) {
            throw new InvalidArgumentException('Telegram can download files only by http(s) URLs.');
        }

        return $url;
    }

    public static function caption(MessageText|string|null $caption): ?MessageText
    {
        return $caption === null ? null : MessageText::of($caption);
    }
}
