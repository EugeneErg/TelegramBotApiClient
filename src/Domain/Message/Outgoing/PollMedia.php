<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

/**
 * Media for a poll description or a quiz explanation: {@see PhotoMessage}, {@see VideoMessage},
 * {@see AnimationMessage}, {@see LivePhotoMessage}, {@see AudioMessage}, {@see DocumentMessage}, {@see LocationMessage}, {@see VenueMessage}.
 *
 * @phpstan-sealed AnimationMessage|AudioMessage|DocumentMessage|LivePhotoMessage|LocationMessage|PhotoMessage|VenueMessage|VideoMessage
 */
interface PollMedia {}
