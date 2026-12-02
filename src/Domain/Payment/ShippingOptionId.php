<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\Shared\StringIdentifier;

/**
 * Identifier of a shipping option, chosen by the bot.
 */
final readonly class ShippingOptionId extends StringIdentifier {}
