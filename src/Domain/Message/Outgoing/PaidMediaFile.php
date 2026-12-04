<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;

/**
 * An item of a {@see PaidMediaMessage}: {@see PaidPhoto}, {@see PaidVideo} or {@see PaidLivePhoto}.
 *
 * @phpstan-sealed PaidLivePhoto|PaidPhoto|PaidVideo
 */
interface PaidMediaFile {}
