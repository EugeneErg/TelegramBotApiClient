<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * A suggested post was approved and will be published at $publishAt. $post is the suggested post, when Telegram includes it.
 */
final readonly class SuggestedPostApproved implements ServiceEvent
{
    public function __construct(public ?Message $post, public DateTimeImmutable $publishAt, public ?Money $price = null) {}
}
