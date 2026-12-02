<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of an album (media group).
 */
final readonly class MediaGroupId extends StringIdentifier {}
