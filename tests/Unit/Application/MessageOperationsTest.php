<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Group;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LiveLocationUpdate;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\CustomEmojiReaction;
use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\PaidReaction;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MessageOperationsTest extends TestCase
{
    private ChatMessage $message;

    protected function setUp(): void
    {
        $this->message = new ChatMessage(new ChatId(-1), new MessageId(5));
    }

    public function testReactions(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);

        $bot->react($this->message, '👍', big: true);
        $bot->react($this->message, new CustomEmojiReaction(new CustomEmojiId('e1')));
        $bot->removeReaction($this->message);

        self::assertEquals([
            new M\SetMessageReaction(-1, 5, [new W\ReactionTypeEmoji('👍')], true),
            new M\SetMessageReaction(-1, 5, [new W\ReactionTypeCustomEmoji('e1')]),
            new M\SetMessageReaction(-1, 5, []),
        ], $client->calls);
    }

    public function testBotsCannotSetPaidReactions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->react($this->message, new PaidReaction());
    }

    public function testDeletesReactionsOfOthers(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $chat = Gateways::bot($client)->chat(-1);

        $chat->deleteReaction(5, new UserId(7));
        $chat->deleteAllReactionsOf(new Group(new ChatId(-2), 'Channel'));

        self::assertEquals([
            new M\DeleteMessageReaction(-1, 5, userId: 7),
            new M\DeleteAllMessageReactions(-1, actorChatId: -2),
        ], $client->calls);
    }

    public function testForwardsAndCopiesInOrder(): void
    {
        $client = new FakeRawClient(static fn(): array => [new W\MessageId(10), new W\MessageId(11)]);
        $bot = Gateways::bot($client);

        $forwarded = $bot->forwardMany(-1, [7, new MessageId(3), 7], 42, (new SendOptions())->silently());
        $bot->copyMany(-1, [3], 42, removeCaptions: true);

        self::assertSame([10, 11], array_map(static fn(MessageId $id): int => $id->value, $forwarded));
        self::assertEquals([
            new M\ForwardMessages(42, -1, [3, 7], disableNotification: true),
            new M\CopyMessages(42, -1, [3], removeCaption: true),
        ], $client->calls);
    }

    public function testBatchSizeIsLimited(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->forwardMany(-1, range(1, 101), 42);
    }

    public function testEditsMediaAndLiveLocation(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $bot = Gateways::bot($client);
        $inline = new InlineMessageId('im');

        self::assertNull($bot->editMedia($inline, new PhotoMessage(new FileId('p'), 'New')));
        $bot->updateLiveLocation($inline, new GeoPoint(1.5, 2.5));
        $bot->updateLiveLocation($inline, new LiveLocationUpdate(new GeoPoint(1.5, 2.5), heading: 90));
        $bot->stopLiveLocation($inline);

        self::assertEquals([
            new M\EditMessageMedia(new W\InputMediaPhoto('p', 'New'), inlineMessageId: 'im'),
            new M\EditMessageLiveLocation(1.5, 2.5, inlineMessageId: 'im'),
            new M\EditMessageLiveLocation(1.5, 2.5, inlineMessageId: 'im', heading: 90),
            new M\StopMessageLiveLocation(inlineMessageId: 'im'),
        ], $client->calls);
    }

    public function testEditedMediaReturnsMessage(): void
    {
        $client = new FakeRawClient(static fn(): W\Message => Wire::hydrate(Fixtures::message(5, ['photo' => [['file_id' => 'p', 'file_unique_id' => 'u', 'width' => 1, 'height' => 1]]]), W\Message::class));

        self::assertSame(5, Gateways::bot($client)->editMedia($this->message, new PhotoMessage(new FileId('p')))->id->value);
    }
}
