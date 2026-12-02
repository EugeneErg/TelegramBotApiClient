<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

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
        self::assertSame(18, FormattedText::utf16Length($text->text));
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

    public function testLeadingCommand(): void
    {
        self::assertSame('/start', (new FormattedText('/start@my_bot payload', new BotCommand(0, 13)))->leadingCommand());
        self::assertNull((new FormattedText('hi /start', new BotCommand(3, 6)))->leadingCommand());
        self::assertNull((new FormattedText('hi'))->leadingCommand());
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
