<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Business;

/**
 * What a business account shows in its private chats.
 */
final readonly class BusinessProfile
{
    public function __construct(
        public ?BusinessIntro $intro = null,
        public ?BusinessLocation $location = null,
        public ?OpeningHours $openingHours = null,
    ) {}
}
