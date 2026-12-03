<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

/**
 * The request was sent, or may have been, but no valid response came back: Telegram may have processed it.
 */
final class DeliveryUnknownException extends TransportException {}
