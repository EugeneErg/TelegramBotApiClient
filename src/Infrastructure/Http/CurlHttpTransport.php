<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Http;

use CurlHandle;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\TransportException;
use LogicException;

/**
 * HTTP transport based on ext-curl. The connection is kept alive between requests.
 */
final class CurlHttpTransport implements HttpTransportInterface
{
    private ?CurlHandle $handle = null;

    /**
     * @param float $timeout default total timeout in seconds; requests may ask for a longer one
     * @param array<int, mixed> $options additional CURLOPT_* options, e.g. a proxy
     */
    public function __construct(
        private readonly float $timeout = 60.0,
        private readonly float $connectTimeout = 10.0,
        private readonly array $options = [],
    ) {
        if (!extension_loaded('curl')) {
            throw new LogicException('CurlHttpTransport requires the curl extension.');
        }
    }

    public function send(HttpRequest $request): HttpResponse
    {
        $handle = $this->handle();
        $responseHeaders = [];
        $headers = [];

        foreach ($request->headers as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }

        $mandatory = [
            CURLOPT_URL => $request->url,
            CURLOPT_CUSTOMREQUEST => $request->method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_TIMEOUT_MS => (int) (max($this->timeout, $request->timeout ?? 0.0) * 1000),
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $handle, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);

                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ];

        if ($request->method !== 'GET') {
            $mandatory[CURLOPT_POSTFIELDS] = $request->body;
        }

        $defaults = [
            CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->connectTimeout * 1000),
        ];

        curl_reset($handle);

        if (!curl_setopt_array($handle, array_replace($defaults, $this->options, $mandatory))) {
            throw new TransportException('Unable to configure cURL: ' . curl_error($handle));
        }

        $body = curl_exec($handle);

        if (!is_string($body)) {
            throw new TransportException(sprintf('cURL error %d: %s', curl_errno($handle), curl_error($handle)));
        }

        $statusCode = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        /** @var array<string, string> $responseHeaders */
        return new HttpResponse(is_int($statusCode) ? $statusCode : 0, $body, $responseHeaders);
    }

    private function handle(): CurlHandle
    {
        if ($this->handle === null) {
            $handle = curl_init();

            if ($handle === false) {
                throw new TransportException('Unable to initialize cURL.');
            }

            $this->handle = $handle;
        }

        return $this->handle;
    }
}
