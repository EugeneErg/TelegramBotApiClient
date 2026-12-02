<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;

use DateTimeImmutable;

final readonly class ChatBoost
{
    public function __construct(
        public BoostId $id,
        public DateTimeImmutable $addedAt,
        public DateTimeImmutable $expiresAt,
        public BoostSource $source,
    ) {}
}
