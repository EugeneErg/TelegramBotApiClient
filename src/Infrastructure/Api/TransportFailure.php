<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Exception\DeliveryUnknownException;
use EugeneErg\TelegramBotApiClient\Exception\RequestNotSentException;
use EugeneErg\TelegramBotApiClient\Exception\TransportException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Http\CurlConnectionException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;

/**
 * Tells whether a failed exchange may have reached Telegram.
 *
 * @internal
 */
final class TransportFailure
{
    /**
     * Only the bundled cURL client tells a request that never left from a lost response; for other PSR-18
     * network errors delivery is unknown.
     *
     * @param string $message already free of the bot token
     */
    public static function of(ClientExceptionInterface $exception, string $message): TransportException
    {
        return $exception instanceof CurlConnectionException || $exception instanceof RequestExceptionInterface
            ? new RequestNotSentException($message, (int) $exception->getCode())
            : new DeliveryUnknownException($message, (int) $exception->getCode());
    }
}
