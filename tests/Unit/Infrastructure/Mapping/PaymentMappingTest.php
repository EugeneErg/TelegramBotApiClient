<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\PayButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RemoveKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\InvoiceContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\PaymentRefunded;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\PaymentSucceeded;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DeepLinkedInvoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InvoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePhoto;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Update\PreCheckoutQueryReceived;
use EugeneErg\TelegramBotApiClient\Domain\Update\ShippingQueryReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PaymentMappingTest extends TestCase
{
    private const ADDRESS = ['country_code' => 'DE', 'state' => '', 'city' => 'Berlin', 'street_line1' => 'Unter den Linden 1', 'street_line2' => '', 'post_code' => '10117'];

    public function testInvoiceAndPaymentsInMessages(): void
    {
        $invoice = $this->content(['invoice' => ['title' => 'T-shirt', 'description' => 'Black', 'start_parameter' => 'shirt', 'currency' => 'EUR', 'total_amount' => 1990]]);
        self::assertInstanceOf(InvoiceContent::class, $invoice);
        self::assertEquals(Money::of(1990, 'EUR'), $invoice->total);

        $paid = $this->content(['successful_payment' => [
            'currency' => 'XTR', 'total_amount' => 250, 'invoice_payload' => 'premium-1',
            'is_recurring' => true, 'is_first_recurring' => true, 'subscription_expiration_date' => 1_702_592_000,
            'telegram_payment_charge_id' => 'tg-1', 'provider_payment_charge_id' => '',
            'order_info' => ['name' => 'Ivan', 'shipping_address' => self::ADDRESS],
        ]]);
        self::assertInstanceOf(PaymentSucceeded::class, $paid);
        self::assertTrue($paid->payment->isInStars());
        self::assertSame('premium-1', $paid->payment->payload->value);
        self::assertSame('tg-1', $paid->payment->telegramChargeId->value);
        self::assertNull($paid->payment->providerChargeId);
        self::assertTrue($paid->payment->subscription?->isFirstPayment);
        self::assertSame(1_702_592_000, $paid->payment->subscription->expiresAt->getTimestamp());
        self::assertSame('Berlin', $paid->payment->orderInfo?->shippingAddress?->city);

        $refunded = $this->content(['refunded_payment' => ['currency' => 'XTR', 'total_amount' => 250, 'invoice_payload' => 'premium-1', 'telegram_payment_charge_id' => 'tg-1']]);
        self::assertInstanceOf(PaymentRefunded::class, $refunded);
        self::assertNull($refunded->payment->providerChargeId);
    }

    public function testQueries(): void
    {
        $shipping = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'shipping_query' => [
            'id' => 'sq', 'from' => Fixtures::user(), 'invoice_payload' => 'order-42', 'shipping_address' => self::ADDRESS,
        ]], W\Update::class))->event;
        self::assertInstanceOf(ShippingQueryReceived::class, $shipping);
        self::assertSame('DE', $shipping->query->address->countryCode);

        $checkout = Mappers::updates()->update(Wire::hydrate(['update_id' => 2, 'pre_checkout_query' => [
            'id' => 'pc', 'from' => Fixtures::user(), 'currency' => 'EUR', 'total_amount' => 2490, 'invoice_payload' => 'order-42', 'shipping_option_id' => 'express',
        ]], W\Update::class))->event;
        self::assertInstanceOf(PreCheckoutQueryReceived::class, $checkout);
        self::assertEquals(Money::of(2490, 'EUR'), $checkout->query->total);
        self::assertSame('express', $checkout->query->shippingOptionId?->value);
    }

    public function testStarsInvoicePayload(): void
    {
        $invoice = StarsInvoice::create('Premium', 'One month', 'premium-1', 250)->withPhoto(new InvoicePhoto('https://example.com/p.png'));

        self::assertSame([
            'chat_id' => 1,
            'title' => 'Premium',
            'description' => 'One month',
            'payload' => 'premium-1',
            'provider_token' => '',
            'currency' => 'XTR',
            'prices' => [['label' => 'Premium', 'amount' => 250]],
            'photo_url' => 'https://example.com/p.png',
            'reply_markup' => ['inline_keyboard' => [[['text' => 'Pay ⭐250', 'pay' => true]]]],
        ], $this->payload(new InvoiceMessage($invoice), InlineKeyboard::singleButton(new PayButton('Pay ⭐250'))));
    }

    public function testProviderInvoicePayload(): void
    {
        $invoice = ProviderInvoice::create('provider-token', 'T-shirt', 'Black', 'order-42', new LabeledPrice('T-shirt', Money::of(1990, 'EUR')))
            ->requestEmail(shareWithProvider: true)
            ->requestShippingAddress(flexiblePrice: true)
            ->withTips(Money::of(500, 'EUR'), Money::of(100, 'EUR'));

        self::assertSame([
            'chat_id' => 1,
            'title' => 'T-shirt',
            'description' => 'Black',
            'payload' => 'order-42',
            'provider_token' => 'provider-token',
            'currency' => 'EUR',
            'prices' => [['label' => 'T-shirt', 'amount' => 1990]],
            'max_tip_amount' => 500,
            'suggested_tip_amounts' => [100],
            'start_parameter' => 'shirt',
            'need_email' => true,
            'need_shipping_address' => true,
            'send_email_to_provider' => true,
            'is_flexible' => true,
        ], $this->payload(new DeepLinkedInvoiceMessage($invoice, 'shirt')));
    }

    public function testProviderInvoiceAskingForNameAndPhone(): void
    {
        $invoice = ProviderInvoice::create('provider-token', 'T-shirt', 'Black', 'order-42', new LabeledPrice('T-shirt', Money::of(1990, 'EUR')))
            ->requestName()
            ->requestPhoneNumber(shareWithProvider: true);

        self::assertSame([
            'chat_id' => 1,
            'title' => 'T-shirt',
            'description' => 'Black',
            'payload' => 'order-42',
            'provider_token' => 'provider-token',
            'currency' => 'EUR',
            'prices' => [['label' => 'T-shirt', 'amount' => 1990]],
            'need_name' => true,
            'need_phone_number' => true,
            'send_phone_number_to_provider' => true,
        ], $this->payload(new InvoiceMessage($invoice)));
    }

    public function testInvoiceRejectsBusinessConnection(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->payload(new InvoiceMessage(StarsInvoice::create('P', 'D', 'p', 1)), null, new SendOptions(businessConnectionId: new BusinessConnectionId('bc')));
    }

    public function testInvoiceRejectsReplyKeyboards(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->payload(new InvoiceMessage(StarsInvoice::create('P', 'D', 'p', 1)), new RemoveKeyboard());
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function content(array $extra): object
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, $extra), W\Message::class))->content;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(InvoiceMessage|DeepLinkedInvoiceMessage $invoice, InlineKeyboard|RemoveKeyboard|null $markup = null, SendOptions $options = new SendOptions()): array
    {
        return (new Normalizer(Wire::schema()))->normalizeMethod(Mappers::sendMethods()->send($invoice, new ChatId(1), $markup, $options), null);
    }
}
