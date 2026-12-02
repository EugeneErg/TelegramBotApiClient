<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Group;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermission;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\Owner;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ChatActionsTest extends TestCase
{
    public function testBansKicksAndUnbans(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $chat = Gateways::bot($client)->chat(new Group(new ChatId(-1), 'G'));
        $until = new DateTimeImmutable('@1700000000');

        $chat->ban(new User(new UserId(7), 'Ann'), $until);
        $chat->ban(7, keepMessages: true);
        $chat->kick(7);
        $chat->unban(new UserId(7));

        self::assertEquals([
            new M\BanChatMember(-1, 7, 1700000000, true),
            new M\BanChatMember(-1, 7),
            new M\UnbanChatMember(-1, 7),
            new M\UnbanChatMember(-1, 7, true),
        ], $client->calls);
    }

    public function testPermissionsAreSentExplicitlyAndIndependently(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);

        Gateways::bot($client)->chat(-1)->restrict(7, ChatPermissions::of(ChatPermission::SendMessages));

        $call = $client->lastCall();
        self::assertInstanceOf(M\RestrictChatMember::class, $call);
        self::assertTrue($call->useIndependentChatPermissions);
        self::assertTrue($call->permissions->canSendMessages);
        self::assertFalse($call->permissions->canSendPhotos);
        self::assertFalse($call->permissions->canAddWebPagePreviews);
        self::assertNull($call->untilDate);
    }

    public function testPromotesAndDemotes(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $chat = Gateways::bot($client)->chat(-1);

        $chat->promote(7, AdministratorRights::of(AdminRight::DeleteMessages)->anonymously());
        $chat->demote(7);

        [$promote, $demote] = $client->calls;
        self::assertInstanceOf(M\PromoteChatMember::class, $promote);
        self::assertTrue($promote->isAnonymous);
        self::assertTrue($promote->canDeleteMessages);
        self::assertFalse($promote->canPinMessages);
        self::assertInstanceOf(M\PromoteChatMember::class, $demote);
        self::assertFalse($demote->canDeleteMessages);
        self::assertFalse($demote->canManageChat);
    }

    public function testPromotingWithoutRightsIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->chat(-1)->promote(7, AdministratorRights::none());
    }

    public function testInviteLinks(): void
    {
        $link = ['invite_link' => 'https://t.me/+x', 'creator' => Fixtures::user(), 'creates_join_request' => true, 'is_primary' => false, 'is_revoked' => false];
        $client = new FakeRawClient(static fn(): W\ChatInviteLink => Wire::hydrate($link, W\ChatInviteLink::class));
        $chat = Gateways::bot($client)->chat(-1);

        $created = $chat->createInviteLink(NewInviteLink::requiringApproval('Team'));
        $chat->editInviteLink($created, NewInviteLink::direct(memberLimit: 5));
        $chat->createSubscriptionInviteLink(100);

        self::assertSame('https://t.me/+x', (string) $created);
        self::assertTrue($created->createsJoinRequest);
        self::assertEquals([
            new M\CreateChatInviteLink(-1, 'Team', createsJoinRequest: true),
            new M\EditChatInviteLink(-1, 'https://t.me/+x', memberLimit: 5, createsJoinRequest: false),
            new M\CreateChatSubscriptionInviteLink(-1, 2592000, 100),
        ], $client->calls);
    }

    public function testAdministrators(): void
    {
        $client = new FakeRawClient(static fn(): array => [Wire::hydrate(['status' => 'creator', 'user' => Fixtures::user(), 'is_anonymous' => false], W\ChatMember::class)]);

        $admins = Gateways::bot($client)->chat(-1)->administrators();

        self::assertInstanceOf(Owner::class, $admins[0]);
        self::assertEquals(new M\GetChatAdministrators(-1), $client->lastCall());
    }

    public function testValidatesTexts(): void
    {
        $chat = Gateways::bot(new FakeRawClient(static fn(): bool => true))->chat(-1);

        foreach ([
            static fn() => $chat->setTitle(''),
            static fn() => $chat->setTitle(str_repeat('a', 129)),
            static fn() => $chat->setDescription(str_repeat('a', 256)),
            static fn() => $chat->setAdministratorTitle(7, str_repeat('a', 17)),
            static fn() => $chat->createSubscriptionInviteLink(0),
        ] as $call) {
            try {
                $call();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
