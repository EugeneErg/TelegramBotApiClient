<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Callback;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a callback query, used to answer it.
 */
final readonly class CallbackQueryId extends StringIdentifier {}
