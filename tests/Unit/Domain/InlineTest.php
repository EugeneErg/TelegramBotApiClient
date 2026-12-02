<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineResultsButton;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Photo;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Sticker;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Thumbnail;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InlineTest extends TestCase
{
    public function testAnswerIsImmutable(): void
    {
        $answer = InlineAnswer::of(new Article('a', 'Title', new TextMessage('Hi')));
        $tuned = $answer->cachedFor(Duration::minutes(1))->personal()->nextPage('20')->withButton(InlineResultsButton::start('Log in', 'login'));

        self::assertNull($answer->cacheTime);
        self::assertFalse($answer->personal);
        self::assertSame(60, $tuned->cacheTime?->seconds);
        self::assertTrue($tuned->personal);
        self::assertSame('20', $tuned->nextOffset);
        self::assertSame('login', $tuned->button?->startParameter?->value);
        self::assertCount(1, $tuned->results);
    }

    public function testEmptyAnswerIsAllowed(): void
    {
        self::assertSame([], InlineAnswer::of()->results);
    }

    public function testPrimitivesAreAcceptedWhereUnambiguous(): void
    {
        $photo = Photo::fromUrl('p', 'https://example.com/a.jpg', 'https://example.com/t.jpg', caption: 'Cat');

        self::assertTrue($photo->id->equals(new InlineResultId('p')));
        self::assertSame('https://example.com/a.jpg', $photo->photo instanceof FileId ? null : $photo->photo->value);
        self::assertSame('Cat', $photo->caption?->text);
        self::assertInstanceOf(FileId::class, Photo::cached('c', new FileId('f'))->photo);
    }

    /**
     * @return iterable<string, array{callable(): mixed}>
     */
    public static function invalid(): iterable
    {
        $article = static fn(string $id): Article => new Article($id, 'T', new TextMessage('x'));

        yield 'empty id' => [static fn() => new InlineResultId('')];
        yield 'id over 64 bytes' => [static fn() => new InlineResultId(str_repeat('я', 33))];
        yield 'too many results' => [static fn() => InlineAnswer::of(...array_map(static fn(int $i): Article => $article((string) $i), range(1, 51)))];
        yield 'duplicate ids' => [static fn() => InlineAnswer::of($article('a'), $article('a'))];
        yield 'empty next offset' => [static fn() => InlineAnswer::of()->nextPage('')];
        yield 'next offset over 64 bytes' => [static fn() => InlineAnswer::of()->nextPage(str_repeat('1', 65))];
        yield 'start parameter with spaces' => [static fn() => InlineResultsButton::start('Go', 'log in')];
        yield 'empty button text' => [static fn() => InlineResultsButton::start('', 'login')];
        yield 'web app over http' => [static fn() => InlineResultsButton::webApp('Open', 'http://example.com')];
        yield 'tg url for a file' => [static fn() => Photo::fromUrl('p', 'tg://photo', 'https://example.com/t.jpg')];
        yield 'zero thumbnail size' => [static fn() => new Thumbnail('https://example.com/t.jpg', 0, 10)];
        yield 'empty sticker id' => [static fn() => new Sticker('s', new FileId(''))];
    }

    /**
     * @param callable(): mixed $create
     */
    #[DataProvider('invalid')]
    public function testRejectsInvalidValues(callable $create): void
    {
        $this->expectException(InvalidArgumentException::class);

        $create();
    }
}
