<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application\Port;

use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\StarTransaction;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;

/**
 * The bot's Telegram Stars.
 *
 * @throws TelegramExceptionInterface from every method
 *
 * @internal
 */
interface StarGateway
{
    public function balance(): StarBalance;

    /**
     * @return list<StarTransaction>
     */
    public function transactions(int $offset, int $limit): array;

    public function setSubscriptionCanceled(UserId $user, TelegramPaymentChargeId $subscription, bool $canceled): void;
}
