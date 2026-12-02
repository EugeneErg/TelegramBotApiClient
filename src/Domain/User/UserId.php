<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\User;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * Unique identifier of a user or a bot.
 */
final readonly class UserId extends IntIdentifier {}
