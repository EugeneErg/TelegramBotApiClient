<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollKind;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use InvalidArgumentException;

/**
 * A poll or a quiz to send. Create it with {@see regular()} or {@see quiz()} and adjust it
 * with the with*() methods; every variant is validated against the Bot API rules.
 *
 *     PollMessage::regular('Lunch?', 'Pizza', 'Sushi')->notAnonymous()->allowMultipleAnswers();
 *     PollMessage::quiz('2 + 2 = ?', ['3', '4', '5'], correct: 1)->withExplanation('Basic arithmetic');
 */
final readonly class PollMessage implements OutgoingContent
{
    private const MAX_OPTIONS = 12;
    private const MAX_COUNTRIES = 12;
    private const MIN_OPEN_PERIOD = 5;
    private const MAX_OPEN_PERIOD = 2628000;

    /**
     * @param non-empty-list<PollChoice> $options
     * @param list<int> $correctOptions
     * @param list<string> $countryCodes
     */
    private function __construct(
        public MessageText $question,
        public array $options,
        public PollKind $kind,
        public array $correctOptions = [],
        public bool $isAnonymous = true,
        public bool $allowsMultipleAnswers = false,
        public ?bool $allowsRevoting = null,
        public bool $shuffleOptions = false,
        public bool $allowsAddingOptions = false,
        public bool $hidesResultsUntilClosed = false,
        public bool $membersOnly = false,
        public array $countryCodes = [],
        public Duration|DateTimeImmutable|null $closing = null,
        public bool $isClosed = false,
        public ?MessageText $description = null,
        public ?PollMedia $media = null,
        public ?MessageText $explanation = null,
        public ?PollMedia $explanationMedia = null,
    ) {
        if ($this->question->parseMode === null && mb_strlen($this->question->text, 'UTF-8') > 300) {
            throw new InvalidArgumentException('A poll question must be 1-300 characters long.');
        }

        if (count($options) > self::MAX_OPTIONS) {
            throw new InvalidArgumentException(sprintf('A poll has 1-%d options.', self::MAX_OPTIONS));
        }

        if ($kind === PollKind::Quiz) {
            $this->assertCorrectOptions($correctOptions, count($options));

            if ($allowsAddingOptions) {
                throw new InvalidArgumentException('Options cannot be added to a quiz.');
            }
        } elseif ($correctOptions !== [] || $explanation !== null || $explanationMedia !== null) {
            throw new InvalidArgumentException('Only a quiz has correct options and an explanation.');
        }

        if ($allowsAddingOptions && $isAnonymous) {
            throw new InvalidArgumentException('Options cannot be added to an anonymous poll.');
        }

        if ($explanation !== null && $explanation->parseMode === null && mb_strlen($explanation->text, 'UTF-8') > 200) {
            throw new InvalidArgumentException('A quiz explanation must be at most 200 characters long.');
        }

        if ($description !== null && $description->parseMode === null && mb_strlen($description->text, 'UTF-8') > 1024) {
            throw new InvalidArgumentException('A poll description must be at most 1024 characters long.');
        }

        if ($closing instanceof Duration && ($closing->seconds < self::MIN_OPEN_PERIOD || $closing->seconds > self::MAX_OPEN_PERIOD)) {
            throw new InvalidArgumentException(sprintf('A poll can be open for %d-%d seconds.', self::MIN_OPEN_PERIOD, self::MAX_OPEN_PERIOD));
        }

        if (count($countryCodes) > self::MAX_COUNTRIES) {
            throw new InvalidArgumentException(sprintf('At most %d countries can be allowed to vote.', self::MAX_COUNTRIES));
        }

        foreach ($countryCodes as $code) {
            if (preg_match('/^[A-Z]{2}$/D', $code) !== 1) {
                throw new InvalidArgumentException(sprintf('"%s" is not an ISO 3166-1 alpha-2 country code (or "FT").', $code));
            }
        }
    }

    public static function regular(MessageText|string $question, PollChoice|string $first, PollChoice|string ...$others): self
    {
        return new self(MessageText::of($question), self::choices([$first, ...array_values($others)]), PollKind::Regular);
    }

    /**
     * @param non-empty-list<PollChoice|string> $options
     * @param int ...$correct 0-based indexes of the correct options, in increasing order
     */
    public static function quiz(MessageText|string $question, array $options, int ...$correct): self
    {
        return new self(MessageText::of($question), self::choices($options), PollKind::Quiz, array_values($correct), allowsRevoting: false);
    }

    /**
     * Shows who voted for what; the bot then receives votes as updates.
     */
    public function notAnonymous(): self
    {
        return $this->with(['isAnonymous' => false]);
    }

    public function allowMultipleAnswers(): self
    {
        return $this->with(['allowsMultipleAnswers' => true]);
    }

    /**
     * By default regular polls allow changing the vote and quizzes do not.
     */
    public function allowRevoting(bool $allow = true): self
    {
        return $this->with(['allowsRevoting' => $allow]);
    }

    public function shuffleOptions(): self
    {
        return $this->with(['shuffleOptions' => true]);
    }

    /**
     * Lets voters add their own options; requires a non-anonymous regular poll.
     */
    public function allowAddingOptions(): self
    {
        return $this->with(['allowsAddingOptions' => true]);
    }

    public function hideResultsUntilClosed(): self
    {
        return $this->with(['hidesResultsUntilClosed' => true]);
    }

    /**
     * Only users who have been chat members for more than 24 hours can vote; for channels only.
     */
    public function membersOnly(): self
    {
        return $this->with(['membersOnly' => true]);
    }

    /**
     * Only users from these countries can vote ("FT" for anonymous numbers); for channels only.
     */
    public function onlyFromCountries(string $first, string ...$others): self
    {
        return $this->with(['countryCodes' => [$first, ...array_values($others)]]);
    }

    public function closeAfter(Duration $period): self
    {
        return $this->with(['closing' => $period]);
    }

    /**
     * The moment must be 5 seconds to about a month in the future.
     */
    public function closeAt(DateTimeImmutable $moment): self
    {
        return $this->with(['closing' => $moment]);
    }

    /**
     * Sends the poll already closed, e.g. as a preview.
     */
    public function closed(): self
    {
        return $this->with(['isClosed' => true]);
    }

    public function withDescription(MessageText|string $description, ?PollMedia $media = null): self
    {
        return $this->with(['description' => MessageText::of($description), 'media' => $media]);
    }

    public function withMedia(PollMedia $media): self
    {
        return $this->with(['media' => $media]);
    }

    /**
     * Shown when a user chooses a wrong answer of a quiz.
     */
    public function withExplanation(MessageText|string $explanation, ?PollMedia $media = null): self
    {
        return $this->with(['explanation' => MessageText::of($explanation), 'explanationMedia' => $media]);
    }

    public function isQuiz(): bool
    {
        return $this->kind === PollKind::Quiz;
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function with(array $changes): self
    {
        /** @phpstan-ignore argument.type (the properties are the constructor parameters) */
        return new self(...[...get_object_vars($this), ...$changes]);
    }

    /**
     * @param list<PollChoice|string> $options
     *
     * @return non-empty-list<PollChoice>
     */
    private static function choices(array $options): array
    {
        Elements::check($options, 'Poll options', PollChoice::class, 'string');
        $choices = array_map(PollChoice::of(...), $options);

        return $choices !== [] ? $choices : throw new InvalidArgumentException('A poll has at least one option.');
    }

    /**
     * @param list<int> $correct
     */
    private function assertCorrectOptions(array $correct, int $optionCount): void
    {
        if ($correct === []) {
            throw new InvalidArgumentException('A quiz needs at least one correct option.');
        }

        $previous = -1;

        foreach ($correct as $index) {
            if ($index <= $previous || $index >= $optionCount) {
                throw new InvalidArgumentException('Correct options must be increasing indexes of existing options.');
            }

            $previous = $index;
        }
    }
}
