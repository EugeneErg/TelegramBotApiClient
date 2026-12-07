<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\ChatSender;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class PollMapper
{
    public function __construct(
        private UserMapper $users,
        private TextMapper $texts,
        private MediaMapper $media,
    ) {}

    public function poll(W\Poll $poll): Poll\Poll
    {
        $kind = Poll\PollKind::tryFrom($poll->type)
            ?? throw MappingException::because(sprintf('Unknown poll type "%s".', $poll->type));

        return new Poll\Poll(
            id: new Poll\PollId($poll->id),
            question: $this->texts->formatted($poll->question, $poll->questionEntities),
            options: array_map($this->option(...), $poll->options),
            kind: $kind,
            totalVoterCount: $poll->totalVoterCount,
            isClosed: $poll->isClosed,
            isAnonymous: $poll->isAnonymous,
            allowsMultipleAnswers: $poll->allowsMultipleAnswers,
            allowsRevoting: $poll->allowsRevoting,
            membersOnly: $poll->membersOnly,
            countryCodes: $poll->countryCodes ?? [],
            correctOptions: $poll->correctOptionIds ?? [],
            explanation: $this->texts->optional($poll->explanation, $poll->explanationEntities),
            explanationMedia: $poll->explanationMedia === null ? null : $this->media->pollMedia($poll->explanationMedia),
            openPeriod: $poll->openPeriod === null ? null : Duration::seconds($poll->openPeriod),
            closesAt: $poll->closeDate === null ? null : UserMapper::date($poll->closeDate),
            description: $this->texts->optional($poll->description, $poll->descriptionEntities),
            media: $poll->media === null ? null : $this->media->pollMedia($poll->media),
        );
    }

    private function option(W\PollOption $option): Poll\PollOption
    {
        return new Poll\PollOption(
            new Poll\PollOptionId($option->persistentId),
            $this->texts->formatted($option->text, $option->textEntities),
            $option->voterCount,
            $option->media === null ? null : $this->media->pollMedia($option->media),
            match (true) {
                $option->addedByChat !== null => new ChatSender($this->users->chat($option->addedByChat)),
                $option->addedByUser !== null => new UserSender($this->users->user($option->addedByUser)),
                default => null,
            },
            $option->additionDate === null ? null : UserMapper::date($option->additionDate),
        );
    }

    public function answer(W\PollAnswer $answer): Poll\PollAnswer
    {
        $voter = match (true) {
            $answer->voterChat !== null => $this->users->chat($answer->voterChat),
            $answer->user !== null => $this->users->user($answer->user),
            default => throw MappingException::because('A poll answer has neither a user nor a chat.'),
        };

        return new Poll\PollAnswer(
            new Poll\PollId($answer->pollId),
            $voter,
            $answer->optionIds,
            array_map(static fn(string $id): Poll\PollOptionId => new Poll\PollOptionId($id), $answer->optionPersistentIds),
        );
    }
}
