<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Pass it to Telegram.WebApp.shareMessage() in a Mini App.
 */
final readonly class PreparedInlineMessageId extends StringIdentifier {}
