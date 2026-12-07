<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * A received message that is a suggested post: its state, proposed price and date.
 */
final readonly class SuggestedPostInfo
{
    /**
     * @param ?Money $price null for an unpaid post
     * @param ?DateTimeImmutable $publishAt null if the approver chooses the date
     */
    public function __construct(
        public SuggestedPostState $state,
        public ?Money $price = null,
        public ?DateTimeImmutable $publishAt = null,
    ) {}
}
