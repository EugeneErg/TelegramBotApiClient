<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Exception\RetryableExceptionInterface;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlConnectionException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;
use RuntimeException;

/**
 * The HTTP exchange with Telegram failed. Catch a subclass to know whether repeating the call is safe:
 * {@see RequestNotSentException} — Telegram never got the request; {@see DeliveryUnknownException} — it may have
 * processed it, so repeating a sending method may duplicate the message.
 */
abstract class TransportException extends RuntimeException implements RetryableExceptionInterface
{
    /**
     * Only the bundled cURL client tells a request that never left from a lost response; for other PSR-18
     * network errors delivery is unknown.
     *
     * @param string $message already free of the bot token
     */
    public static function fromClient(ClientExceptionInterface $exception, string $message): self
    {
        return $exception instanceof CurlConnectionException || $exception instanceof RequestExceptionInterface
            ? new RequestNotSentException($message, (int) $exception->getCode())
            : new DeliveryUnknownException($message, (int) $exception->getCode());
    }
}
