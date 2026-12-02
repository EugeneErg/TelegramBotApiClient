<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Shared\IntIdentifier;

/**
 * Sequential identifier of an incoming update.
 */
final readonly class UpdateId extends IntIdentifier {}
