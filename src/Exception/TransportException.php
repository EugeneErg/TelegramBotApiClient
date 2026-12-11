<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Exception;

use RuntimeException;

/**
 * The HTTP exchange with Telegram failed. Catch a subclass to know whether repeating the call is safe:
 * {@see RequestNotSentException} — Telegram never got the request; {@see DeliveryUnknownException} — it may have
 * processed it, so repeating a sending method may duplicate the message.
 */
abstract class TransportException extends RuntimeException implements RetryableExceptionInterface {}
