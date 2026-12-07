<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\DirectMessages\DirectMessagesTopicId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPost;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostRefundReason;
use EugeneErg\TelegramBotApiClient\Domain\Message\SuggestedPost\SuggestedPostState;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Currency;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Ton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\MethodInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SuggestedPostsTest extends TestCase
{
    public function testSuggestingAPostInADirectMessagesTopic(): void
    {
        $client = $this->client();
        $options = (new SendOptions())
            ->inDirectMessagesTopic(new DirectMessagesTopicId(77))
            ->suggestingPost(new SuggestedPost(Stars::amount(50), new DateTimeImmutable('@1800000000')));

        Gateways::bot($client)->send(TextMessage::plain('Пост'), new ChatId(-100), options: $options);

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $call);
        self::assertSame(77, $call->directMessagesTopicId);
        self::assertEquals(new W\SuggestedPostParameters(new W\SuggestedPostPrice('XTR', 50), 1_800_000_000), $call->suggestedPostParameters);
    }

    public function testSuggestingAFreePostWithoutADate(): void
    {
        $client = $this->client();

        Gateways::bot($client)->send(TextMessage::plain('Пост'), new ChatId(-100), options: (new SendOptions())->suggestingPost(new SuggestedPost()));

        $call = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $call);
        self::assertEquals(new W\SuggestedPostParameters(), $call->suggestedPostParameters);
    }

    public function testDirectMessagesTopicReachesEveryKindThatHasIt(): void
    {
        $client = $this->client();
        $bot = Gateways::bot($client);
        $options = (new SendOptions())->inDirectMessagesTopic(new DirectMessagesTopicId(77));

        $bot->sendAlbum(new Album(new PhotoMessage(new FileId('a')), new PhotoMessage(new FileId('b'))), -100, $options);
        $bot->forward(new ChatMessage(new ChatId(1), new MessageId(2)), -100, $options);
        $bot->copyMany(1, [new MessageId(2)], -100, options: $options);

        self::assertSame([77, 77, 77], array_map(static fn(MethodInterface $call): ?int => match (true) {
            $call instanceof M\SendMediaGroup, $call instanceof M\ForwardMessage, $call instanceof M\CopyMessages => $call->directMessagesTopicId,
            default => null,
        }, $client->calls));
    }

    /**
     * @return iterable<string, array{Closure(Bot): mixed}>
     */
    public static function unsupported(): iterable
    {
        $suggest = (new SendOptions())->suggestingPost(new SuggestedPost());
        $topic = (new SendOptions())->inDirectMessagesTopic(new DirectMessagesTopicId(1));

        yield 'poll in a topic' => [static fn(Bot $bot): mixed => $bot->send(PollMessage::regular('?', 'a', 'b'), -1, options: $topic)];
        yield 'suggested album' => [static fn(Bot $bot): mixed => $bot->sendAlbum(new Album(new PhotoMessage(new FileId('a')), new PhotoMessage(new FileId('b'))), -1, $suggest)];
        yield 'suggested batch' => [static fn(Bot $bot): mixed => $bot->forwardMany(1, [new MessageId(2)], -1, $suggest)];
    }

    /**
     * @param Closure(Bot): mixed $send
     */
    #[DataProvider('unsupported')]
    public function testOptionsAMethodLacksAreRejected(Closure $send): void
    {
        $this->expectException(InvalidArgumentException::class);
        $send(Gateways::bot($this->client()));
    }

    /**
     * @return iterable<string, array{Money}>
     */
    public static function badPrices(): iterable
    {
        yield 'too few stars' => [Stars::amount(4)];
        yield 'too many stars' => [Stars::amount(100_001)];
        yield 'too little TON' => [Ton::nanotons(9_999_999)];
        yield 'other currency' => [new Money(100, new Currency('USD'))];
    }

    #[DataProvider('badPrices')]
    public function testPriceLimits(Money $price): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SuggestedPost($price);
    }

    public function testReceivedSuggestionIsRepliedInItsTopicAndModerated(): void
    {
        $suggestion = Mappers::messages()->message(Wire::hydrate(Fixtures::message(9, [
            'text' => 'Опубликуйте меня',
            'direct_messages_topic' => ['topic_id' => 77, 'user' => Fixtures::user(7)],
            'suggested_post_info' => ['state' => 'pending', 'price' => ['currency' => 'TON', 'amount' => 20_000_000], 'send_date' => 1_800_000_000],
        ]), W\Message::class));

        self::assertSame(77, $suggestion->directMessagesTopic?->id->value);
        self::assertSame(SuggestedPostState::Pending, $suggestion->suggestedPost?->state);
        self::assertTrue(Ton::nanotons(20_000_000)->equals($suggestion->suggestedPost->price ?? Stars::amount(0)));

        $client = $this->client();
        $bot = Gateways::bot($client);
        $bot->reply($suggestion, TextMessage::plain('Спасибо'));
        $reply = $client->lastCall();
        self::assertInstanceOf(M\SendMessage::class, $reply);
        self::assertSame(77, $reply->directMessagesTopicId);

        $bot->approveSuggestedPost($suggestion, new DateTimeImmutable('@1800000600'));
        $bot->declineSuggestedPost($suggestion, 'Не формат');
        self::assertEquals([
            new M\ApproveSuggestedPost(42, 9, 1_800_000_600),
            new M\DeclineSuggestedPost(42, 9, 'Не формат'),
        ], array_slice($client->calls, -2));

        try {
            $bot->declineSuggestedPost($suggestion, str_repeat('я', 129));
            self::fail('A long comment was accepted.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $bot->approveSuggestedPost(new ChatMessage(new ChatUsername('@channel'), new MessageId(9)));
    }

    public function testServiceEvents(): void
    {
        $post = Fixtures::message(9, ['text' => 'пост']);
        $event = $this->event(...);

        $approved = $event(['suggested_post_approved' => ['suggested_post_message' => $post, 'price' => ['currency' => 'XTR', 'amount' => 50], 'send_date' => 1_800_000_000]]);
        self::assertInstanceOf(Service\SuggestedPostApproved::class, $approved);
        self::assertSame(9, $approved->post?->id->value);
        self::assertTrue(Stars::amount(50)->equals($approved->price ?? Stars::amount(0)));

        $failed = $event(['suggested_post_approval_failed' => ['price' => ['currency' => 'XTR', 'amount' => 50]]]);
        self::assertInstanceOf(Service\SuggestedPostApprovalFailed::class, $failed);
        self::assertNull($failed->post);

        $declined = $event(['suggested_post_declined' => ['comment' => 'нет']]);
        self::assertInstanceOf(Service\SuggestedPostDeclined::class, $declined);
        self::assertSame('нет', $declined->comment);

        $paidStars = $event(['suggested_post_paid' => ['currency' => 'XTR', 'star_amount' => ['amount' => 42, 'nanostar_amount' => 500]]]);
        self::assertInstanceOf(Service\SuggestedPostPaid::class, $paidStars);
        self::assertEquals(new StarBalance(42, 500), $paidStars->amount);

        $paidTon = $event(['suggested_post_paid' => ['currency' => 'TON', 'amount' => 15_000_000]]);
        self::assertInstanceOf(Service\SuggestedPostPaid::class, $paidTon);
        self::assertInstanceOf(Money::class, $paidTon->amount);
        self::assertTrue(Ton::nanotons(15_000_000)->equals($paidTon->amount));

        $refunded = $event(['suggested_post_refunded' => ['reason' => 'post_deleted']]);
        self::assertInstanceOf(Service\SuggestedPostRefunded::class, $refunded);
        self::assertSame(SuggestedPostRefundReason::PostDeleted, $refunded->reason);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function event(array $extra): object
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(10, $extra), W\Message::class))->content;
    }

    private function client(): FakeRawClient
    {
        return new FakeRawClient(static fn(MethodInterface $method): mixed => match (true) {
            $method instanceof M\SendMessage, $method instanceof M\ForwardMessage => Wire::hydrate(Fixtures::message(1, ['text' => 'x']), W\Message::class),
            $method instanceof M\SendMediaGroup => [Wire::hydrate(Fixtures::message(1, ['photo' => [Fixtures::photoSize('p', 90)]]), W\Message::class)],
            $method instanceof M\CopyMessages => [new W\MessageId(5)],
            default => true,
        });
    }
}
