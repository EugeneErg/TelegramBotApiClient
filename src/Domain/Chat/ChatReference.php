<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat;

/**
 * Addresses a chat: by numeric id ({@see ChatId}) or by public username ({@see ChatUsername}).
 *
 * @phpstan-sealed ChatId|ChatUsername
 */
interface ChatReference {}
