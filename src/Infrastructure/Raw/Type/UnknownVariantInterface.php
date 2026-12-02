<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type;

/**
 * A variant of a polymorphic type that this library version does not know yet
 * (it was added in a newer Bot API version). The raw data is kept as is.
 */
interface UnknownVariantInterface
{
    /**
     * Value of the discriminator field, e.g. "type".
     */
    public function getDiscriminator(): string;

    /**
     * @return array<string, mixed> the object exactly as received from Telegram
     */
    public function getData(): array;
}
