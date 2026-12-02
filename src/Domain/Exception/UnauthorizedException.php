<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

/**
 * The bot token is invalid or revoked (HTTP 401).
 */
final class UnauthorizedException extends ApiException {}
