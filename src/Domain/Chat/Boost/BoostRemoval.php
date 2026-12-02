<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;

final readonly class BoostRemoval
{
    public function __construct(
        public Chat $chat,
        public BoostId $id,
        public DateTimeImmutable $removedAt,
        public BoostSource $source,
    ) {}
}
