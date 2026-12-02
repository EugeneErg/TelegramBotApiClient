<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class ServiceEventMappingTest extends TestCase
{
    public function testForumTopicEvents(): void
    {
        $created = $this->content(['forum_topic_created' => ['name' => 'News', 'icon_color' => 0x6FB9F0, 'icon_custom_emoji_id' => 'e1']]);
        self::assertInstanceOf(Service\TopicCreated::class, $created);
        self::assertSame(TopicIconColor::Blue, $created->color);
        self::assertSame('e1', $created->icon?->value);

        $renamed = $this->content(['forum_topic_edited' => ['name' => 'Updates']]);
        self::assertInstanceOf(Service\TopicEdited::class, $renamed);
        self::assertSame('Updates', $renamed->newName);
        self::assertFalse($renamed->iconChanged);

        $iconRemoved = $this->content(['forum_topic_edited' => ['icon_custom_emoji_id' => '']]);
        self::assertInstanceOf(Service\TopicEdited::class, $iconRemoved);
        self::assertTrue($iconRemoved->iconChanged);
        self::assertNull($iconRemoved->newIcon);

        self::assertInstanceOf(Service\TopicClosed::class, $this->content(['forum_topic_closed' => []]));
        self::assertInstanceOf(Service\TopicReopened::class, $this->content(['forum_topic_reopened' => []]));
        self::assertInstanceOf(Service\GeneralTopicHidden::class, $this->content(['general_forum_topic_hidden' => []]));
        self::assertInstanceOf(Service\GeneralTopicUnhidden::class, $this->content(['general_forum_topic_unhidden' => []]));
    }

    public function testChatEvents(): void
    {
        $timer = $this->content(['message_auto_delete_timer_changed' => ['message_auto_delete_time' => 86400]]);
        self::assertInstanceOf(Service\AutoDeleteTimerChanged::class, $timer);
        self::assertSame(86400, $timer->time?->seconds);

        $off = $this->content(['message_auto_delete_timer_changed' => ['message_auto_delete_time' => 0]]);
        self::assertInstanceOf(Service\AutoDeleteTimerChanged::class, $off);
        self::assertNull($off->time);

        $boost = $this->content(['boost_added' => ['boost_count' => 2]]);
        self::assertInstanceOf(Service\BoostAdded::class, $boost);
        self::assertSame(2, $boost->count);

        $alert = $this->content(['proximity_alert_triggered' => ['traveler' => Fixtures::user(1), 'watcher' => Fixtures::user(2), 'distance' => 50]]);
        self::assertInstanceOf(Service\ProximityAlertTriggered::class, $alert);
        self::assertSame(2, $alert->watcher->id->value);

        $owner = $this->content(['chat_owner_changed' => ['new_owner' => Fixtures::user(9)]]);
        self::assertInstanceOf(Service\ChatOwnerChanged::class, $owner);
        self::assertSame(9, $owner->newOwner->id->value);
        self::assertInstanceOf(Service\ChatOwnerLeft::class, $this->content(['chat_owner_left' => []]));
    }

    public function testVideoChats(): void
    {
        $scheduled = $this->content(['video_chat_scheduled' => ['start_date' => 1700000000]]);
        self::assertInstanceOf(Service\VideoChatScheduled::class, $scheduled);
        self::assertSame(1700000000, $scheduled->startsAt->getTimestamp());
        self::assertInstanceOf(Service\VideoChatStarted::class, $this->content(['video_chat_started' => []]));

        $ended = $this->content(['video_chat_ended' => ['duration' => 600]]);
        self::assertInstanceOf(Service\VideoChatEnded::class, $ended);
        self::assertSame(600, $ended->duration->seconds);

        $invited = $this->content(['video_chat_participants_invited' => ['users' => [Fixtures::user(3)]]]);
        self::assertInstanceOf(Service\VideoChatParticipantsInvited::class, $invited);
        self::assertCount(1, $invited->users);
    }

    public function testBotEvents(): void
    {
        $data = $this->content(['web_app_data' => ['data' => '{"x":1}', 'button_text' => 'Open']]);
        self::assertInstanceOf(Service\WebAppDataReceived::class, $data);
        self::assertSame('{"x":1}', $data->data);

        $access = $this->content(['write_access_allowed' => ['web_app_name' => 'shop']]);
        self::assertInstanceOf(Service\WriteAccessAllowed::class, $access);
        self::assertSame('shop', $access->webAppName);
        self::assertFalse($access->fromRequest);
    }

    public function testSharedUsersAndChats(): void
    {
        $users = $this->content(['users_shared' => ['request_id' => 1, 'users' => [
            ['user_id' => 7, 'first_name' => 'Ann', 'username' => 'ann_user'],
            ['user_id' => 8],
        ]]]);
        self::assertInstanceOf(Service\UsersShared::class, $users);
        self::assertSame(1, $users->requestId);
        self::assertSame('ann_user', $users->users[0]->username?->value);
        self::assertNull($users->users[1]->firstName);

        $chat = $this->content(['chat_shared' => ['request_id' => 2, 'chat_id' => -100, 'title' => 'G']]);
        self::assertInstanceOf(Service\ChatShared::class, $chat);
        self::assertSame(-100, $chat->chat->id->value);
        self::assertSame('G', $chat->chat->title);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function content(array $extra): MessageContent
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, $extra), W\Message::class))->content;
    }
}
