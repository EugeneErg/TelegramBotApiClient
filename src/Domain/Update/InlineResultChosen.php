<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Inline\ChosenInlineResult;

/**
 * The user chose a result of an inline query and it was sent. Requires inline feedback to be enabled in @BotFather.
 */
final readonly class InlineResultChosen implements UpdateEvent
{
    public function __construct(public ChosenInlineResult $result) {}
}
