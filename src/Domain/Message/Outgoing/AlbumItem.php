<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

/**
 * An element of an {@see Album}: {@see PhotoMessage}, {@see VideoMessage}, {@see AudioMessage} or {@see DocumentMessage}.
 *
 * @phpstan-sealed AudioMessage|DocumentMessage|LivePhotoMessage|PhotoMessage|VideoMessage
 */
interface AlbumItem {}
