<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\InvoiceContent;
use EugeneErg\TelegramBotApiClient\Domain\Payment;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Currency;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class PaymentMapper
{
    public function __construct(private UserMapper $users) {}

    public function invoice(W\Invoice $invoice): InvoiceContent
    {
        return new InvoiceContent($invoice->title, $invoice->description, $invoice->startParameter, self::money($invoice->totalAmount, $invoice->currency));
    }

    public function successfulPayment(W\SuccessfulPayment $payment): Payment\SuccessfulPayment
    {
        return new Payment\SuccessfulPayment(
            self::money($payment->totalAmount, $payment->currency),
            new Payment\InvoicePayload($payment->invoicePayload),
            new Payment\TelegramPaymentChargeId($payment->telegramPaymentChargeId),
            self::providerCharge($payment->providerPaymentChargeId),
            $payment->shippingOptionId === null ? null : new Payment\ShippingOptionId($payment->shippingOptionId),
            $payment->orderInfo === null ? null : $this->orderInfo($payment->orderInfo),
            $payment->isRecurring === true && $payment->subscriptionExpirationDate !== null
                ? new Payment\Subscription(UserMapper::date($payment->subscriptionExpirationDate), $payment->isFirstRecurring ?? false)
                : null,
        );
    }

    public function refundedPayment(W\RefundedPayment $payment): Payment\RefundedPayment
    {
        return new Payment\RefundedPayment(
            self::money($payment->totalAmount, $payment->currency),
            new Payment\InvoicePayload($payment->invoicePayload),
            new Payment\TelegramPaymentChargeId($payment->telegramPaymentChargeId),
            self::providerCharge($payment->providerPaymentChargeId),
        );
    }

    public function shippingQuery(W\ShippingQuery $query): Payment\ShippingQuery
    {
        return new Payment\ShippingQuery(
            new Payment\ShippingQueryId($query->id),
            $this->users->user($query->from),
            new Payment\InvoicePayload($query->invoicePayload),
            $this->address($query->shippingAddress),
        );
    }

    public function preCheckoutQuery(W\PreCheckoutQuery $query): Payment\PreCheckoutQuery
    {
        return new Payment\PreCheckoutQuery(
            new Payment\PreCheckoutQueryId($query->id),
            $this->users->user($query->from),
            self::money($query->totalAmount, $query->currency),
            new Payment\InvoicePayload($query->invoicePayload),
            $query->shippingOptionId === null ? null : new Payment\ShippingOptionId($query->shippingOptionId),
            $query->orderInfo === null ? null : $this->orderInfo($query->orderInfo),
        );
    }

    /**
     * Telegram sends amounts in the smallest units of the currency, which is exactly what Money stores.
     */
    private static function money(int $amount, string $currency): Money
    {
        if ($currency === '') {
            throw MappingException::because('Payment currency is missing.');
        }

        return new Money($amount, new Currency($currency));
    }

    /**
     * Payments in Telegram Stars have no provider; Telegram sends an empty identifier then.
     */
    private static function providerCharge(?string $id): ?Payment\ProviderPaymentChargeId
    {
        return $id === null || $id === '' ? null : new Payment\ProviderPaymentChargeId($id);
    }

    private function orderInfo(W\OrderInfo $info): Payment\OrderInfo
    {
        return new Payment\OrderInfo(
            $info->name,
            $info->phoneNumber,
            $info->email,
            $info->shippingAddress === null ? null : $this->address($info->shippingAddress),
        );
    }

    private function address(W\ShippingAddress $address): Payment\ShippingAddress
    {
        return new Payment\ShippingAddress(
            $address->countryCode,
            $address->state,
            $address->city,
            $address->streetLine1,
            $address->streetLine2,
            $address->postCode,
        );
    }
}
