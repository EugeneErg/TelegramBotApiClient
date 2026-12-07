<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Poll;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Media;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use InvalidArgumentException;

/**
 * A poll or a quiz as received in a message or in a poll update.
 */
final readonly class Poll
{
    /** @var non-empty-list<PollOption> */
    public array $options;

    /**
     * @param list<PollOption> $options in the order shown to users; indexes are used in votes
     * @param list<string> $countryCodes ISO 3166-1 alpha-2 codes of countries allowed to vote; empty means any
     * @param list<int> $correctOptions indexes of correct options; known only for closed quizzes
     *                                  or quizzes sent by the bot
     * @param ?FormattedText $description for polls inside messages only
     */
    public function __construct(
        public PollId $id,
        public FormattedText $question,
        array $options,
        public PollKind $kind,
        public int $totalVoterCount = 0,
        public bool $isClosed = false,
        public bool $isAnonymous = true,
        public bool $allowsMultipleAnswers = false,
        public bool $allowsRevoting = false,
        public bool $membersOnly = false,
        public array $countryCodes = [],
        public array $correctOptions = [],
        public ?FormattedText $explanation = null,
        public ?Media $explanationMedia = null,
        public ?Duration $openPeriod = null,
        public ?DateTimeImmutable $closesAt = null,
        public ?FormattedText $description = null,
        public ?Media $media = null,
    ) {
        Elements::check($options, 'Poll options', PollOption::class);
        Elements::check($countryCodes, 'Poll country codes', 'string');
        Elements::check($correctOptions, 'Poll correct options', 'int');

        if ($options === []) {
            throw new InvalidArgumentException('A poll has at least one option.');
        }

        $this->options = array_values($options);
    }

    public function isQuiz(): bool
    {
        return $this->kind === PollKind::Quiz;
    }

    public function option(int $index): ?PollOption
    {
        return $this->options[$index] ?? null;
    }

    public function optionById(PollOptionId $id): ?PollOption
    {
        foreach ($this->options as $option) {
            if ($option->id->equals($id)) {
                return $option;
            }
        }

        return null;
    }

    /**
     * @return list<PollOption>
     */
    public function correctAnswers(): array
    {
        return array_values(array_filter(array_map($this->option(...), $this->correctOptions)));
    }
}
