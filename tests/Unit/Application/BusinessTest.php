<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Business\AcceptedGifts;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessRight;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BusinessTest extends TestCase
{
    public function testUpdates(): void
    {
        $updates = Mappers::updates();

        $connection = $updates->update(Wire::hydrate(['update_id' => 1, 'business_connection' => [
            'id' => 'bc', 'user' => Fixtures::user(), 'user_chat_id' => 42, 'date' => 1700000000, 'is_enabled' => true,
            'rights' => ['can_reply' => true, 'can_edit_bio' => true],
        ]], W\Update::class));
        self::assertInstanceOf(Update\BusinessConnectionChanged::class, $connection->event);
        self::assertTrue($connection->event->connection->allows(BusinessRight::Reply));
        self::assertFalse($connection->event->connection->allows(BusinessRight::TransferStars));

        $message = $updates->update(Wire::hydrate(['update_id' => 2, 'business_message' => Fixtures::message(5, ['text' => 'Hi', 'business_connection_id' => 'bc'])], W\Update::class));
        self::assertInstanceOf(Update\BusinessMessageReceived::class, $message->event);
        self::assertSame('bc', $message->event->message()->businessConnectionId?->value);

        $edited = $updates->update(Wire::hydrate(['update_id' => 3, 'edited_business_message' => Fixtures::message(5, ['text' => 'Hi!'])], W\Update::class));
        self::assertInstanceOf(Update\BusinessMessageEdited::class, $edited->event);

        $deleted = $updates->update(Wire::hydrate(['update_id' => 4, 'deleted_business_messages' => [
            'business_connection_id' => 'bc', 'chat' => ['id' => 42, 'type' => 'private', 'first_name' => 'Ann'], 'message_ids' => [5, 6],
        ]], W\Update::class));
        self::assertInstanceOf(Update\BusinessMessagesDeleted::class, $deleted->event);
        self::assertCount(2, $deleted->event->deleted->messages);
    }

    public function testManagesAccount(): void
    {
        $client = new FakeRawClient(static fn(): bool => true);
        $business = Gateways::bot($client)->business(new BusinessConnectionId('bc'));

        $business->setName('Ann', 'Lee');
        $business->setUsername('@ann_shop');
        $business->setBio(null);
        $business->deleteMessages([6, 5]);
        $business->setGiftSettings(new AcceptedGifts(premiumSubscription: false), showGiftButton: true);
        $business->transferStarsToBot(100);
        $business->removeProfilePhoto(public: true);

        self::assertEquals([
            new M\SetBusinessAccountName('bc', 'Ann', 'Lee'),
            new M\SetBusinessAccountUsername('bc', 'ann_shop'),
            new M\SetBusinessAccountBio('bc'),
            new M\DeleteBusinessMessages('bc', [6, 5]),
            new M\SetBusinessAccountGiftSettings('bc', true, new W\AcceptedGiftTypes(true, true, true, false, true)),
            new M\TransferBusinessAccountStars('bc', 100),
            new M\RemoveBusinessAccountProfilePhoto('bc', true),
        ], $client->calls);
    }

    public function testMarksMessageAsReadAndReadsBalance(): void
    {
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(5, ['text' => 'Hi', 'business_connection_id' => 'bc']), W\Message::class));
        $client = new FakeRawClient(static fn(): W\StarAmount => new W\StarAmount(10, 500));
        $business = Gateways::bot($client)->business($message);

        $business->markAsRead($message);
        $balance = $business->starBalance();

        self::assertSame(10, $balance->stars);
        self::assertSame(500, $balance->nanostars);
        self::assertEquals(new M\ReadBusinessMessage('bc', $message->chat->id->value, 5), $client->calls[0]);
    }

    public function testMessageOutsideBusinessIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->business(Mappers::messages()->message(Wire::hydrate(Fixtures::message(5, ['text' => 'Hi']), W\Message::class)));
    }

    public function testValidation(): void
    {
        $business = Gateways::bot(new FakeRawClient(static fn(): bool => true))->business(new BusinessConnectionId('bc'));

        foreach ([
            static fn() => $business->setName(''),
            static fn() => $business->setBio(str_repeat('a', 141)),
            static fn() => $business->transferStarsToBot(0),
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
