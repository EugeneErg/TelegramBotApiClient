<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Group;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Invite\NewInviteLink;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\BannedMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermission;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermissions;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\LeftMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\MembershipChange;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\RegularMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\RestrictedMember;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ChatTest extends TestCase
{
    public function testPermissionsAreASet(): void
    {
        $permissions = ChatPermissions::of(ChatPermission::SendPhotos, ChatPermission::SendMessages, ChatPermission::SendPhotos);

        self::assertSame([ChatPermission::SendMessages, ChatPermission::SendPhotos], $permissions->granted);
        self::assertTrue($permissions->allows(ChatPermission::SendMessages));
        self::assertFalse($permissions->allows(ChatPermission::SendPolls));
        self::assertSame([ChatPermission::SendMessages], $permissions->without(ChatPermission::SendPhotos)->granted);
        self::assertTrue($permissions->with(ChatPermission::SendPolls)->allows(ChatPermission::SendPolls));
        self::assertSame([], ChatPermissions::none()->granted);
        self::assertSame(ChatPermission::cases(), ChatPermissions::all()->granted);
    }

    public function testAdministratorRights(): void
    {
        $rights = AdministratorRights::of(AdminRight::DeleteMessages)->anonymously();

        self::assertTrue($rights->anonymous);
        self::assertTrue($rights->with(AdminRight::PinMessages)->anonymous);
        self::assertTrue($rights->allows(AdminRight::DeleteMessages));
        self::assertFalse($rights->isEmpty());
        self::assertTrue(AdministratorRights::none()->isEmpty());
        self::assertFalse(AdministratorRights::none()->anonymously()->isEmpty());
    }

    public function testMembershipChange(): void
    {
        $user = new User(new UserId(1), 'Ann');
        $change = static fn(ChatMember $old, ChatMember $new): MembershipChange => new MembershipChange(new Group(new ChatId(-1), 'G'), $user, new DateTimeImmutable(), $old, $new);

        self::assertTrue($change(new LeftMember($user), new RegularMember($user))->joined());
        self::assertTrue($change(new RegularMember($user), new BannedMember($user))->left());
        self::assertFalse($change(new RegularMember($user), new RestrictedMember($user, ChatPermissions::none(), true))->left());
        self::assertTrue($change(new RestrictedMember($user, ChatPermissions::none(), false), new RestrictedMember($user, ChatPermissions::none(), true))->joined());
    }

    public function testInviteLinkLimits(): void
    {
        self::assertTrue(NewInviteLink::requiringApproval('Team')->requiresApproval);
        self::assertSame(10, NewInviteLink::direct(memberLimit: 10)->memberLimit);

        $this->expectException(InvalidArgumentException::class);
        NewInviteLink::direct(memberLimit: 100000);
    }

    public function testInviteLinkNameLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        NewInviteLink::direct(str_repeat('я', 33));
    }
}
