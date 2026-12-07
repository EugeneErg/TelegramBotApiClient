<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Callback;

/**
 * What a pressed button asks for: {@see CallbackData} or a game launch ({@see GameRequest}).
 *
 * @phpstan-sealed CallbackData|GameRequest
 */
interface CallbackPayload {}
