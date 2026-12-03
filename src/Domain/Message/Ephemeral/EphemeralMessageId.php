<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Ephemeral;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * Identifier of an ephemeral message inside its chat; reused after the message is deleted or expires.
 */
final readonly class EphemeralMessageId extends IntIdentifier {}
