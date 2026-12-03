<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost;

enum SuggestedPostRefundReason: string
{
    /** deleted within 24 hours of publication, or removed from scheduled messages unpublished */
    case PostDeleted = 'post_deleted';
    /** the payer refunded the payment */
    case PaymentRefunded = 'payment_refunded';
}
