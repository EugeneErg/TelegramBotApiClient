<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;

/**
 * A service message about a change in the chat, not written by a user.
 */
interface ServiceEvent extends MessageContent {}
