<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Member;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatPermission;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class ChatMappingTest extends TestCase
{
    private const GROUP = ['id' => -100, 'type' => 'supergroup', 'title' => 'G'];

    public function testMembers(): void
    {
        $owner = $this->member(['status' => 'creator', 'is_anonymous' => true, 'custom_title' => 'Boss']);
        self::assertInstanceOf(Member\Owner::class, $owner);
        self::assertTrue($owner->isAnonymous);
        self::assertSame('Boss', $owner->customTitle);

        $admin = $this->member(self::admin(['can_delete_messages' => true, 'can_pin_messages' => true, 'is_anonymous' => true]));
        self::assertInstanceOf(Member\Administrator::class, $admin);
        self::assertSame([AdminRight::DeleteMessages, AdminRight::PinMessages], $admin->rights->granted);
        self::assertTrue($admin->rights->anonymous);
        self::assertTrue($admin->canBeEdited);

        $member = $this->member(['status' => 'member', 'until_date' => 1700000000, 'tag' => 'vip']);
        self::assertInstanceOf(Member\RegularMember::class, $member);
        self::assertSame(1700000000, $member->subscriptionExpiresAt?->getTimestamp());
        self::assertSame('vip', $member->tag);

        $restricted = $this->member(self::restricted(['can_send_messages' => true, 'until_date' => 0, 'is_member' => true]));
        self::assertInstanceOf(Member\RestrictedMember::class, $restricted);
        self::assertSame([ChatPermission::SendMessages], $restricted->permissions->granted);
        self::assertNull($restricted->until);
        self::assertTrue($restricted->isPresent());

        self::assertInstanceOf(Member\LeftMember::class, $this->member(['status' => 'left']));

        $banned = $this->member(['status' => 'kicked', 'until_date' => 1700000000]);
        self::assertInstanceOf(Member\BannedMember::class, $banned);
        self::assertSame(1700000000, $banned->until?->getTimestamp());
    }

    public function testMembershipUpdates(): void
    {
        $change = [
            'chat' => self::GROUP, 'from' => Fixtures::user(), 'date' => 1700000000,
            'old_chat_member' => ['status' => 'left', 'user' => Fixtures::user()],
            'new_chat_member' => ['status' => 'member', 'user' => Fixtures::user()],
            'invite_link' => self::link(['subscription_period' => 2592000, 'subscription_price' => 50]),
            'via_join_request' => true,
        ];

        $mine = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'my_chat_member' => $change], W\Update::class));
        self::assertInstanceOf(Update\BotMembershipChanged::class, $mine->event);

        $other = Mappers::updates()->update(Wire::hydrate(['update_id' => 2, 'chat_member' => $change], W\Update::class));
        self::assertInstanceOf(Update\MembershipChanged::class, $other->event);
        self::assertTrue($other->event->change->joined());
        self::assertTrue($other->event->change->viaJoinRequest);
        self::assertSame(30 * 86400, $other->event->change->inviteLink?->subscription?->period->seconds);
        self::assertSame('50', $other->event->change->inviteLink->subscription->price->getAmount());
        self::assertSame('XTR', $other->event->change->inviteLink->subscription->price->getCurrency()->getCode());
    }

    public function testJoinRequest(): void
    {
        $update = Mappers::updates()->update(Wire::hydrate(['update_id' => 1, 'chat_join_request' => [
            'chat' => self::GROUP, 'from' => Fixtures::user(), 'user_chat_id' => 42, 'date' => 1700000000, 'bio' => 'Hi',
        ]], W\Update::class));

        self::assertInstanceOf(Update\JoinRequestReceived::class, $update->event);
        self::assertSame(42, $update->event->request->userChat->value);
        self::assertSame('Hi', $update->event->request->bio);
        self::assertInstanceOf(Supergroup::class, $update->event->request->chat);
    }

    public function testChatInfo(): void
    {
        $info = Mappers::graph()->chats()->info(Wire::hydrate([
            ...self::GROUP,
            'username' => 'group', 'is_forum' => true,
            'accent_color_id' => 1, 'max_reaction_count' => 11,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => true, 'unique_gifts' => true, 'premium_subscription' => true, 'gifts_from_channels' => true],
            'photo' => ['small_file_id' => 's', 'small_file_unique_id' => 'su', 'big_file_id' => 'b', 'big_file_unique_id' => 'bu'],
            'description' => 'About', 'invite_link' => 'https://t.me/+abc',
            'permissions' => ['can_send_messages' => true, 'can_send_polls' => false],
            'slow_mode_delay' => 30, 'has_protected_content' => true, 'linked_chat_id' => -200,
            'location' => ['location' => ['latitude' => 1.5, 'longitude' => 2.5], 'address' => 'Main st'],
            'active_usernames' => ['group', 'group_alias'],
            'pinned_message' => Fixtures::message(5, ['text' => 'Rules']),
        ], W\ChatFullInfo::class));

        self::assertInstanceOf(Supergroup::class, $info->chat);
        self::assertTrue($info->chat->isForum);
        self::assertSame(11, $info->maxReactionCount);
        self::assertSame('b', $info->photo?->big->value);
        self::assertSame('About', $info->description);
        self::assertSame('https://t.me/+abc', $info->primaryInviteLink);
        self::assertSame([ChatPermission::SendMessages], $info->permissions?->granted);
        self::assertSame(30, $info->slowModeDelay?->seconds);
        self::assertTrue($info->protectedContent);
        self::assertSame(-200, $info->linkedChat?->value);
        self::assertSame('Main st', $info->location?->address);
        self::assertCount(2, $info->activeUsernames);
        self::assertSame(5, $info->pinnedMessage?->id->value);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function member(array $data): Member\ChatMember
    {
        return Mappers::graph()->chats()->member(Wire::hydrate(['user' => Fixtures::user(), ...$data], W\ChatMember::class));
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function admin(array $overrides): array
    {
        $rights = ['can_be_edited', 'is_anonymous', 'can_manage_chat', 'can_delete_messages', 'can_manage_video_chats', 'can_restrict_members', 'can_promote_members',
            'can_change_info', 'can_invite_users', 'can_post_stories', 'can_edit_stories', 'can_delete_stories', 'can_send_welcome_messages'];

        return ['status' => 'administrator', ...array_fill_keys($rights, false), 'can_be_edited' => true, ...$overrides];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function restricted(array $overrides): array
    {
        $permissions = ['can_send_messages', 'can_send_audios', 'can_send_documents', 'can_send_photos', 'can_send_videos', 'can_send_video_notes', 'can_send_voice_notes',
            'can_send_polls', 'can_send_other_messages', 'can_add_web_page_previews', 'can_react_to_messages', 'can_edit_tag', 'can_change_info', 'can_invite_users',
            'can_pin_messages', 'can_manage_topics'];

        return ['status' => 'restricted', ...array_fill_keys($permissions, false), ...$overrides];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function link(array $overrides = []): array
    {
        return ['invite_link' => 'https://t.me/+x', 'creator' => Fixtures::user(), 'creates_join_request' => false, 'is_primary' => false, 'is_revoked' => false, ...$overrides];
    }
}
