<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a business connection on behalf of which the bot acts.
 */
final readonly class BusinessConnectionId extends StringIdentifier {}
