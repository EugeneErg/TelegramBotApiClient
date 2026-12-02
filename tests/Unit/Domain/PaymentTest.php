<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\DeepLinkedInvoiceMessage;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePhoto;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderToken;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarsInvoice;
use InvalidArgumentException;
use Money\Money;
use PHPUnit\Framework\TestCase;

final class PaymentTest extends TestCase
{
    public function testStarsInvoice(): void
    {
        $invoice = StarsInvoice::create('Premium', 'One month of premium', 'premium-1', 250)
            ->withPhoto(new InvoicePhoto('https://example.com/premium.png', 512, 512));

        self::assertEquals(Stars::amount(250), $invoice->total());
        self::assertSame('XTR', $invoice->currency()->getCode());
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
            new LabeledPrice('T-shirt', Money::EUR(1990)),
            new LabeledPrice('Discount', Money::EUR(-200)),
        )
            ->requestName()
            ->requestPhoneNumber(shareWithProvider: true)
            ->requestShippingAddress(flexiblePrice: true)
            ->withTips(Money::EUR(500), Money::EUR(100), Money::EUR(300))
            ->withProviderData(['receipt' => ['items' => 1]]);

        self::assertEquals(Money::EUR(1790), $invoice->total());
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

        ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::EUR(100)), new LabeledPrice('Tax', Money::USD(10)));
    }

    public function testTipsRules(): void
    {
        $invoice = ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::EUR(100)));

        $this->expectException(InvalidArgumentException::class);

        $invoice->withTips(Money::EUR(500), Money::EUR(300), Money::EUR(100));
    }

    public function testAtMostFourSuggestedTips(): void
    {
        $invoice = ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::EUR(100)));

        $this->expectException(InvalidArgumentException::class);

        $invoice->withTips(Money::EUR(500), Money::EUR(1), Money::EUR(2), Money::EUR(3), Money::EUR(4), Money::EUR(5));
    }

    public function testTipAboveMaximum(): void
    {
        $invoice = ProviderInvoice::create('token', 'T', 'D', 'p', new LabeledPrice('Item', Money::EUR(100)));

        $this->expectException(InvalidArgumentException::class);

        $invoice->withTips(Money::EUR(500), Money::EUR(600));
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
        self::assertSame('express', (new ShippingOption('express', 'Express', new LabeledPrice('Delivery', Money::EUR(500))))->id->value);

        $this->expectException(InvalidArgumentException::class);
        new ShippingOption('x', '', new LabeledPrice('Delivery', Money::EUR(500)));
    }

    public function testDeepLinkNeedsValidStartParameter(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeepLinkedInvoiceMessage(StarsInvoice::create('P', 'D', 'p', 1), 'with space');
    }
}
