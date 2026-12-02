<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Update;

use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQuery;

/**
 * The user typed "@bot query"; answer with Bot::answerInlineQuery().
 */
final readonly class InlineQueryReceived implements UpdateEvent
{
    public function __construct(public InlineQuery $query) {}
}
