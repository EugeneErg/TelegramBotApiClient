<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;

/**
 * An invoice with a Pay button. Forwarded copies keep the button, so anyone can pay the same invoice.
 */
final readonly class InvoiceMessage implements OutgoingContent, InlineMessageContent
{
    public function __construct(public Invoice $invoice) {}
}
