<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content;

/**
 * One item of paid media: {@see PaidMediaPreview} before the purchase, {@see PaidMediaPhoto} or {@see PaidMediaVideo} after it.
 *
 * @phpstan-sealed PaidMediaLivePhoto|PaidMediaPhoto|PaidMediaPreview|PaidMediaVideo
 */
interface PaidMediaItem {}
