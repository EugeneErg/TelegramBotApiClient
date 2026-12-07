<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;

final readonly class Giveaway implements MessageContent
{
    /**
     * @param non-empty-list<Chat> $chats users must subscribe to them to take part
     * @param list<string> $countryCodes ISO 3166-1 alpha-2 codes of eligible countries; empty for any
     */
    public function __construct(
        public array $chats,
        public DateTimeImmutable $winnersSelectedAt,
        public int $winnerCount,
        public bool $onlyNewMembers = false,
        public bool $publicWinners = false,
        public ?string $prizeDescription = null,
        public array $countryCodes = [],
        public ?int $prizeStars = null,
        public ?int $premiumMonths = null,
    ) {
        Elements::check($chats, 'Giveaway chats', Chat::class);
        Elements::check($countryCodes, 'Giveaway country codes', 'string');
    }
}
