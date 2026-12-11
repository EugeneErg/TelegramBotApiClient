<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\PreCheckoutQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\SuccessfulPayment;
use EugeneErg\TelegramBotApiClient\Domain\Payment\TelegramPaymentChargeId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PaymentBotTest extends TestCase
{
    public function testAnswersQueries(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);

        $bot->answerShippingQuery(new ShippingQueryId('sq'), new ShippingOption('express', 'Express', new LabeledPrice('Delivery', Money::of(500, 'EUR'))));
        $bot->declineShippingQuery(new ShippingQueryId('sq'), 'We do not ship there');
        $bot->approveCheckout(new PreCheckoutQueryId('pc'));
        $bot->declineCheckout(new PreCheckoutQueryId('pc'), 'Out of stock');

        self::assertEquals([
            new M\AnswerShippingQuery('sq', true, [new W\ShippingOption('express', 'Express', [new W\LabeledPrice('Delivery', 500)])]),
            new M\AnswerShippingQuery('sq', false, errorMessage: 'We do not ship there'),
            new M\AnswerPreCheckoutQuery('pc', true),
            new M\AnswerPreCheckoutQuery('pc', false, 'Out of stock'),
        ], $client->calls);
    }

    public function testRejectionNeedsReason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient(static fn(): bool => true))->declineCheckout(new PreCheckoutQueryId('pc'), ' ');
    }

    public function testRefundsPayment(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $payment = new SuccessfulPayment(Stars::amount(250), new InvoicePayload('p'), new TelegramPaymentChargeId('tg-1'), new ProviderPaymentChargeId('x'));

        Gateways::bot($client)->refundStarPayment(42, $payment);

        self::assertEquals(new M\RefundStarPayment(42, 'tg-1'), $client->lastCall());
    }

    public function testInvoiceLinks(): void
    {
        $client = new FakeRawClient(static fn(): string => 'https://t.me/$invoice');
        $bot = Gateways::bot($client);

        $link = $bot->createInvoiceLink(ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::of(100, 'EUR'))));
        $subscription = $bot->createSubscriptionLink(StarsInvoice::create('Club', 'Monthly', 'club', 100), new BusinessConnectionId('bc'));

        self::assertSame('https://t.me/$invoice', $link->value);
        self::assertSame('https://t.me/$invoice', $subscription->value);
        $call = $client->lastCall();
        self::assertInstanceOf(M\CreateInvoiceLink::class, $call);
        self::assertSame(2592000, $call->subscriptionPeriod);
        self::assertSame('bc', $call->businessConnectionId);
        self::assertSame('', $call->providerToken);
    }
}
