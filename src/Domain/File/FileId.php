<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier for downloading or reusing a file. Differs between bots.
 */
final readonly class FileId extends StringIdentifier implements FileSource {}
