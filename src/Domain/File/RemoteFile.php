<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use InvalidArgumentException;

/**
 * A file Telegram downloads by URL (up to 5 MB for photos, 20 MB for other files).
 */
final readonly class RemoteFile implements FileSource
{
    public Url $url;

    public function __construct(Url|string $url)
    {
        $this->url = is_string($url) ? new Url($url) : $url;

        if (str_starts_with(strtolower($this->url->value), 'tg://')) {
            throw new InvalidArgumentException('Telegram can download files only by http(s) URLs.');
        }
    }
}
