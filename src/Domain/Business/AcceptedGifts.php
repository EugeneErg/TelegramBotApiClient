<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

/**
 * Which gifts a business account accepts.
 */
final readonly class AcceptedGifts
{
    /**
     * @param bool $unique unique gifts and gifts upgradable to unique for free
     * @param bool $fromChannels transfers of unique gifts from channels
     */
    public function __construct(
        public bool $unlimited = true,
        public bool $limited = true,
        public bool $unique = true,
        public bool $premiumSubscription = true,
        public bool $fromChannels = true,
    ) {}

    public static function none(): self
    {
        return new self(false, false, false, false, false);
    }
}
