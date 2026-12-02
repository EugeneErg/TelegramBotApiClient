<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;

/**
 * Payment provider token obtained from @BotFather. Kept out of var_dump()/print_r() output.
 */
final readonly class ProviderToken
{
    public function __construct(private string $value)
    {
        if ($value === '') {
            throw new InvalidArgumentException('Provider token must not be empty; use a StarsInvoice for payments in Telegram Stars.');
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    /**
     * @return array{value: string}
     */
    public function __debugInfo(): array
    {
        return ['value' => '***'];
    }
}
