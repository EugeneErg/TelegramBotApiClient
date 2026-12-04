<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\PreCheckoutQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * @internal
 */
interface PaymentGateway
{
    /**
     * @param bool $monthlySubscription Stars invoices only: charge again every 30 days
     *
     * @throws TelegramExceptionInterface
     */
    public function createInvoiceLink(Invoice $invoice, ?BusinessConnectionId $businessConnectionId, bool $monthlySubscription): Url;

    /**
     * @param non-empty-list<ShippingOption> $options
     *
     * @throws TelegramExceptionInterface
     */
    public function answerShippingQuery(ShippingQueryId $query, array $options): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function rejectShippingQuery(ShippingQueryId $query, string $reason): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function approveCheckout(PreCheckoutQueryId $query): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function rejectCheckout(PreCheckoutQueryId $query, string $reason): void;

    /**
     * @throws TelegramExceptionInterface
     */
    public function refundStarPayment(UserId $user, TelegramPaymentChargeId $payment): void;
}
