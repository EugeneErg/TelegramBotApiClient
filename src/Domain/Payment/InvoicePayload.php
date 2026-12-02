<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;

/**
 * Bot-defined data attached to an invoice, 1-128 bytes; not shown to the user,
 * returned with every query and payment for the invoice.
 */
final readonly class InvoicePayload
{
    public const MAX_BYTES = 128;

    public function __construct(public string $value)
    {
        if ($value === '' || strlen($value) > self::MAX_BYTES) {
            throw new InvalidArgumentException(sprintf('Invoice payload must be 1-%d bytes long.', self::MAX_BYTES));
        }
    }

    public static function of(self|string $payload): self
    {
        return is_string($payload) ? new self($payload) : $payload;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
