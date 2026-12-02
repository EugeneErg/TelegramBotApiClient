<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;

/**
 * Sends an invoice as a message with a Pay button.
 */
final readonly class InvoiceMessage implements OutgoingContent
{
    /**
     * @param ?string $startParameter deep-linking parameter; with it, forwarded copies get a link to the bot
     *                                instead of a Pay button, so each user gets their own invoice
     */
    public function __construct(
        public Invoice $invoice,
        public ?string $startParameter = null,
    ) {}
}
