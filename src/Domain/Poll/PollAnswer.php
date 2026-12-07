<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Poll;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A vote in a non-anonymous poll; an empty choice means the vote was retracted.
 */
final readonly class PollAnswer
{
    /**
     * @param User|Chat $voter the user, or the chat when an anonymous administrator voted on its behalf
     * @param list<int> $optionIndexes 0-based indexes of the chosen options
     * @param list<PollOptionId> $optionIds identifiers of the chosen options
     */
    public function __construct(
        public PollId $pollId,
        public User|Chat $voter,
        public array $optionIndexes,
        public array $optionIds,
    ) {
        Elements::check($optionIndexes, 'Poll answer option indexes', 'int');
        Elements::check($optionIds, 'Poll answer option ids', PollOptionId::class);
    }

    public function isRetracted(): bool
    {
        return $this->optionIds === [] && $this->optionIndexes === [];
    }
}
