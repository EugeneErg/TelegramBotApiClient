<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Serialization;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ScalarType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeParser;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\UnionType;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TypeParserTest extends TestCase
{
    public function testParsesScalarsAndNames(): void
    {
        $parser = new TypeParser();

        self::assertSame(ScalarType::Int, $parser->parse('int'));
        self::assertSame(ScalarType::True, $parser->parse('true'));
        self::assertEquals(new NamedType('Message'), $parser->parse('Message'));
    }

    public function testParsesNestedListsAndUnions(): void
    {
        $type = (new TypeParser())->parse('list<list<InlineKeyboardButton>>|int|string');

        self::assertInstanceOf(UnionType::class, $type);
        self::assertCount(3, $type->types);
        self::assertInstanceOf(ListType::class, $type->types[0]);
        self::assertSame('list<list<InlineKeyboardButton>>|int|string', $type->describe());
    }

    public function testCachesParsedTypes(): void
    {
        $parser = new TypeParser();

        self::assertSame($parser->parse('list<User>'), $parser->parse('list<User>'));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidExpressions(): iterable
    {
        yield [''];
        yield ['list<int'];
        yield ['int>'];
        yield ['int||string'];
        yield ['lowercase'];
        yield ['Bad Name'];
    }

    #[DataProvider('invalidExpressions')]
    public function testRejectsInvalidExpressions(string $expression): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new TypeParser())->parse($expression);
    }
}
