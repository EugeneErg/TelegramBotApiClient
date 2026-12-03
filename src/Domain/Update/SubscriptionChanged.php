<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Payment\SubscriptionState;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user's paid subscription to the bot changed: canceled, re-enabled or failed to renew.
 */
final readonly class SubscriptionChanged implements UpdateEvent
{
    /**
     * @param ?SubscriptionState $state null for a state unknown to the library
     */
    public function __construct(public User $user, public InvoicePayload $payload, public ?SubscriptionState $state) {}
}
