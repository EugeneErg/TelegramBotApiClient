<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;

/**
 * Suggest the message as a post to the channel whose direct messages chat it is sent to:
 *
 *     $options = (new SendOptions())->inDirectMessagesTopic($topic)->suggestingPost(new SuggestedPost(Stars::amount(50)));
 *
 * Sent as a reply to another suggested post, it declines that post.
 */
final readonly class SuggestedPost
{
    public ?Money $price;

    /**
     * @param ?Money $price 5-100000 Stars (Stars::amount()) or 0.01-10000 TON (Ton::nanotons()); null for an unpaid post
     * @param ?DateTimeImmutable $publishAt 5 minutes to 30 days ahead; null leaves the date to whoever approves the post
     */
    public function __construct(?Money $price = null, public ?DateTimeImmutable $publishAt = null)
    {
        $this->price = $price === null ? null : SuggestedPostPrice::check($price);
    }
}
