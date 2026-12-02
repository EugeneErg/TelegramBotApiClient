<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a message sent via the bot in inline mode.
 */
final readonly class InlineMessageId extends StringIdentifier {}
