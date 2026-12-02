<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\Bold;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\Italic;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Text\ParseMode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase
{
    public function testEntityOffsetsAreUtf16(): void
    {
        // "👍" takes two UTF-16 code units, "ж" one.
        $text = new FormattedText('👍 жирный и курсив', new Bold(3, 6), new Italic(12, 6));

        self::assertSame('жирный', $text->substring($text->entities[0]));
        self::assertSame('курсив', $text->substring($text->entities[1]));
        self::assertSame(18, FormattedText::utf16Length($text->value));
        self::assertSame('👍 жирный и курсив', (string) $text);
    }

    public function testRejectsEntityOutsideText(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FormattedText('abc', new Bold(2, 5));
    }

    public function testRejectsEmptyEntity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Bold(0, 0);
    }

    public function testEntitiesOfKind(): void
    {
        $text = new FormattedText('/start now', new BotCommand(0, 6), new Bold(7, 3));

        self::assertEquals([new Bold(7, 3)], $text->entitiesOf(Bold::class));
    }

    public function testCommand(): void
    {
        $command = (new FormattedText('/Start@my_bot  ref-42 x', new BotCommand(0, 13)))->command();

        self::assertNotNull($command);
        self::assertSame('Start', $command->name);
        self::assertSame('ref-42 x', $command->arguments);
        self::assertSame('my_bot', $command->addressee?->value);
        self::assertTrue($command->is('start'));
        self::assertTrue($command->is('/START'));
        self::assertTrue($command->isFor(new ChatUsername('My_Bot')));
        self::assertFalse($command->isFor(new ChatUsername('other_bot')));
    }

    public function testCommandMustStartTheText(): void
    {
        self::assertNull((new FormattedText('hi /start', new BotCommand(3, 6)))->command());
        self::assertNull((new FormattedText('hi'))->command());
    }

    public function testCommandWithoutArguments(): void
    {
        $command = (new FormattedText('/help', new BotCommand(0, 5)))->command();

        self::assertSame('help', $command?->name);
        self::assertSame('', $command->arguments);
        self::assertNull($command->addressee);
        self::assertTrue($command->isFor(new ChatUsername('any_bot')));
    }

    public function testMessageTextForms(): void
    {
        $html = MessageText::html('<b>x</b>');
        $entities = MessageText::withEntities('x', new Bold(0, 1));

        self::assertSame(ParseMode::Html, $html->parseMode);
        self::assertSame([], $html->entities);
        self::assertNull($entities->parseMode);
        self::assertCount(1, $entities->entities);
        self::assertSame(ParseMode::MarkdownV2, MessageText::markdownV2('*x*')->parseMode);
        self::assertNull(MessageText::plain('x')->parseMode);
    }

    public function testStringIsPlainText(): void
    {
        self::assertNull(MessageText::of('<b>x</b>')->parseMode);
        self::assertSame(ParseMode::Html, MessageText::of(MessageText::html('<b>x</b>'))->parseMode);
    }

    public function testMessageTextMustNotBeBlank(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MessageText::plain('   ');
    }

    public function testEscaping(): void
    {
        self::assertSame('a &lt;b&gt; &amp; "c"', MessageText::escapeHtml('a <b> & "c"'));
        self::assertSame('1\\.5 \\* \\(x\\)\\!', MessageText::escapeMarkdownV2('1.5 * (x)!'));
    }
}
