<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\StoredFile;

/**
 * @internal
 */
interface FileGateway
{
    /**
     * Prepares a file for download (files up to 20 MB).
     *
     * @throws TelegramExceptionInterface
     */
    public function prepare(FileId $file): StoredFile;

    /**
     * @param string $path the path of a prepared file
     *
     * @throws TelegramExceptionInterface
     */
    public function download(string $path): string;
}
