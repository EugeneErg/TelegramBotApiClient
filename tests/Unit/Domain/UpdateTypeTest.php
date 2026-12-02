<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Enum\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Type\CallbackQuery;
use EugeneErg\TelegramBotApiClient\Domain\Type\Update;
use EugeneErg\TelegramBotApiClient\Domain\Type\User;
use PHPUnit\Framework\TestCase;

final class UpdateTypeTest extends TestCase
{
    public function testDetectsKindOfUpdate(): void
    {
        $update = new Update(
            updateId: 1,
            callbackQuery: new CallbackQuery('id', new User(1, false, 'Ivan'), 'instance'),
        );

        self::assertSame(UpdateType::CallbackQuery, UpdateType::of($update));
        self::assertSame('callback_query', UpdateType::CallbackQuery->value);
    }

    public function testUnknownKind(): void
    {
        self::assertNull(UpdateType::of(new Update(1)));
    }
}
