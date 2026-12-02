<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Gift;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifies a gift received by a business account; used to convert, upgrade, transfer or delete it.
 */
final readonly class OwnedGiftId extends StringIdentifier {}
