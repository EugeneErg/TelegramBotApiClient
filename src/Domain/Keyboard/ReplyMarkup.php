<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Keyboard;

/**
 * Interface attached to a sent message: an inline keyboard, a reply keyboard,
 * removal of the reply keyboard, or a forced reply.
 *
 * @phpstan-sealed \EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard|\EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ForceReply|\EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\RemoveKeyboard|\EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard
 */
interface ReplyMarkup {}
