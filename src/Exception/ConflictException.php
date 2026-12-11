<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Exception;

/**
 * Another getUpdates request or a webhook is active (HTTP 409).
 */
final class ConflictException extends ApiException {}
