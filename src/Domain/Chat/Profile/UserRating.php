<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Chat\Profile;

/**
 * A user's rating level and points.
 */
final readonly class UserRating
{
    /**
     * @param int $currentLevelRating points at which the current level starts
     * @param ?int $nextLevelRating points needed for the next level; null at the top level
     */
    public function __construct(
        public int $level,
        public int $rating,
        public int $currentLevelRating,
        public ?int $nextLevelRating = null,
    ) {}
}
