<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;

/**
 * A delivery method offered in answer to a shipping query.
 */
final readonly class ShippingOption
{
    public ShippingOptionId $id;

    /** @var non-empty-list<LabeledPrice> */
    public array $prices;

    public function __construct(
        ShippingOptionId|string $id,
        public string $title,
        LabeledPrice $price,
        LabeledPrice ...$otherPrices,
    ) {
        if ($title === '') {
            throw new InvalidArgumentException('Shipping option title must not be empty.');
        }

        $this->id = is_string($id) ? new ShippingOptionId($id) : $id;
        $this->prices = [$price, ...array_values($otherPrices)];
    }
}
