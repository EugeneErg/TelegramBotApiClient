<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Story;

/**
 * Content of a story: {@see StoryPhoto} or {@see StoryVideo}. Stories are always uploaded.
 *
 * @phpstan-sealed StoryPhoto|StoryVideo
 */
interface StoryMedia {}
