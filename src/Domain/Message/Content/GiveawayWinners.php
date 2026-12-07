<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * Winners of a giveaway with public winners.
 */
final readonly class GiveawayWinners implements MessageContent
{
    /**
     * @param list<User> $winners up to 100 of them
     */
    public function __construct(
        public Chat $chat,
        public MessageId $giveawayMessage,
        public DateTimeImmutable $winnersSelectedAt,
        public int $winnerCount,
        public array $winners,
        public ?int $additionalChatCount = null,
        public ?int $prizeStars = null,
        public ?int $premiumMonths = null,
        public ?int $unclaimedPrizeCount = null,
        public bool $onlyNewMembers = false,
        public bool $refunded = false,
        public ?string $prizeDescription = null,
    ) {
        Elements::check($winners, 'Giveaway winners winners', User::class);
    }
}
