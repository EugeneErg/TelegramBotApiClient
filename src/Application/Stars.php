<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Application;

use EugeneErg\TelegramBotApiClient\Application\Port\StarGateway;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\SuccessfulPayment;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\StarTransaction;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;

/**
 * The bot's Telegram Stars: $bot->stars()->balance(). Refunds are Bot::refundStarPayment().
 */
final readonly class Stars
{
    /**
     * @internal created by Telegram; use Telegram::bot() and the methods that return this object
     */
    public function __construct(private StarGateway $stars) {}

    /**
     * @throws TelegramExceptionInterface
     */
    public function balance(): StarBalance
    {
        return $this->stars->balance();
    }

    /**
     * Transactions from the newest; pass the number already read as the offset for the next page.
     *
     * @param int $limit 1-100
     *
     * @throws TelegramExceptionInterface
     *
     * @return list<StarTransaction>
     */
    public function transactions(int $offset = 0, int $limit = 100): array
    {
        if ($offset < 0 || $limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('Transactions are read 1-100 at a time from a non-negative offset.');
        }

        return $this->stars->transactions($offset, $limit);
    }

    /**
     * Stops renewing a user's subscription; it stays active until the end of the paid period.
     *
     * @param SuccessfulPayment|TelegramPaymentChargeId $subscription the payment that started the subscription
     *
     * @throws TelegramExceptionInterface
     */
    public function cancelSubscription(User|UserId|int $user, SuccessfulPayment|TelegramPaymentChargeId $subscription): void
    {
        $this->stars->setSubscriptionCanceled(self::user($user), self::charge($subscription), true);
    }

    /**
     * Lets the user re-enable a subscription the bot canceled.
     *
     * @throws TelegramExceptionInterface
     */
    public function allowSubscriptionRenewal(User|UserId|int $user, SuccessfulPayment|TelegramPaymentChargeId $subscription): void
    {
        $this->stars->setSubscriptionCanceled(self::user($user), self::charge($subscription), false);
    }

    private static function user(User|UserId|int $user): UserId
    {
        return match (true) {
            $user instanceof User => $user->id,
            is_int($user) => new UserId($user),
            default => $user,
        };
    }

    private static function charge(SuccessfulPayment|TelegramPaymentChargeId $payment): TelegramPaymentChargeId
    {
        return $payment instanceof SuccessfulPayment ? $payment->telegramChargeId : $payment;
    }
}
