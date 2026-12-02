<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\File;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a file that is the same over time and across bots; cannot be used to download the file.
 */
final readonly class FileUniqueId extends StringIdentifier {}
