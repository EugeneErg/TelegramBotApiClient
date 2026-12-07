<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction\UserPartner;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

/**
 * An amount that comes without nanostars is whole stars, wherever it comes from.
 */
final class StarAmountsTest extends TestCase
{
    public function testBalancesAreWholeStars(): void
    {
        $fake = (new FakeTelegram())
            ->willReturn('getMyStarBalance', ['amount' => 5])
            ->willReturn('getBusinessAccountStarBalance', ['amount' => 7]);
        $bot = $fake->telegram()->bot();

        self::assertEquals(new StarBalance(5), $bot->stars()->balance());
        self::assertEquals(new StarBalance(7), $bot->business(new BusinessConnectionId('bc'))->starBalance());
    }

    public function testTransactionAmountsAreWholeStars(): void
    {
        $stars = Mappers::graph()->stars();
        $transaction = $stars->transaction(Wire::hydrate(['id' => 't', 'amount' => 3, 'date' => 1_700_000_000], W\StarTransaction::class));
        $partner = $stars->partner(Wire::hydrate([
            'type' => 'user',
            'transaction_type' => 'invoice_payment',
            'user' => Fixtures::user(),
            'affiliate' => ['commission_per_mille' => 100, 'amount' => 2],
        ], W\TransactionPartner::class));

        self::assertEquals(new StarBalance(3), $transaction->amount);
        self::assertInstanceOf(UserPartner::class, $partner);
        self::assertEquals(new StarBalance(2), $partner->affiliate?->amount);
    }
}
