<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * A guest message waiting for the bot's answer: the bot was summoned into a chat it is not a member of.
 */
final readonly class GuestQueryId extends StringIdentifier {}
