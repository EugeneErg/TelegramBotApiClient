<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Http;

use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;

interface HttpTransportInterface
{
    /**
     * Performs the request. Responses with any HTTP status are returned, not thrown.
     *
     * @throws TransportException on network-level failures
     */
    public function send(HttpRequest $request): HttpResponse;
}
