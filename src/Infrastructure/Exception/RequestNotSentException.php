<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

/**
 * The request never reached Telegram (no connection, failed TLS handshake, invalid request): repeating it is safe.
 */
final class RequestNotSentException extends TransportException {}
