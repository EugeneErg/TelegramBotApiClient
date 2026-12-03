<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment;

enum SubscriptionState: string
{
    /** the user canceled the subscription */
    case Canceled = 'canceled';
    /** the user re-enabled a canceled subscription */
    case Active = 'active';
    /** the payment for the subscription failed */
    case Failed = 'failed';
}
