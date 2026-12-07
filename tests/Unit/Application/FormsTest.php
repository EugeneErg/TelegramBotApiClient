<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessConnection;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Forum\ForumTopic;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\Gift\GiftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\DraftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where a call takes an object or its id, both make the same request.
 */
final class FormsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(Bot): void, Closure(Bot): void, string}>
     */
    public static function forms(): iterable
    {
        $builder = new DomainBuilder();
        $user = new User(new UserId(7), 'Ann');
        $group = new Supergroup(new ChatId(-100), 'Group');
        $topic = $builder->build(ForumTopic::class, ['id' => new MessageThreadId(5)]);
        $connection = $builder->build(BusinessConnection::class, ['id' => new BusinessConnectionId('bc')]);

        yield 'business connection' => [
            static fn(Bot $bot) => $bot->business($connection)->deleteMessages([1, 2]),
            static fn(Bot $bot) => $bot->business(new BusinessConnectionId('bc'))->deleteMessages([1, 2]),
            'deleteBusinessMessages',
        ];
        yield 'forum topic' => [
            static fn(Bot $bot) => $bot->chat(-100)->setTopicIcon($topic, null),
            static fn(Bot $bot) => $bot->chat(-100)->setTopicIcon(new MessageThreadId(5), null),
            'editForumTopic',
        ];
        yield 'forum topic by number' => [
            static fn(Bot $bot) => $bot->chat(-100)->setTopicIcon(5, null),
            static fn(Bot $bot) => $bot->chat(-100)->setTopicIcon(new MessageThreadId(5), null),
            'editForumTopic',
        ];
        yield 'reaction of a user' => [
            static fn(Bot $bot) => $bot->chat(-100)->deleteAllReactionsOf($user),
            static fn(Bot $bot) => $bot->chat(-100)->deleteAllReactionsOf(new UserId(7)),
            'deleteAllMessageReactions',
        ];
        yield 'reaction of a chat' => [
            static fn(Bot $bot) => $bot->chat(-100)->deleteAllReactionsOf($group),
            static fn(Bot $bot) => $bot->chat(-100)->deleteAllReactionsOf(new ChatId(-100)),
            'deleteAllMessageReactions',
        ];
        yield 'gift to a user' => [
            static fn(Bot $bot) => $bot->gifts()->send($user, new GiftId('g')),
            static fn(Bot $bot) => $bot->gifts()->send(new UserId(7), new GiftId('g')),
            'sendGift',
        ];
        yield 'gift to a chat' => [
            static fn(Bot $bot) => $bot->gifts()->send($group, new GiftId('g')),
            static fn(Bot $bot) => $bot->gifts()->send(new ChatId(-100), new GiftId('g')),
            'sendGift',
        ];
        yield 'draft id' => [
            static fn(Bot $bot) => $bot->draft(7, id: 9)->show('hi'),
            static fn(Bot $bot) => $bot->draft(7, id: new DraftId(9))->show('hi'),
            'sendMessageDraft',
        ];
    }

    /**
     * @param Closure(Bot): void $object
     * @param Closure(Bot): void $id
     */
    #[DataProvider('forms')]
    public function testBothFormsMakeTheSameRequest(Closure $object, Closure $id, string $method): void
    {
        $first = new FakeTelegram();
        $object($first->telegram()->bot());
        $second = new FakeTelegram();
        $id($second->telegram()->bot());

        self::assertSame($second->lastCall($method)->parameters, $first->lastCall($method)->parameters);
    }
}
