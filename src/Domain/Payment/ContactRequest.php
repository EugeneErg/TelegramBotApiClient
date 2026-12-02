<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

/**
 * Which contact details the user must provide to pay, and which of them go to the payment provider.
 */
final readonly class ContactRequest
{
    public function __construct(
        public bool $name = false,
        public bool $phoneNumber = false,
        public bool $email = false,
        public bool $sharePhoneNumberWithProvider = false,
        public bool $shareEmailWithProvider = false,
    ) {}

    public function withName(): self
    {
        return new self(true, $this->phoneNumber, $this->email, $this->sharePhoneNumberWithProvider, $this->shareEmailWithProvider);
    }

    public function withPhoneNumber(bool $shareWithProvider): self
    {
        return new self($this->name, true, $this->email, $shareWithProvider, $this->shareEmailWithProvider);
    }

    public function withEmail(bool $shareWithProvider): self
    {
        return new self($this->name, $this->phoneNumber, true, $this->sharePhoneNumberWithProvider, $shareWithProvider);
    }
}
