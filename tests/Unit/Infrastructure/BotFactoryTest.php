<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure;

use EugeneErg\TelegramBotApiClient\Infrastructure\BotFactory;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeHttpTransport;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BotFactoryTest extends TestCase
{
    public function testCreatesWorkingBot(): void
    {
        $transport = (new FakeHttpTransport())->willReturnJson(['ok' => true, 'result' => Fixtures::botInfo()]);

        $me = BotFactory::create(Fixtures::TOKEN, $transport, 'http://localhost:8081', true)->getMe();

        self::assertSame(123456, $me->id);
        self::assertSame('http://localhost:8081/bot' . Fixtures::TOKEN . '/test/getMe', $transport->lastRequest()->url);
    }

    public function testRejectsInvalidToken(): void
    {
        $this->expectException(InvalidArgumentException::class);

        BotFactory::create('not-a-token');
    }
}
