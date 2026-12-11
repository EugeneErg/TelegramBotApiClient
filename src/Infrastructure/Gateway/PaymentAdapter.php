<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\PaymentGateway;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\PreCheckoutQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound\InvoiceMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class PaymentAdapter implements PaymentGateway
{
    /** The only subscription period Telegram supports. */
    private const MONTHLY_SUBSCRIPTION = 2592000;

    public function __construct(
        private RawClientInterface $client,
        private InvoiceMapper $invoices,
    ) {}

    public function createInvoiceLink(Invoice $invoice, ?BusinessConnectionId $businessConnectionId, bool $monthlySubscription): Url
    {
        return new Url($this->client->call(new M\CreateInvoiceLink(...[
            ...$this->invoices->parameters($invoice),
            'businessConnectionId' => $businessConnectionId?->value,
            'subscriptionPeriod' => $monthlySubscription ? self::MONTHLY_SUBSCRIPTION : null,
        ])));
    }

    public function answerShippingQuery(ShippingQueryId $query, array $options): void
    {
        $this->client->call(new M\AnswerShippingQuery($query->value, true, array_map($this->invoices->shippingOption(...), $options)));
    }

    public function declineShippingQuery(ShippingQueryId $query, string $reason): void
    {
        $this->client->call(new M\AnswerShippingQuery($query->value, false, errorMessage: $reason));
    }

    public function approveCheckout(PreCheckoutQueryId $query): void
    {
        $this->client->call(new M\AnswerPreCheckoutQuery($query->value, true));
    }

    public function declineCheckout(PreCheckoutQueryId $query, string $reason): void
    {
        $this->client->call(new M\AnswerPreCheckoutQuery($query->value, false, $reason));
    }

    public function refundStarPayment(UserId $user, TelegramPaymentChargeId $payment): void
    {
        $this->client->call(new M\RefundStarPayment($user->value, $payment->value));
    }
}
