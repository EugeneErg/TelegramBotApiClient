<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

/**
 * Bad request: invalid parameters or state (HTTP 400).
 */
final class BadRequestException extends ApiException {}
