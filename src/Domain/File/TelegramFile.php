<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

/**
 * A file stored on Telegram servers; Bot::download() accepts any of them.
 */
interface TelegramFile
{
    public function info(): FileInfo;
}
