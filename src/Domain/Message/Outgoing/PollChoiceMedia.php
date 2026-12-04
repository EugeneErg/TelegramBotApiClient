<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

/**
 * Media for a poll option: {@see PhotoMessage}, {@see VideoMessage}, {@see AnimationMessage}, {@see LivePhotoMessage},
 * {@see StickerMessage}, {@see LocationMessage}, {@see VenueMessage}, {@see LinkAttachment}.
 *
 * @phpstan-sealed AnimationMessage|LinkAttachment|LivePhotoMessage|LocationMessage|PhotoMessage|StickerMessage|VenueMessage|VideoMessage
 */
interface PollChoiceMedia {}
