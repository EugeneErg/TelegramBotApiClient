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
    public function __construct(public Url $url)
    {
        if (str_starts_with(strtolower($url->value), 'tg://')) {
            throw new InvalidArgumentException('Telegram can download files only by http(s) URLs.');
        }
    }

    public static function fromString(string $url): self
    {
        return new self(new Url($url));
    }
}
