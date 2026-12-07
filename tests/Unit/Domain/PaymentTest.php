<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DeepLinkedInvoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePhoto;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderToken;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PaymentTest extends TestCase
{
    public function testStarsInvoice(): void
    {
        $invoice = StarsInvoice::create('Premium', 'One month of premium', 'premium-1', 250)
            ->withPhoto(new InvoicePhoto('https://example.com/premium.png', 512, 512));

        self::assertEquals(Stars::amount(250), $invoice->total());
        self::assertSame('XTR', $invoice->currency()->code);
        self::assertCount(1, $invoice->prices());
        self::assertSame('Premium', $invoice->prices()[0]->label);
        self::assertSame('premium-1', $invoice->payload()->value);
        self::assertSame(512, $invoice->photo()?->width);
    }

    public function testStarsInvoiceNeedsPositivePrice(): void
    {
        $this->expectException(InvalidArgumentException::class);

        StarsInvoice::create('Premium', 'Month', 'p', 0);
    }

    public function testProviderInvoice(): void
    {
        $invoice = ProviderInvoice::create(
            'provider-token',
            'T-shirt',
            'Black, size M',
            'order-42',
            new LabeledPrice('T-shirt', Money::of(1990, 'EUR')),
            new LabeledPrice('Discount', Money::of(-200, 'EUR')),
        )
            ->requestName()
            ->requestPhoneNumber(shareWithProvider: true)
            ->requestShippingAddress(flexiblePrice: true)
            ->withTips(Money::of(500, 'EUR'), Money::of(100, 'EUR'), Money::of(300, 'EUR'))
            ->withProviderData(['receipt' => ['items' => 1]]);

        self::assertEquals(Money::of(1790, 'EUR'), $invoice->total());
        self::assertTrue($invoice->contact->name);
        self::assertTrue($invoice->contact->sharePhoneNumberWithProvider);
        self::assertTrue($invoice->requestsShippingAddress);
        self::assertTrue($invoice->isFlexible);
        self::assertCount(2, $invoice->suggestedTips);
        self::assertSame('{"receipt":{"items":1}}', $invoice->providerData);
    }

    public function testProviderInvoiceRejectsStars(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('StarsInvoice');

        ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Stars::amount(5)));
    }

    public function testOneCurrencyPerInvoice(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::of(100, 'EUR')), new LabeledPrice('Tax', Money::of(10, 'USD')));
    }

    public function testTipsRules(): void
    {
        $invoice = ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::of(100, 'EUR')));

        $this->expectException(InvalidArgumentException::class);

        $invoice->withTips(Money::of(500, 'EUR'), Money::of(300, 'EUR'), Money::of(100, 'EUR'));
    }

    public function testAtMostFourSuggestedTips(): void
    {
        $invoice = ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::of(100, 'EUR')));

        $this->expectException(InvalidArgumentException::class);

        $invoice->withTips(Money::of(500, 'EUR'), Money::of(1, 'EUR'), Money::of(2, 'EUR'), Money::of(3, 'EUR'), Money::of(4, 'EUR'), Money::of(5, 'EUR'));
    }

    public function testTipAboveMaximum(): void
    {
        $invoice = ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::of(100, 'EUR')));

        $this->expectException(InvalidArgumentException::class);

        $invoice->withTips(Money::of(500, 'EUR'), Money::of(600, 'EUR'));
    }

    public function testTitleAndDescriptionLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        StarsInvoice::create(str_repeat('a', 33), 'D', 'p', 1);
    }

    public function testPayloadIsLimitedInBytes(): void
    {
        self::assertSame(128, strlen((new InvoicePayload(str_repeat('a', 128)))->value));

        $this->expectException(InvalidArgumentException::class);
        new InvoicePayload(str_repeat('ж', 65));
    }

    public function testProviderTokenIsHiddenInDumps(): void
    {
        self::assertStringNotContainsString('secret', print_r(new ProviderToken('secret-token'), true));
    }

    public function testShippingOptionNeedsTitle(): void
    {
        self::assertSame('express', (new ShippingOption('express', 'Express', new LabeledPrice('Delivery', Money::of(500, 'EUR'))))->id->value);

        $this->expectException(InvalidArgumentException::class);
        new ShippingOption('x', '', new LabeledPrice('Delivery', Money::of(500, 'EUR')));
    }

    public function testDeepLinkNeedsValidStartParameter(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeepLinkedInvoiceMessage(StarsInvoice::create('P', 'D', 'p', 1), 'with space');
    }
}
