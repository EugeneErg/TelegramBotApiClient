<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\TopicIconColor;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdministratorRights;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\AdminRight;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestChatButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RequestUsersButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ForumTest extends TestCase
{
    public function testCreatesTopic(): void
    {
        $client = new FakeRawClient(static fn(): W\ForumTopic => new W\ForumTopic(17, 'News', 0xFFD67E));

        $topic = Gateways::bot($client)->chat(-1)->createTopic('News', TopicIconColor::Yellow);

        self::assertSame(17, $topic->id->value);
        self::assertSame(TopicIconColor::Yellow, $topic->color);
        self::assertEquals(new M\CreateForumTopic(-1, 'News', 0xFFD67E), $client->lastCall());
    }

    public function testTopicOperations(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $chat = Gateways::bot($client)->chat(-1);

        $chat->renameTopic(17, 'Updates');
        $chat->renameTopic(null, 'Lobby');
        $chat->setTopicIcon(17, new CustomEmojiId('e1'));
        $chat->setTopicIcon(17, null);
        $chat->closeTopic(17);
        $chat->closeTopic(null);
        $chat->reopenTopic(null);
        $chat->deleteTopic(17);
        $chat->unpinAllTopicMessages(null);
        $chat->hideGeneralTopic();

        self::assertEquals([
            new M\EditForumTopic(-1, 17, name: 'Updates'),
            new M\EditGeneralForumTopic(-1, 'Lobby'),
            new M\EditForumTopic(-1, 17, iconCustomEmojiId: 'e1'),
            new M\EditForumTopic(-1, 17, iconCustomEmojiId: ''),
            new M\CloseForumTopic(-1, 17),
            new M\CloseGeneralForumTopic(-1),
            new M\ReopenGeneralForumTopic(-1),
            new M\DeleteForumTopic(-1, 17),
            new M\UnpinAllGeneralForumTopicMessages(-1),
            new M\HideGeneralForumTopic(-1),
        ], $client->calls);
    }

    public function testTopicNameIsLimited(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->chat(-1)->createTopic(str_repeat('a', 129));
    }

    public function testIconStickers(): void
    {
        $client = new FakeRawClient(static fn(): array => [Wire::hydrate([
            'file_id' => 'f', 'file_unique_id' => 'u', 'type' => 'custom_emoji', 'width' => 100, 'height' => 100,
            'is_animated' => false, 'is_video' => false, 'custom_emoji_id' => 'e1',
        ], W\Sticker::class)]);

        self::assertSame('e1', Gateways::bot($client)->forumTopicIconStickers()[0]->customEmojiId?->value);
    }

    public function testRequestButtons(): void
    {
        $client = new FakeRawClient(static fn(): W\Message => Wire::hydrate(Fixtures::message(1, ['text' => 'Pick']), W\Message::class));

        Gateways::bot($client)->send(new TextMessage('Pick'), 42, new ReplyKeyboard([
            [new RequestUsersButton('Users', 1, bots: false, maxQuantity: 3, requestName: true),
                RequestChatButton::group('Group', 2, forum: true, botRights: AdministratorRights::of(AdminRight::DeleteMessages))],
        ]));

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $call);
        $markup = $call->replyMarkup;
        self::assertInstanceOf(W\ReplyKeyboardMarkup::class, $markup);
        [$users, $group] = $markup->keyboard[0];
        self::assertEquals(new W\KeyboardButtonRequestUsers(1, false, maxQuantity: 3, requestName: true), $users->requestUsers);
        self::assertSame(2, $group->requestChat?->requestId);
        self::assertFalse($group->requestChat->chatIsChannel);
        self::assertTrue($group->requestChat->chatIsForum);
        self::assertTrue($group->requestChat->botAdministratorRights?->canDeleteMessages);
    }

    public function testRequestButtonLimits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequestUsersButton('Users', 1, maxQuantity: 11);
    }
}
