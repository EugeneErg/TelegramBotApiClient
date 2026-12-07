<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Payment\Currency;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testAmountInSmallestUnits(): void
    {
        $price = Money::of(1990, 'EUR');

        self::assertSame(1990, $price->amount);
        self::assertSame('EUR', $price->currency->code);
        self::assertSame('EUR', (string) $price->currency);
        self::assertEquals($price, Money::of(1990, new Currency('EUR')));
    }

    public function testComparison(): void
    {
        $price = Money::of(100, 'EUR');

        self::assertTrue($price->equals(Money::of(100, 'EUR')));
        self::assertFalse($price->equals(Money::of(101, 'EUR')));
        self::assertFalse($price->equals(Money::of(100, 'USD')));
        self::assertTrue($price->greaterThan(Money::of(99, 'EUR')));
        self::assertFalse($price->greaterThan(Money::of(100, 'EUR')));
        self::assertTrue($price->isPositive());
        self::assertFalse(Money::of(0, 'EUR')->isPositive());
        self::assertTrue(Money::of(130, 'EUR')->equals($price->add(Money::of(30, 'EUR'))));
    }

    public function testDifferentCurrenciesDoNotMix(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot combine EUR with USD.');

        Money::of(1, 'EUR')->add(Money::of(1, 'USD'));
    }

    public function testDifferentCurrenciesDoNotCompare(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of(1, 'EUR')->greaterThan(Money::of(1, 'USD'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'lower case' => ['eur'];
        yield 'too short' => ['EU'];
        yield 'too long' => ['EURO'];
        yield 'empty' => [''];
        yield 'trailing newline' => ["EUR\n"];
    }

    #[DataProvider('invalidCodes')]
    public function testCurrencyIsThreeCapitalLetters(string $code): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Currency($code);
    }
}
