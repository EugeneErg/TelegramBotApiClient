<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

/**
 * A temporary failure: the same request may succeed later (flood control, server or network error).
 * Whether repeating is safe depends on the method: a sending method may already have been executed.
 */
interface RetryableExceptionInterface extends TelegramExceptionInterface {}
