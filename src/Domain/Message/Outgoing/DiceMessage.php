<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\DiceEmoji;

/**
 * An animated emoji with a random value, chosen by Telegram.
 */
final readonly class DiceMessage implements OutgoingContent
{
    public function __construct(public DiceEmoji $emoji = DiceEmoji::Die) {}
}
