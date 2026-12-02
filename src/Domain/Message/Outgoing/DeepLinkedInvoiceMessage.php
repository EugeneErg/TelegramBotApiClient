<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;
use EugeneErg\TelegramBotApiClient\Domain\Shared\StartParameter;

/**
 * An invoice whose forwarded copies get a link to the bot instead of a Pay button,
 * so each user who opens it gets their own invoice. Can only be sent to a chat, not via inline mode.
 */
final readonly class DeepLinkedInvoiceMessage implements OutgoingContent
{
    public StartParameter $startParameter;

    public function __construct(
        public Invoice $invoice,
        StartParameter|string $startParameter,
    ) {
        $this->startParameter = StartParameter::of($startParameter);
    }
}
