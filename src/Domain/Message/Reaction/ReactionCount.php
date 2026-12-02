<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Reaction;

final readonly class ReactionCount
{
    public function __construct(
        public Reaction $reaction,
        public int $count,
    ) {}
}
