<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LinkAttachment;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollChoice;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollId;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollKind;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOption;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PollTest extends TestCase
{
    public function testRegularPollIsImmutable(): void
    {
        $poll = PollMessage::regular('Lunch?', 'Pizza', new PollChoice('Sushi', new LinkAttachment('https://example.com/sushi')));
        $public = $poll->notAnonymous()->allowMultipleAnswers()->allowAddingOptions()->closeAfter(Duration::minutes(10));

        self::assertTrue($poll->isAnonymous);
        self::assertFalse($public->isAnonymous);
        self::assertTrue($public->allowsMultipleAnswers);
        self::assertTrue($public->allowsAddingOptions);
        self::assertEquals(Duration::minutes(10), $public->closing);
        self::assertSame('Pizza', $public->options[0]->text->text);
        self::assertNotNull($public->options[1]->media);
        self::assertFalse($public->isQuiz());
    }

    public function testClosingIsEitherPeriodOrDate(): void
    {
        $date = new DateTimeImmutable('+1 hour');
        $poll = PollMessage::regular('Q', 'A')->closeAfter(Duration::minutes(5))->closeAt($date);

        self::assertSame($date, $poll->closing);
    }

    public function testQuiz(): void
    {
        $quiz = PollMessage::quiz('2 + 2 = ?', ['3', '4', '5'], 1)
            ->withExplanation('Basic arithmetic', new PhotoMessage(new FileId('chalkboard')));

        self::assertTrue($quiz->isQuiz());
        self::assertSame([1], $quiz->correctOptions);
        self::assertFalse($quiz->allowsRevoting);
        self::assertSame('Basic arithmetic', $quiz->explanation?->text);
    }

    public function testQuizNeedsCorrectOptions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::quiz('Q', ['A', 'B']);
    }

    public function testCorrectOptionsMustExistAndIncrease(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::quiz('Q', ['A', 'B', 'C'], 2, 1);
    }

    public function testCorrectOptionOutOfRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::quiz('Q', ['A', 'B'], 2);
    }

    public function testOnlyQuizHasExplanation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::regular('Q', 'A')->withExplanation('Why');
    }

    public function testAddingOptionsRequiresNonAnonymousPoll(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('anonymous');

        PollMessage::regular('Q', 'A')->allowAddingOptions();
    }

    public function testAddingOptionsNotForQuiz(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::quiz('Q', ['A', 'B'], 0)->notAnonymous()->allowAddingOptions();
    }

    public function testAtMostTwelveOptions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::regular('Q', ...array_map('strval', range(1, 13)));
    }

    public function testOptionTextLength(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PollChoice(str_repeat('a', 101));
    }

    public function testOpenPeriodRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PollMessage::regular('Q', 'A')->closeAfter(Duration::seconds(3));
    }

    public function testCountryCodes(): void
    {
        self::assertSame(['DE', 'FT'], PollMessage::regular('Q', 'A')->onlyFromCountries('DE', 'FT')->countryCodes);

        $this->expectException(InvalidArgumentException::class);
        PollMessage::regular('Q', 'A')->onlyFromCountries('germany');
    }

    public function testLinksMustBeHttp(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LinkAttachment('tg://resolve?domain=x');
    }

    public function testReceivedPollHelpers(): void
    {
        $option = static fn(string $id, string $text): PollOption => new PollOption(new PollOptionId($id), new FormattedText($text), 0);
        $poll = new Poll(new PollId('p'), new FormattedText('Q'), [$option('a', 'A'), $option('b', 'B')], PollKind::Quiz, correctOptions: [1]);

        self::assertTrue($poll->isQuiz());
        self::assertSame('B', $poll->correctAnswers()[0]->text->value);
        self::assertSame('A', $poll->optionById(new PollOptionId('a'))?->text->value);
        self::assertNull($poll->option(5));
    }
}
