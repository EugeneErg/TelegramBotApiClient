<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;
use Money\Currency;
use Money\Money;

/**
 * An invoice in Telegram Stars for digital goods and services.
 *
 * Telegram ignores contact and shipping requests, tips and flexible prices for Stars,
 * so this type has none of them; the price is a single component.
 */
final readonly class StarsInvoice implements Invoice
{
    private function __construct(
        private InvoiceDetails $details,
        private LabeledPrice $price,
    ) {
        if (!Stars::isStars($price->amount) || !$price->amount->isPositive()) {
            throw new InvalidArgumentException('A Stars invoice needs a positive price in Telegram Stars (XTR).');
        }
    }

    /**
     * @param ?string $priceLabel label of the single price component, the title by default
     */
    public static function create(
        string $title,
        string $description,
        InvoicePayload|string $payload,
        int $stars,
        ?string $priceLabel = null,
    ): self {
        return new self(new InvoiceDetails($title, $description, $payload), new LabeledPrice($priceLabel ?? $title, Stars::amount($stars)));
    }

    public function withPhoto(InvoicePhoto $photo): self
    {
        return new self($this->details->withPhoto($photo), $this->price);
    }

    public function title(): string
    {
        return $this->details->title;
    }

    public function description(): string
    {
        return $this->details->description;
    }

    public function payload(): InvoicePayload
    {
        return $this->details->payload;
    }

    public function currency(): Currency
    {
        return Stars::currency();
    }

    public function prices(): array
    {
        return [$this->price];
    }

    public function total(): Money
    {
        return $this->price->amount;
    }

    public function photo(): ?InvoicePhoto
    {
        return $this->details->photo;
    }
}
