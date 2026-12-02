<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Inline;

use DateTimeImmutable;

/**
 * A message a Mini App user can share; see Bot::savePreparedInlineMessage().
 */
final readonly class PreparedInlineMessage
{
    public function __construct(
        public PreparedInlineMessageId $id,
        public DateTimeImmutable $expiresAt,
    ) {}
}
