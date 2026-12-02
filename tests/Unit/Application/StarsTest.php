<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\ChatPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\FragmentPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\OtherPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\TelegramApiPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\UserPartner;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\UserTransactionKind;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\WithdrawalStatus;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StarsTest extends TestCase
{
    public function testBalance(): void
    {
        $balance = Gateways::bot(new FakeRawClient(static fn(): W\StarAmount => new W\StarAmount(-1, -500)))->stars()->balance();

        self::assertSame(-1, $balance->stars);
        self::assertSame(-500, $balance->nanostars);
    }

    public function testTransactions(): void
    {
        $client = new FakeRawClient(static fn(): W\StarTransactions => Wire::hydrate(['transactions' => [
            ['id' => 't1', 'amount' => 250, 'date' => 1700000000, 'source' => ['type' => 'user', 'transaction_type' => 'invoice_payment', 'user' => Fixtures::user(), 'invoice_payload' => 'order-1', 'subscription_period' => 2592000]],
            ['id' => 't2', 'amount' => 100, 'date' => 1700000000, 'receiver' => ['type' => 'fragment', 'withdrawal_state' => ['type' => 'succeeded', 'date' => 1700000100, 'url' => 'https://fragment.com/tx/1']]],
            ['id' => 't3', 'amount' => 5, 'date' => 1700000000, 'receiver' => ['type' => 'telegram_api', 'request_count' => 5000]],
            ['id' => 't4', 'amount' => 1, 'date' => 1700000000, 'source' => ['type' => 'chat', 'chat' => ['id' => -1, 'type' => 'channel', 'title' => 'C']]],
            ['id' => 't5', 'amount' => 1, 'date' => 1700000000, 'source' => ['type' => 'other']],
        ]], W\StarTransactions::class));

        [$payment, $withdrawal, $broadcast, $chat, $other] = Gateways::bot($client)->stars()->transactions(10, 5);

        self::assertTrue($payment->isIncoming());
        self::assertInstanceOf(UserPartner::class, $payment->source);
        self::assertSame(UserTransactionKind::InvoicePayment, $payment->source->kind);
        self::assertSame('order-1', $payment->source->payload?->value);
        self::assertSame(2592000, $payment->source->subscriptionPeriod?->seconds);
        self::assertFalse($withdrawal->isIncoming());
        self::assertInstanceOf(FragmentPartner::class, $withdrawal->receiver);
        self::assertSame(WithdrawalStatus::Succeeded, $withdrawal->receiver->status);
        self::assertInstanceOf(TelegramApiPartner::class, $broadcast->receiver);
        self::assertInstanceOf(ChatPartner::class, $chat->source);
        self::assertInstanceOf(OtherPartner::class, $other->source);
        self::assertEquals(new M\GetStarTransactions(10, 5), $client->lastCall());
    }

    public function testSubscriptions(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $stars = Gateways::bot($client)->stars();

        $stars->cancelSubscription(7, new TelegramPaymentChargeId('c1'));
        $stars->allowSubscriptionRenewal(7, new TelegramPaymentChargeId('c1'));

        self::assertEquals([new M\EditUserStarSubscription(7, 'c1', true), new M\EditUserStarSubscription(7, 'c1', false)], $client->calls);
    }

    public function testPageLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->stars()->transactions(limit: 101);
    }
}
