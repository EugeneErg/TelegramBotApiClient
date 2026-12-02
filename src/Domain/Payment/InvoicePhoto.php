<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;

/**
 * Photo of the product or a marketing image, loaded by Telegram from the URL.
 */
final readonly class InvoicePhoto
{
    public Url $url;

    public function __construct(
        Url|string $url,
        public ?int $width = null,
        public ?int $height = null,
        public ?int $sizeInBytes = null,
    ) {
        $this->url = is_string($url) ? new Url($url) : $url;
    }
}
