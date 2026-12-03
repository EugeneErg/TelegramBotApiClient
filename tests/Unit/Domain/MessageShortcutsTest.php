<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Message\ChatMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Message;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Update\CallbackQueryReceived;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class MessageShortcutsTest extends TestCase
{
    public function testIsCommand(): void
    {
        $message = $this->message('/Start@my_bot ref', [['type' => 'bot_command', 'offset' => 0, 'length' => 13]]);

        self::assertTrue($message->isCommand('start'));
        self::assertTrue($message->isCommand('help', '/start'));
        self::assertFalse($message->isCommand('help'));
        self::assertFalse($this->message('start')->isCommand('start'));
    }

    public function testCallbackQueryMessage(): void
    {
        $inChat = $this->pressedOn(['message' => Fixtures::message(5)]);
        self::assertEquals(new ChatMessage(new ChatId(42), new MessageId(5)), $inChat);

        $inline = $this->pressedOn(['inline_message_id' => 'abc']);
        self::assertEquals(new InlineMessageId('abc'), $inline);
    }

    /**
     * @param list<array<string, mixed>> $entities
     */
    private function message(string $text, array $entities = []): Message
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['text' => $text, 'entities' => $entities]), W\Message::class));
    }

    /**
     * @param array<string, mixed> $origin
     */
    private function pressedOn(array $origin): ChatMessage|InlineMessageId
    {
        $update = Mappers::updates()->update(Wire::hydrate(Fixtures::update(1, ['callback_query' => $origin + [
            'id' => 'q', 'from' => Fixtures::user(), 'chat_instance' => 'ci', 'data' => 'x',
        ]]), W\Update::class));
        self::assertInstanceOf(CallbackQueryReceived::class, $update->event);

        return $update->event->query->message();
    }
}
