<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * A keyboard button stored for a user, to be shown by a Mini App.
 */
final readonly class PreparedKeyboardButtonId extends StringIdentifier {}
