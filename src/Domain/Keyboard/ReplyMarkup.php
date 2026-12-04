<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard;

use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ForceReply;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RemoveKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;

/**
 * Interface attached to a sent message: an inline keyboard, a reply keyboard,
 * removal of the reply keyboard, or a forced reply.
 *
 * @phpstan-sealed InlineKeyboard|ForceReply|RemoveKeyboard|ReplyKeyboard
 */
interface ReplyMarkup {}
