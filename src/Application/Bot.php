<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Exception\FileDownloadException;
use EugeneErg\TelegramBotApiClient\Application\Port\ApiClientInterface;
use EugeneErg\TelegramBotApiClient\Application\Port\FileDownloaderInterface;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Domain\Type\File;

/**
 * Entry point of the library: one typed method per Bot API method (see {@see BotMethods})
 * plus helpers that combine several calls.
 */
final class Bot implements ApiClientInterface
{
    use BotMethods;

    public function __construct(
        private readonly ApiClientInterface $client,
        private readonly FileDownloaderInterface $fileDownloader,
    ) {}

    /**
     * Executes any method object, e.g. one built ahead of time or queued.
     *
     * @template TResult
     *
     * @param MethodInterface<TResult> $method
     *
     * @throws TelegramExceptionInterface
     *
     * @return TResult
     */
    public function call(MethodInterface $method): mixed
    {
        return $this->client->call($method);
    }

    /**
     * Downloads file contents. Accepts a file_id, or a File returned by getFile.
     *
     * @throws TelegramExceptionInterface
     */
    public function downloadFile(File|string $file): string
    {
        if (is_string($file)) {
            $file = $this->getFile($file);
        }

        if ($file->filePath === null) {
            $file = $this->getFile($file->fileId);
        }

        if ($file->filePath === null) {
            throw FileDownloadException::notAvailable($file->fileId);
        }

        return $this->fileDownloader->download($file->filePath);
    }

    /**
     * Downloads a file and saves it to the given local path.
     *
     * @throws TelegramExceptionInterface
     */
    public function downloadFileTo(File|string $file, string $destination): void
    {
        $contents = $this->downloadFile($file);

        if (@file_put_contents($destination, $contents) === false) {
            throw FileDownloadException::unableToWrite($destination);
        }
    }
}
