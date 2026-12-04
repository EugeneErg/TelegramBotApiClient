<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * Approving a suggested post failed: the author could not pay $price. $post is the suggested post, when Telegram includes it.
 */
final readonly class SuggestedPostApprovalFailed implements ServiceEvent
{
    public function __construct(public ?Message $post, public Money $price) {}
}
