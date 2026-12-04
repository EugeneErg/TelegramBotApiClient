<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Testing;

/**
 * A file the code under test uploaded.
 */
final readonly class FakeUpload
{
    public function __construct(
        public string $filename,
        public string $mimeType,
        public string $contents,
    ) {}
}
