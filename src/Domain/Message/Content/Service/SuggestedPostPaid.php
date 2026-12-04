<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;

/**
 * The channel received payment for a suggested post: Stars (StarBalance) or TON (Money in nanotons). $post is the suggested post, when Telegram includes it.
 */
final readonly class SuggestedPostPaid implements ServiceEvent
{
    public function __construct(public ?Message $post, public StarBalance|Money $amount) {}
}
