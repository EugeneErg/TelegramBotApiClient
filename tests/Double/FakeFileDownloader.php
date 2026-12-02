<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use EugeneErg\TelegramBotApiClient\Application\Port\FileDownloaderInterface;

final class FakeFileDownloader implements FileDownloaderInterface
{
    /** @var list<string> */
    public array $downloaded = [];

    /**
     * @param array<string, string> $files file path => contents
     */
    public function __construct(private readonly array $files = []) {}

    public function download(string $filePath): string
    {
        $this->downloaded[] = $filePath;

        return $this->files[$filePath] ?? '';
    }
}
