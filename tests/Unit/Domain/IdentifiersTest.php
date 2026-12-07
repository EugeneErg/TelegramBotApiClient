<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use PHPUnit\Framework\TestCase;

/**
 * Methods take a user or a chat in any form the API accepts; each form resolves to the same identifier.
 */
final class IdentifiersTest extends TestCase
{
    public function testUserInAnyForm(): void
    {
        $id = new UserId(7);

        self::assertEquals($id, UserId::of(7));
        self::assertSame($id, UserId::of($id));
        self::assertSame($id, UserId::of(new User($id, 'Ann')));
    }

    public function testChatInAnyForm(): void
    {
        $id = new ChatId(-100);
        $username = new ChatUsername('@news');

        self::assertEquals($id, ChatId::of(-100));
        self::assertSame($id, ChatId::of($id));
        self::assertSame($id, ChatId::of(new Supergroup($id, 'Group')));

        self::assertEquals($id, ChatId::reference(-100));
        self::assertSame($id, ChatId::reference($id));
        self::assertSame($username, ChatId::reference($username));
        self::assertSame($id, ChatId::reference(new Supergroup($id, 'Group')));
    }

    public function testPrivateChatHasTheUsersId(): void
    {
        $id = new ChatId(7);

        self::assertEquals($id, ChatId::privateWith(new User(new UserId(7), 'Ann')));
        self::assertSame($id, ChatId::privateWith(new PrivateChat($id, 'Ann')));
        self::assertSame($id, ChatId::privateWith($id));
        self::assertEquals($id, ChatId::privateWith(7));
    }
}
