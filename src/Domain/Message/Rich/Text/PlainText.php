<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

final readonly class PlainText implements RichText
{
    public function __construct(public string $value) {}

    public function plainText(): string
    {
        return $this->value;
    }
}
