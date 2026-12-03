<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\FileGateway;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\StoredFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\FileDownloader;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\FileMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetFile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class FileAdapter implements FileGateway
{
    public function __construct(
        private RawClientInterface $client,
        private FileDownloader $downloader,
        private FileMapper $files,
    ) {}

    public function prepare(FileId $file): StoredFile
    {
        return $this->files->stored($this->client->call(new GetFile($file->value)));
    }

    public function download(string $path): string
    {
        return $this->downloader->download($path);
    }
}
