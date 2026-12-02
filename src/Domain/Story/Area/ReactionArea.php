<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story\Area;

use EugeneErg\TelegramBotApiClient\Domain\Message\Reaction\Reaction;

/**
 * A suggested reaction.
 */
final readonly class ReactionArea implements AreaKind
{
    public function __construct(
        public Reaction $reaction,
        public bool $dark = false,
        public bool $flipped = false,
    ) {}
}
