<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * Identifier of a forum topic or a message thread.
 */
final readonly class MessageThreadId extends IntIdentifier {}
