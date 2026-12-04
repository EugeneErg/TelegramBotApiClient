<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Callback\GameRequest;
use EugeneErg\TelegramBotApiClient\Domain\Chat\PrivateChat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\PayButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UnsupportedButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UrlButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward;
use EugeneErg\TelegramBotApiClient\Domain\Message\InaccessibleMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\ChatSender;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class InboundMappingTest extends TestCase
{
    public function testTextMessageEnvelope(): void
    {
        $message = $this->message([
            'message_id' => 10,
            'message_thread_id' => 3,
            'is_topic_message' => true,
            'chat' => Fixtures::supergroup(),
            'text' => '/start 👍 hi',
            'entities' => [
                ['type' => 'bot_command', 'offset' => 0, 'length' => 6],
                ['type' => 'bold', 'offset' => 10, 'length' => 2],
                ['type' => 'text_link', 'offset' => 7, 'length' => 2, 'url' => 'https://example.com'],
                ['type' => 'sparkle', 'offset' => 0, 'length' => 1],
            ],
            'edit_date' => 1_700_000_100,
            'link_preview_options' => ['is_disabled' => true],
        ]);

        self::assertSame(10, $message->id->value);
        self::assertInstanceOf(Supergroup::class, $message->chat);
        self::assertTrue($message->chat->isForum);
        self::assertSame('team_chat', $message->chat->username?->value);
        self::assertSame(3, $message->threadId?->value);
        self::assertTrue($message->isTopicMessage);
        self::assertSame(1_700_000_000, $message->date->getTimestamp());
        self::assertTrue($message->isEdited());
        self::assertSame('Ivan', $message->author()?->firstName);

        $content = $message->content;
        self::assertInstanceOf(Content\Text::class, $content);
        self::assertSame('start', $message->command()?->name);
        self::assertSame('👍 hi', $message->command()->arguments);
        self::assertSame($content->text, $message->text());
        self::assertTrue($content->linkPreview?->disabled);
        [$command, $bold, $link, $unknown] = $content->text->entities;
        self::assertInstanceOf(Entity\BotCommand::class, $command);
        self::assertInstanceOf(Entity\Bold::class, $bold);
        self::assertSame('hi', $content->text->substring($bold));
        self::assertInstanceOf(Entity\TextLink::class, $link);
        self::assertSame('https://example.com', $link->url->value);
        self::assertInstanceOf(Entity\UnknownEntity::class, $unknown);
        self::assertSame('sparkle', $unknown->type);
    }

    public function testPhotoWithCaption(): void
    {
        $content = $this->message([
            'photo' => [Fixtures::photoSize('big', 800), Fixtures::photoSize('small', 90)],
            'caption' => 'Look',
            'caption_entities' => [['type' => 'italic', 'offset' => 0, 'length' => 4]],
            'has_media_spoiler' => true,
            'media_group_id' => 'album-1',
        ])->content;

        self::assertInstanceOf(Content\Photo::class, $content);
        self::assertSame('big', $content->sizes->largest()->file->id->value);
        self::assertSame(8000, $content->sizes->largest()->file->size);
        self::assertSame('Look', $content->caption?->value);
        self::assertInstanceOf(Entity\Italic::class, $content->caption->entities[0]);
        self::assertTrue($content->hasSpoiler);
    }

    public function testAnimationWinsOverItsBackwardCompatibleDocument(): void
    {
        $file = ['file_id' => 'gif', 'file_unique_id' => 'ugif', 'file_name' => 'cat.mp4', 'mime_type' => 'video/mp4'];
        $content = $this->message([
            'animation' => $file + ['width' => 320, 'height' => 240, 'duration' => 3],
            'document' => $file,
        ])->content;

        self::assertInstanceOf(Content\Animation::class, $content);
        self::assertSame(3, $content->animation->duration->seconds);
        self::assertSame('cat.mp4', $content->animation->file->name);
    }

    public function testVenueWinsOverItsLocation(): void
    {
        $location = ['latitude' => 55.75, 'longitude' => 37.62];
        $content = $this->message([
            'location' => $location,
            'venue' => ['location' => $location, 'title' => 'Cafe', 'address' => 'Street 1', 'foursquare_id' => 'fq', 'google_place_id' => 'gp', 'google_place_type' => 'cafe'],
        ])->content;

        self::assertInstanceOf(Content\Venue::class, $content);
        self::assertSame(55.75, $content->location->point->latitude);
        self::assertCount(2, $content->places);
        self::assertSame('cafe', $content->places[1]->type);
    }

    public function testMediaKinds(): void
    {
        $file = ['file_id' => 'f', 'file_unique_id' => 'u'];

        self::assertInstanceOf(Content\Video::class, $this->message(['video' => $file + ['width' => 1, 'height' => 1, 'duration' => 5, 'start_timestamp' => 2]])->content);
        self::assertInstanceOf(Content\Audio::class, $this->message(['audio' => $file + ['duration' => 5, 'performer' => 'Band']])->content);
        self::assertInstanceOf(Content\Document::class, $this->message(['document' => $file])->content);
        self::assertInstanceOf(Content\Voice::class, $this->message(['voice' => $file + ['duration' => 5]])->content);
        self::assertInstanceOf(Content\VideoNote::class, $this->message(['video_note' => $file + ['length' => 240, 'duration' => 5]])->content);
        self::assertInstanceOf(Content\Contact::class, $this->message(['contact' => ['phone_number' => '+1', 'first_name' => 'A', 'user_id' => 5]])->content);

        $sticker = $this->message(['sticker' => $file + ['type' => 'regular', 'width' => 512, 'height' => 512, 'is_animated' => false, 'is_video' => true, 'emoji' => '😀']])->content;
        self::assertInstanceOf(Content\Sticker::class, $sticker);
        self::assertSame('video', $sticker->sticker->format->value);

        $dice = $this->message(['dice' => ['emoji' => '🎯', 'value' => 6]])->content;
        self::assertInstanceOf(Content\Dice::class, $dice);
        self::assertSame(Content\DiceEmoji::Darts, $dice->emoji);

        $live = $this->message(['location' => ['latitude' => 1.5, 'longitude' => 2, 'live_period' => 900, 'heading' => 90]])->content;
        self::assertInstanceOf(Content\Location::class, $live);
        self::assertTrue($live->isLive());
        self::assertSame(2.0, $live->point->longitude);
    }

    public function testServiceEvents(): void
    {
        $joined = $this->message(['new_chat_members' => [Fixtures::user(1), Fixtures::user(2)]])->content;
        self::assertInstanceOf(Service\MembersJoined::class, $joined);
        self::assertCount(2, $joined->members);

        self::assertInstanceOf(Service\MemberLeft::class, $this->message(['left_chat_member' => Fixtures::user(3)])->content);
        self::assertInstanceOf(Service\TitleChanged::class, $this->message(['new_chat_title' => 'New'])->content);
        self::assertInstanceOf(Service\PhotoChanged::class, $this->message(['new_chat_photo' => [Fixtures::photoSize('p', 100)]])->content);
        self::assertInstanceOf(Service\ChatPhotoDeleted::class, $this->message(['delete_chat_photo' => true])->content);
        self::assertInstanceOf(Service\GroupCreated::class, $this->message(['group_chat_created' => true])->content);

        $migrated = $this->message(['migrate_to_chat_id' => -100777])->content;
        self::assertInstanceOf(Service\MigratedToSupergroup::class, $migrated);
        self::assertSame(-100777, $migrated->supergroupId->value);

        $pinned = $this->message(['pinned_message' => ['chat' => Fixtures::chat(), 'message_id' => 5, 'date' => 0]])->content;
        self::assertInstanceOf(Service\MessagePinned::class, $pinned);
        self::assertInstanceOf(InaccessibleMessage::class, $pinned->message);
    }

    public function testUnsupportedContentKeepsData(): void
    {
        // A kind of content newer than the bundled specification.
        $content = $this->message(['hologram' => ['depth' => 3, 'frames' => ['a', 'b']]])->content;

        self::assertInstanceOf(Content\UnsupportedContent::class, $content);
        self::assertSame('hologram', $content->kind);
        self::assertSame(['depth' => 3, 'frames' => ['a', 'b']], $content->data['hologram']);
    }

    public function testContentViolatingInvariantsBecomesUnsupported(): void
    {
        $content = $this->message(['dice' => ['emoji' => '⚽', 'value' => 9]])->content;

        self::assertInstanceOf(Content\UnsupportedContent::class, $content);
        self::assertSame('dice', $content->kind);
    }

    public function testSenders(): void
    {
        $channelPost = $this->message(['from' => null, 'sender_chat' => ['id' => -100, 'type' => 'channel', 'title' => 'News'], 'author_signature' => 'Editor', 'text' => 'x']);
        self::assertInstanceOf(ChatSender::class, $channelPost->sender);
        self::assertSame('Editor', $channelPost->sender->authorSignature);
        self::assertTrue($channelPost->isSentOnBehalfOfChat());
        self::assertNull($channelPost->author());

        $business = $this->message(['sender_business_bot' => ['id' => 9, 'is_bot' => true, 'first_name' => 'Helper'], 'business_connection_id' => 'bc', 'text' => 'x']);
        self::assertInstanceOf(UserSender::class, $business->sender);
        self::assertSame('Helper', $business->sender->businessBot?->firstName);
        self::assertSame('bc', $business->businessConnectionId?->value);
    }

    public function testForwardOrigins(): void
    {
        $user = $this->message(['forward_origin' => ['type' => 'user', 'date' => 5, 'sender_user' => Fixtures::user(7)], 'text' => 'x']);
        self::assertInstanceOf(Forward\UserOrigin::class, $user->forward?->origin);
        self::assertSame(7, $user->forward->origin->user->id->value);

        $channel = $this->message([
            'forward_origin' => ['type' => 'channel', 'date' => 5, 'chat' => ['id' => -100, 'type' => 'channel', 'title' => 'News'], 'message_id' => 3],
            'is_automatic_forward' => true,
            'text' => 'x',
        ]);
        self::assertInstanceOf(Forward\ChannelOrigin::class, $channel->forward?->origin);
        self::assertTrue($channel->forward->automatic);

        $hidden = $this->message(['forward_origin' => ['type' => 'hidden_user', 'date' => 5, 'sender_user_name' => 'Anon'], 'text' => 'x']);
        self::assertInstanceOf(Forward\HiddenUserOrigin::class, $hidden->forward?->origin);

        $future = $this->message(['forward_origin' => ['type' => 'satellite', 'date' => 5], 'text' => 'x']);
        self::assertInstanceOf(Forward\UnknownOrigin::class, $future->forward?->origin);
        self::assertSame('satellite', $future->forward->origin->type);
    }

    public function testReplyWithQuote(): void
    {
        $message = $this->message([
            'text' => 'answer',
            'reply_to_message' => Fixtures::message(5, ['text' => 'question here']),
            'quote' => ['text' => 'question', 'position' => 0, 'is_manual' => true],
        ]);

        self::assertSame(5, $message->reply?->message?->id->value);
        self::assertSame('question', $message->reply->quote?->text->value);
        self::assertTrue($message->reply->quote->manual);
    }

    public function testInlineKeyboard(): void
    {
        $keyboard = $this->message([
            'text' => 'x',
            'reply_markup' => ['inline_keyboard' => [
                [['text' => 'Pay', 'pay' => true], ['text' => 'Site', 'url' => 'https://example.com', 'style' => 'primary']],
                [['text' => 'Yes', 'callback_data' => 'yes', 'disabled' => []], ['text' => 'Future', 'hologram' => true]],
            ]],
        ])->keyboard;

        self::assertNotNull($keyboard);
        [$pay, $site, $yes, $future] = $keyboard->buttons();
        self::assertInstanceOf(PayButton::class, $pay);
        self::assertInstanceOf(UrlButton::class, $site);
        self::assertSame('primary', $site->style?->value);
        self::assertInstanceOf(CallbackButton::class, $yes);
        self::assertTrue($yes->disabled);
        self::assertInstanceOf(UnsupportedButton::class, $future);
    }

    public function testInvalidEnvelopeFails(): void
    {
        $this->expectException(MappingException::class);

        $this->message(['chat' => ['id' => 1, 'type' => 'galaxy']]);
    }

    public function testUpdates(): void
    {
        $mapper = Mappers::updates();

        $received = $mapper->update(Wire::hydrate(Fixtures::update(1), W\Update::class));
        self::assertInstanceOf(Update\MessageReceived::class, $received->event);
        self::assertInstanceOf(PrivateChat::class, $received->event->message()->chat);

        $edited = $mapper->update(Wire::hydrate(['update_id' => 2, 'edited_channel_post' => Fixtures::message(1, ['text' => 'x'])], W\Update::class));
        self::assertInstanceOf(Update\ChannelPostEdited::class, $edited->event);

        // A kind of update newer than the bundled specification.
        $unsupported = $mapper->update(Wire::hydrate(['update_id' => 3, 'future_event' => ['x' => 1]], W\Update::class));
        self::assertInstanceOf(Update\UnsupportedUpdate::class, $unsupported->event);
        self::assertNull($unsupported->event->updateType());
        self::assertSame('future_event', $unsupported->event->type);
        self::assertSame(['x' => 1], $unsupported->event->data['future_event']);
        self::assertSame(3, $unsupported->event->data['update_id']);
        self::assertNull($unsupported->event->reason);

        // A known kind whose content the model cannot hold: the update is kept, not lost.
        $member = ['user' => Fixtures::user(7), 'status' => 'ghost'];
        $broken = $mapper->update(Wire::hydrate(['update_id' => 4, 'chat_member' => [
            'chat' => Fixtures::supergroup(), 'from' => Fixtures::user(), 'date' => 1_700_000_000,
            'old_chat_member' => $member, 'new_chat_member' => $member,
        ]], W\Update::class));
        self::assertSame(4, $broken->id->value);
        self::assertInstanceOf(Update\UnsupportedUpdate::class, $broken->event);
        self::assertSame(Update\UpdateType::ChatMember, $broken->event->updateType());
        self::assertArrayHasKey('chat_member', $broken->event->data);
        self::assertStringContainsString('chat member', $broken->event->reason ?? '');
    }

    public function testCallbackQueries(): void
    {
        $mapper = Mappers::updates();

        $fromMessage = $mapper->callbackQuery(Wire::hydrate([
            'id' => 'cb', 'from' => Fixtures::user(), 'chat_instance' => 'ci', 'data' => 'like:42',
            'message' => Fixtures::message(9, ['text' => 'x']),
        ], W\CallbackQuery::class));
        self::assertInstanceOf(Message::class, $fromMessage->origin);
        self::assertEquals(new CallbackData('like:42'), $fromMessage->data());

        $inline = $mapper->callbackQuery(Wire::hydrate([
            'id' => 'cb', 'from' => Fixtures::user(), 'chat_instance' => 'ci', 'game_short_name' => 'tetris', 'inline_message_id' => 'im',
        ], W\CallbackQuery::class));
        self::assertInstanceOf(InlineMessageId::class, $inline->origin);
        self::assertInstanceOf(GameRequest::class, $inline->payload);
        self::assertNull($inline->data());

        $old = $mapper->callbackQuery(Wire::hydrate([
            'id' => 'cb', 'from' => Fixtures::user(), 'chat_instance' => 'ci', 'data' => 'x',
            'message' => ['chat' => Fixtures::chat(), 'message_id' => 1, 'date' => 0],
        ], W\CallbackQuery::class));
        self::assertInstanceOf(InaccessibleMessage::class, $old->origin);
    }

    public function testBotProfileAndWebhookStatus(): void
    {
        $profile = (new UserMapper())->botProfile(Wire::hydrate(Fixtures::botInfo() + ['active_usernames' => ['test_bot', 'other_bot']], W\BotFullInfo::class));
        self::assertSame('test_bot', $profile->username?->value);
        self::assertTrue($profile->capabilities->canJoinGroups);
        self::assertCount(2, $profile->activeUsernames);

        $status = Mappers::updates()->webhookStatus(Wire::hydrate([
            'url' => '', 'has_custom_certificate' => false, 'pending_update_count' => 3, 'allowed_updates' => ['message', 'from_the_future'],
        ], W\WebhookInfo::class));
        self::assertFalse($status->isSet());
        self::assertSame(3, $status->pendingUpdateCount);
        self::assertSame([Update\UpdateType::Message], $status->allowedUpdates);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function message(array $extra): Message
    {
        $data = array_filter(Fixtures::message(1, $extra), static fn(mixed $value): bool => $value !== null);

        return Mappers::messages()->message(Wire::hydrate($data, W\Message::class));
    }
}
