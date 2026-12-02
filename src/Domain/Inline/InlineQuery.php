<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The user typed "@bot query"; answer with Bot::answerInlineQuery().
 */
final readonly class InlineQuery
{
    /**
     * @param string $query text of the query, up to 256 characters; may be empty
     * @param string $offset the next page requested, as given in {@see InlineAnswer::nextPage()}; empty for the first page
     * @param ?InlineChatType $chatType null when the chat type cannot be determined (e.g. a secret chat)
     * @param ?GeoPoint $location only for bots that request the user location
     */
    public function __construct(
        public InlineQueryId $id,
        public User $from,
        public string $query,
        public string $offset,
        public ?InlineChatType $chatType,
        public ?GeoPoint $location,
    ) {}

    public function isFirstPage(): bool
    {
        return $this->offset === '';
    }
}
