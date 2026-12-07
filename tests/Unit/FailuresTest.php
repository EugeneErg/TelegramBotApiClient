<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ChatMigratedException;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\UnsupportedContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\HydrationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each way a call or a mapping can fail fails with its own exception and reason.
 */
final class FailuresTest extends TestCase
{
    public function testOnlyBusinessChecklistsCanBeEdited(): void
    {
        $fake = new FakeTelegram();
        $message = $fake->textMessage('hi')->event;
        self::assertInstanceOf(MessageReceived::class, $message);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only checklists of business accounts can be edited.');

        $fake->telegram()->bot()->editChecklist($message->message, new ChecklistMessage('T', [new ChecklistItem(1, 'a')]));
    }

    public function testQuizNeedsOptions(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A poll has at least one option.');

        // @phpstan-ignore argument.type (no options is the point, checked at run time)
        PollMessage::quiz('Q', [], 0);
    }

    public function testEditedChatMessageMustComeBack(): void
    {
        $fake = (new FakeTelegram())->willReturn('editMessageText', true);

        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('Telegram did not return the edited message.');

        $fake->telegram()->bot()->editText(new ChatMessage(new ChatId(-100), new MessageId(1)), 'hi');
    }

    public function testGameScoreOnAChatMessageMustComeBack(): void
    {
        $fake = (new FakeTelegram())->willReturn('setGameScore', true);

        $this->expectException(MappingException::class);

        $fake->telegram()->bot()->setGameScore(new ChatMessage(new ChatId(-100), new MessageId(1)), 7, 10);
    }

    public function testMigrationWithoutTargetIsAnError(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('migrate_to_chat_id is missing.');

        (new ChatMigratedException('sendMessage', 400, 'Bad Request: group chat was upgraded'))->getMigrateToChatId();
    }

    public function testObjectExpectedButScalarGiven(): void
    {
        $this->expectException(HydrationException::class);
        $this->expectExceptionMessage('Unexpected value at $.chat: Chat expected, int given.');

        Wire::hydrate(['message_id' => 1, 'date' => 1, 'chat' => 5], W\Message::class);
    }

    public function testNoAlternativeOfAUnionFits(): void
    {
        $this->expectException(HydrationException::class);
        $this->expectExceptionMessage('Unexpected value at $.text: RichText expected, int given.');

        Wire::hydrate(['type' => 'paragraph', 'text' => 5], W\RichBlock::class);
    }

    public function testInvalidTonWalletBalanceIsAMappingError(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('Invalid TON wallet balance.');

        Mappers::graph()->chats()->info(Wire::hydrate([
            'id' => 7, 'type' => 'private', 'accent_color_id' => 0, 'max_reaction_count' => 1,
            'accepted_gift_types' => ['unlimited_gifts' => true, 'limited_gifts' => true, 'unique_gifts' => true, 'premium_subscription' => true, 'gifts_from_channels' => true],
            'ton_wallet_card' => ['address' => 'EQ', 'amount' => 'lots', 'stickers' => []],
        ], W\ChatFullInfo::class));
    }

    public function testUnknownPassportElementKeepsTheMessage(): void
    {
        $content = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['passport_data' => [
            'data' => [['type' => 'alien_registration', 'hash' => 'h']],
            'credentials' => ['data' => 'd', 'hash' => 'h', 'secret' => 's'],
        ]]), W\Message::class))->content;

        self::assertInstanceOf(UnsupportedContent::class, $content);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidTypes(): iterable
    {
        yield 'unclosed' => ['list<int'];
        yield 'unopened' => ['list<int>>'];
        yield 'empty alternative' => ['int||string'];
        yield 'closed before opened' => ['>int<'];
    }

    #[DataProvider('invalidTypes')]
    public function testInvalidTypeExpressionsAreRefused(string $expression): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Invalid type expression "%s".', $expression));

        Wire::schema()->parseType($expression);
    }
}
