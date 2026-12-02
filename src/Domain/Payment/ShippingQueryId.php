<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a shipping query, used to answer it.
 */
final readonly class ShippingQueryId extends StringIdentifier {}
