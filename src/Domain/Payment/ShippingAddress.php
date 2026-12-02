<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

final readonly class ShippingAddress
{
    /**
     * @param string $countryCode ISO 3166-1 alpha-2 country code
     */
    public function __construct(
        public string $countryCode,
        public string $state,
        public string $city,
        public string $streetLine1,
        public string $streetLine2,
        public string $postCode,
    ) {}
}
