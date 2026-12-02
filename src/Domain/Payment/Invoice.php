<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineMessageContent;
use Money\Currency;
use Money\Money;

/**
 * What to bill: {@see StarsInvoice} for digital goods in Telegram Stars,
 * {@see ProviderInvoice} for payments through a payment provider.
 */
interface Invoice extends InlineMessageContent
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
