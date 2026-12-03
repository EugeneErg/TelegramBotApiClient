<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Invoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use Money\Money;

/**
 * @internal
 */
final readonly class InvoiceMapper
{
    /**
     * Parameters shared by sendInvoice and createInvoiceLink.
     *
     * @return array{title: string, description: string, payload: string, providerToken: ?string, currency: string,
     *     prices: list<W\LabeledPrice>, maxTipAmount: ?int, suggestedTipAmounts: ?list<int>, providerData: ?string,
     *     photoUrl: ?string, photoSize: ?int, photoWidth: ?int, photoHeight: ?int, needName: ?bool, needPhoneNumber: ?bool,
     *     needEmail: ?bool, needShippingAddress: ?bool, sendPhoneNumberToProvider: ?bool, sendEmailToProvider: ?bool, isFlexible: ?bool}
     */
    public function parameters(Invoice $invoice): array
    {
        $provider = $invoice instanceof ProviderInvoice ? $invoice : null;
        $photo = $invoice->photo();

        return [
            'title' => $invoice->title(),
            'description' => $invoice->description(),
            'payload' => $invoice->payload()->value,
            // Payments in Telegram Stars are marked by an empty provider token.
            'providerToken' => $provider?->providerToken->value() ?? '',
            'currency' => $invoice->currency()->getCode(),
            'prices' => $this->prices($invoice->prices()),
            'maxTipAmount' => $provider?->maxTip === null ? null : self::amount($provider->maxTip),
            'suggestedTipAmounts' => $provider === null || $provider->suggestedTips === [] ? null : array_map(self::amount(...), $provider->suggestedTips),
            'providerData' => $provider?->providerData,
            'photoUrl' => $photo?->url->value,
            'photoSize' => $photo?->sizeInBytes,
            'photoWidth' => $photo?->width,
            'photoHeight' => $photo?->height,
            'needName' => Flag::orNull($provider->contact->name ?? false),
            'needPhoneNumber' => Flag::orNull($provider->contact->phoneNumber ?? false),
            'needEmail' => Flag::orNull($provider->contact->email ?? false),
            'needShippingAddress' => Flag::orNull($provider->requestsShippingAddress ?? false),
            'sendPhoneNumberToProvider' => Flag::orNull($provider->contact->sharePhoneNumberWithProvider ?? false),
            'sendEmailToProvider' => Flag::orNull($provider->contact->shareEmailWithProvider ?? false),
            'isFlexible' => Flag::orNull($provider->isFlexible ?? false),
        ];
    }

    public function shippingOption(ShippingOption $option): W\ShippingOption
    {
        return new W\ShippingOption($option->id->value, $option->title, $this->prices($option->prices));
    }

    /**
     * @param list<LabeledPrice> $prices
     *
     * @return list<W\LabeledPrice>
     */
    private function prices(array $prices): array
    {
        return array_map(static fn(LabeledPrice $price): W\LabeledPrice => new W\LabeledPrice($price->label, self::amount($price->amount)), $prices);
    }

    private static function amount(Money $money): int
    {
        return (int) $money->getAmount();
    }
}
