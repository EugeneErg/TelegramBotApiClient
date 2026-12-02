<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

/**
 * The bot has no rights for the action, e.g. it was blocked by the user (HTTP 403).
 */
final class ForbiddenException extends ApiException {}
