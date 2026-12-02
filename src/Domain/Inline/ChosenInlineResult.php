<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * The user chose a result and it was sent. Requires inline feedback to be enabled in @BotFather.
 */
final readonly class ChosenInlineResult
{
    /**
     * @param ?InlineMessageId $inlineMessageId set only if the message has an inline keyboard; use it to edit the message
     */
    public function __construct(
        public InlineResultId $resultId,
        public User $from,
        public string $query,
        public ?GeoPoint $location,
        public ?InlineMessageId $inlineMessageId,
    ) {}
}
