<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;

interface FileDownloaderInterface
{
    /**
     * Downloads a file by the file_path returned from getFile.
     *
     * @throws TelegramExceptionInterface
     */
    public function download(string $filePath): string;
}
