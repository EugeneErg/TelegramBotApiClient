<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Bot;

/**
 * Which share of chosen inline results the bot receives as {@see \EugeneErg\TelegramBotApiClient\Domain\Update\InlineResultChosen}.
 */
enum InlineFeedback: int
{
    case Off = 0;
    case All = 1;
    case OneInTen = 10;
    case OneInHundred = 100;
    case OneInThousand = 1000;
}
