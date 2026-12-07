<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\StarGateway;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\StarMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

/**
 * @internal
 */
final readonly class StarAdapter implements StarGateway
{
    public function __construct(
        private RawClientInterface $client,
        private StarMapper $stars,
    ) {}

    public function balance(): StarBalance
    {
        return $this->stars->balance($this->client->call(new M\GetMyStarBalance()));
    }

    public function transactions(int $offset, int $limit): array
    {
        return array_map($this->stars->transaction(...), $this->client->call(new M\GetStarTransactions($offset === 0 ? null : $offset, $limit))->transactions);
    }

    public function setSubscriptionCanceled(UserId $user, TelegramPaymentChargeId $subscription, bool $canceled): void
    {
        $this->client->call(new M\EditUserStarSubscription($user->value, $subscription->value, $canceled));
    }
}
