<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatMemberAdministrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ChatMemberMember;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\ForumTopicClosed;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\InaccessibleMessage;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Location;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Message;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\MessageOriginHiddenUser;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\RichTextBold;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\RichTextItalic;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UnknownMessageOrigin;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\UnknownRichText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use PHPUnit\Framework\TestCase;

final class HydratorTest extends TestCase
{
    private Schema $schema;

    private Hydrator $hydrator;

    protected function setUp(): void
    {
        $this->schema = Schema::bundled();
        $this->hydrator = new Hydrator($this->schema);
    }

    public function testHydratesNestedObjectsAndLists(): void
    {
        $message = $this->hydrate(Fixtures::message(7, [
            'text' => 'Hello',
            'photo' => [
                ['file_id' => 'a', 'file_unique_id' => 'ua', 'width' => 90, 'height' => 90],
                ['file_id' => 'b', 'file_unique_id' => 'ub', 'width' => 800, 'height' => 600, 'file_size' => 1024],
            ],
            'reply_markup' => ['inline_keyboard' => [[['text' => 'Open', 'url' => 'https://example.com']]]],
        ]), 'Message');

        self::assertInstanceOf(Message::class, $message);
        self::assertSame(7, $message->messageId);
        self::assertSame('Hello', $message->text);
        self::assertSame(42, $message->chat->id);
        self::assertSame('Ivan', $message->from?->firstName);
        self::assertCount(2, $message->photo ?? []);
        self::assertSame(1024, ($message->photo ?? [])[1]->fileSize);
        self::assertSame('https://example.com', $message->replyMarkup?->inlineKeyboard[0][0]->url);
        self::assertNull($message->caption);
    }

    public function testIgnoresUnknownFields(): void
    {
        $message = $this->hydrate(Fixtures::message(1, ['field_from_future_api' => ['x' => 1]]), 'Message');

        self::assertInstanceOf(Message::class, $message);
    }

    public function testConvertsIntegersToFloats(): void
    {
        $location = $this->hydrate(['latitude' => 55, 'longitude' => 37.5], 'Location');

        self::assertInstanceOf(Location::class, $location);
        self::assertSame(55.0, $location->latitude);
    }

    public function testEmptyJsonObjectBecomesObject(): void
    {
        $message = $this->hydrate(Fixtures::message(1, ['forum_topic_closed' => []]), 'Message');

        self::assertInstanceOf(Message::class, $message);
        self::assertInstanceOf(ForumTopicClosed::class, $message->forumTopicClosed);
    }

    public function testResolvesVariantByDiscriminator(): void
    {
        $message = $this->hydrate(Fixtures::message(1, [
            'forward_origin' => ['type' => 'hidden_user', 'date' => 1, 'sender_user_name' => 'Anon'],
        ]), 'Message');

        self::assertInstanceOf(Message::class, $message);
        self::assertInstanceOf(MessageOriginHiddenUser::class, $message->forwardOrigin);
        self::assertSame('Anon', $message->forwardOrigin->senderUserName);
    }

    public function testKeepsUnknownVariantAsRawData(): void
    {
        $message = $this->hydrate(Fixtures::message(1, [
            'forward_origin' => ['type' => 'hologram', 'date' => 1],
        ]), 'Message');

        self::assertInstanceOf(Message::class, $message);
        self::assertInstanceOf(UnknownMessageOrigin::class, $message->forwardOrigin);
        self::assertSame('hologram', $message->forwardOrigin->getDiscriminator());
        self::assertSame(['type' => 'hologram', 'date' => 1], $message->forwardOrigin->getData());
    }

    public function testChatMemberIsResolvedByStatus(): void
    {
        $members = $this->hydrator->hydrate([
            ['status' => 'member', 'user' => Fixtures::user()],
            ['status' => 'administrator', 'user' => Fixtures::user(2), 'can_be_edited' => false, 'is_anonymous' => false,
                'can_manage_chat' => true, 'can_delete_messages' => true, 'can_manage_video_chats' => true,
                'can_restrict_members' => true, 'can_promote_members' => false, 'can_change_info' => true,
                'can_invite_users' => true, 'can_post_stories' => true, 'can_edit_stories' => true, 'can_delete_stories' => true,
                'can_send_welcome_messages' => true],
        ], $this->schema->parseType('list<ChatMember>'));

        self::assertIsArray($members);
        self::assertInstanceOf(ChatMemberMember::class, $members[0]);
        self::assertInstanceOf(ChatMemberAdministrator::class, $members[1]);
    }

    public function testMaybeInaccessibleMessageUsesDateZero(): void
    {
        $inaccessible = $this->hydrate(['chat' => Fixtures::chat(), 'message_id' => 5, 'date' => 0], 'MaybeInaccessibleMessage');
        $accessible = $this->hydrate(Fixtures::message(6), 'MaybeInaccessibleMessage');

        self::assertInstanceOf(InaccessibleMessage::class, $inaccessible);
        self::assertInstanceOf(Message::class, $accessible);
    }

    public function testRichTextAcceptsStringsListsAndObjects(): void
    {
        $text = $this->hydrate([
            'type' => 'bold',
            'text' => ['plain ', ['type' => 'italic', 'text' => 'nested'], ['type' => 'sparkles', 'text' => '?']],
        ], 'RichText');

        self::assertInstanceOf(RichTextBold::class, $text);
        self::assertIsArray($text->text);
        self::assertSame('plain ', $text->text[0]);
        self::assertInstanceOf(RichTextItalic::class, $text->text[1]);
        self::assertSame('nested', $text->text[1]->text);
        self::assertInstanceOf(UnknownRichText::class, $text->text[2]);
    }

    public function testScalarUnions(): void
    {
        $type = $this->schema->parseType('int|string');

        self::assertSame(5, $this->hydrator->hydrate(5, $type));
        self::assertSame('@channel', $this->hydrator->hydrate('@channel', $type));
    }

    public function testMethodResultWithBooleanAlternative(): void
    {
        $type = $this->schema->methodResult('editMessageText');
        self::assertNotNull($type);

        self::assertTrue($this->hydrator->hydrate(true, $type));
        self::assertInstanceOf(Message::class, $this->hydrator->hydrate(Fixtures::message(), $type));
    }

    public function testListOfUpdates(): void
    {
        $type = $this->schema->methodResult('getUpdates');
        self::assertNotNull($type);

        $updates = $this->hydrator->hydrate([Fixtures::update(1), Fixtures::update(2)], $type);

        self::assertIsArray($updates);
        self::assertContainsOnlyInstancesOf(Update::class, $updates);
        self::assertCount(2, $updates);
    }

    public function testMissingRequiredFieldReportsPath(): void
    {
        $this->expectException(HydrationException::class);
        $this->expectExceptionMessage('Required field "first_name" is missing at $.from.');

        $this->hydrate(Fixtures::message(1, ['from' => ['id' => 1, 'is_bot' => false]]), 'Message');
    }

    public function testWrongScalarTypeReportsPath(): void
    {
        $this->expectException(HydrationException::class);
        $this->expectExceptionMessage('Unexpected value at $.chat.id: int expected, string given.');

        $this->hydrate(Fixtures::message(1, ['chat' => ['id' => 'abc', 'type' => 'private']]), 'Message');
    }

    public function testRejectsListInsteadOfObject(): void
    {
        $this->expectException(HydrationException::class);

        $this->hydrate([1, 2], 'User');
    }

    public function testRejectsUnknownType(): void
    {
        $this->expectException(HydrationException::class);
        $this->expectExceptionMessage('Unknown type "NoSuchType"');

        $this->hydrate([], 'NoSuchType');
    }

    public function testRejectsUnionWithoutVariant(): void
    {
        $this->expectException(HydrationException::class);

        $this->hydrate(42, 'MessageOrigin');
    }

    private function hydrate(mixed $value, string $type): mixed
    {
        return $this->hydrator->hydrate($value, $this->schema->parseType($type));
    }
}
