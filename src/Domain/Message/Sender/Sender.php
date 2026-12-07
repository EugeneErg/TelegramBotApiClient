<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Sender;

/**
 * Who sent a message: a user ({@see UserSender}) or a chat on whose behalf it was sent ({@see ChatSender}).
 *
 * @phpstan-sealed ChatSender|UserSender
 */
interface Sender {}
