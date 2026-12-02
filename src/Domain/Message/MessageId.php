<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * Identifier of a message, unique inside its chat.
 */
final readonly class MessageId extends IntIdentifier {}
