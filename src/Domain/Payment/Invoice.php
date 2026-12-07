<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

/**
 * What to bill: {@see StarsInvoice} for digital goods in Telegram Stars,
 * {@see ProviderInvoice} for payments through a payment provider.
 *
 * @phpstan-sealed ProviderInvoice|StarsInvoice
 */
interface Invoice
{
    public function title(): string;

    public function description(): string;

    public function payload(): InvoicePayload;

    public function currency(): Currency;

    /**
     * @return non-empty-list<LabeledPrice>
     */
    public function prices(): array;

    public function total(): Money;

    public function photo(): ?InvoicePhoto;
}
