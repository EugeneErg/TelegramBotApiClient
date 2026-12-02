<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

use InvalidArgumentException;

/**
 * Title, description, payload and photo shared by all invoices, with their limits.
 *
 * @internal
 */
final readonly class InvoiceDetails
{
    public InvoicePayload $payload;

    public function __construct(
        public string $title,
        public string $description,
        InvoicePayload|string $payload,
        public ?InvoicePhoto $photo = null,
    ) {
        $titleLength = mb_strlen($title, 'UTF-8');
        $descriptionLength = mb_strlen($description, 'UTF-8');

        if ($titleLength < 1 || $titleLength > 32) {
            throw new InvalidArgumentException('Invoice title must be 1-32 characters long.');
        }

        if ($descriptionLength < 1 || $descriptionLength > 255) {
            throw new InvalidArgumentException('Invoice description must be 1-255 characters long.');
        }

        $this->payload = InvoicePayload::of($payload);
    }

    public function withPhoto(InvoicePhoto $photo): self
    {
        return new self($this->title, $this->description, $this->payload, $photo);
    }
}
