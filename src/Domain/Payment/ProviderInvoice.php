<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;
use JsonException;
use Money\Currency;
use Money\Money;

/**
 * An invoice paid through a payment provider connected in @BotFather.
 *
 *     ProviderInvoice::create($token, 'T-shirt', 'Black, size M', 'order-42', new LabeledPrice('T-shirt', Money::EUR(1990)))
 *         ->requestShippingAddress()
 *         ->withTips(Money::EUR(500), Money::EUR(100), Money::EUR(200));
 */
final readonly class ProviderInvoice implements Invoice
{
    private const MAX_SUGGESTED_TIPS = 4;

    /**
     * @param non-empty-list<LabeledPrice> $prices
     * @param list<Money> $suggestedTips
     */
    private function __construct(
        public ProviderToken $providerToken,
        private InvoiceDetails $details,
        private array $prices,
        public ?Money $maxTip = null,
        public array $suggestedTips = [],
        public ContactRequest $contact = new ContactRequest(),
        public bool $requestsShippingAddress = false,
        public bool $isFlexible = false,
        public ?string $providerData = null,
    ) {
        $currency = $prices[0]->amount->getCurrency();

        if (Stars::isStars($currency)) {
            throw new InvalidArgumentException('Use StarsInvoice for payments in Telegram Stars.');
        }

        foreach ([...array_map(static fn(LabeledPrice $price): Money => $price->amount, $prices), ...($maxTip === null ? [] : [$maxTip]), ...$suggestedTips] as $money) {
            if (!$money->getCurrency()->equals($currency)) {
                throw new InvalidArgumentException('All prices and tips of an invoice must be in the same currency.');
            }
        }

        $this->assertTips($maxTip, $suggestedTips);
    }

    public static function create(
        ProviderToken|string $providerToken,
        string $title,
        string $description,
        InvoicePayload|string $payload,
        LabeledPrice $price,
        LabeledPrice ...$otherPrices,
    ): self {
        return new self(
            is_string($providerToken) ? new ProviderToken($providerToken) : $providerToken,
            new InvoiceDetails($title, $description, $payload),
            [$price, ...array_values($otherPrices)],
        );
    }

    public function withPhoto(InvoicePhoto $photo): self
    {
        return $this->with(['details' => $this->details->withPhoto($photo)]);
    }

    /**
     * @param Money ...$suggested up to 4 positive amounts in increasing order, not above the maximum
     */
    public function withTips(Money $max, Money ...$suggested): self
    {
        return $this->with(['maxTip' => $max, 'suggestedTips' => array_values($suggested)]);
    }

    public function requestName(): self
    {
        return $this->with(['contact' => $this->contact->withName()]);
    }

    /**
     * @param bool $shareWithProvider also send the phone number to the payment provider
     */
    public function requestPhoneNumber(bool $shareWithProvider = false): self
    {
        return $this->with(['contact' => $this->contact->withPhoneNumber($shareWithProvider)]);
    }

    /**
     * @param bool $shareWithProvider also send the email address to the payment provider
     */
    public function requestEmail(bool $shareWithProvider = false): self
    {
        return $this->with(['contact' => $this->contact->withEmail($shareWithProvider)]);
    }

    /**
     * @param bool $flexiblePrice the final price depends on the shipping method;
     *                            the bot then receives shipping queries and answers them with shipping options
     */
    public function requestShippingAddress(bool $flexiblePrice = false): self
    {
        return $this->with(['requestsShippingAddress' => true, 'isFlexible' => $flexiblePrice]);
    }

    /**
     * Data for the payment provider, as described by the provider.
     *
     * @param array<mixed>|string $data an array is encoded as JSON
     */
    public function withProviderData(array|string $data): self
    {
        if (is_array($data)) {
            try {
                $data = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } catch (JsonException $exception) {
                throw new InvalidArgumentException('Provider data cannot be encoded as JSON.', 0, $exception);
            }
        }

        return $this->with(['providerData' => $data]);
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
        return $this->prices[0]->amount->getCurrency();
    }

    public function prices(): array
    {
        return $this->prices;
    }

    public function total(): Money
    {
        $amounts = array_map(static fn(LabeledPrice $price): Money => $price->amount, $this->prices);

        return array_shift($amounts)->add(...$amounts);
    }

    public function photo(): ?InvoicePhoto
    {
        return $this->details->photo;
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function with(array $changes): self
    {
        /** @phpstan-ignore argument.type (the properties are the constructor parameters) */
        return new self(...[...get_object_vars($this), ...$changes]);
    }

    /**
     * @param list<Money> $suggested
     */
    private function assertTips(?Money $max, array $suggested): void
    {
        if ($max === null) {
            if ($suggested !== []) {
                throw new InvalidArgumentException('Suggested tips require a maximum tip.');
            }

            return;
        }

        if (!$max->isPositive()) {
            throw new InvalidArgumentException('The maximum tip must be positive.');
        }

        if (count($suggested) > self::MAX_SUGGESTED_TIPS) {
            throw new InvalidArgumentException(sprintf('At most %d tips can be suggested.', self::MAX_SUGGESTED_TIPS));
        }

        $previous = null;

        foreach ($suggested as $tip) {
            if (!$tip->isPositive() || $tip->greaterThan($max) || ($previous !== null && !$tip->greaterThan($previous))) {
                throw new InvalidArgumentException('Suggested tips must be positive, strictly increasing and not above the maximum tip.');
            }

            $previous = $tip;
        }
    }
}
