<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Http;

use CurlHandle;
use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * PSR-18 client on ext-curl with keep-alive and explicit timeouts.
 *
 * Long polling needs a total timeout longer than the getUpdates timeout,
 * which generic PSR-18 clients do not let you set per request.
 */
final class CurlHttpClient implements ClientInterface
{
    private ?CurlHandle $handle = null;

    /**
     * @param float $timeout total request timeout in seconds
     * @param float $connectTimeout connection timeout in seconds
     * @param array<int, mixed> $options additional CURLOPT_* options, e.g. a proxy
     */
    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly float $timeout = 60.0,
        private readonly float $connectTimeout = 10.0,
        private readonly array $options = [],
    ) {
        if (!extension_loaded('curl')) {
            throw new LogicException('CurlHttpClient requires the curl extension.');
        }
    }

    public function timeout(): float
    {
        return $this->timeout;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $handle = $this->handle($request);
        $status = null;
        $headers = [];

        $mandatory = [
            CURLOPT_URL => (string) $request->getUri(),
            CURLOPT_CUSTOMREQUEST => $request->getMethod(),
            CURLOPT_HTTPHEADER => $this->headerLines($request),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $handle, string $line) use (&$status, &$headers): int {
                if (preg_match('~^HTTP/\S+\s+(\d{3})(?:\s+(.*))?~', $line, $matches) === 1) {
                    // A new status line starts a new header block (e.g. after "100 Continue").
                    $status = [(int) $matches[1], trim($matches[2] ?? '')];
                    $headers = [];
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $headers[trim($name)][] = trim($value);
                }

                return strlen($line);
            },
        ];

        if ($request->getMethod() !== 'GET' && $request->getMethod() !== 'HEAD') {
            $mandatory[CURLOPT_POSTFIELDS] = (string) $request->getBody();
        }

        curl_reset($handle);

        $options = array_replace([CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->connectTimeout * 1000)], $this->options, $mandatory);

        if (!curl_setopt_array($handle, $options)) {
            throw new CurlRequestException('Unable to configure cURL: ' . curl_error($handle), $request);
        }

        $body = curl_exec($handle);

        if (!is_string($body)) {
            $message = sprintf('cURL error %d: %s', curl_errno($handle), curl_error($handle));

            // Nothing of the request went out (DNS, connect, TLS handshake): the server cannot have processed it.
            throw curl_getinfo($handle, CURLINFO_REQUEST_SIZE) === 0
                ? new CurlConnectionException($message, $request)
                : new CurlNetworkException($message, $request);
        }

        /** @var array{int, string}|null $status */
        if ($status === null) {
            throw new CurlNetworkException('The response has no status line.', $request);
        }

        $response = $this->responseFactory->createResponse($status[0], $status[1])
            ->withBody($this->streamFactory->createStream($body));

        /** @var array<string, list<string>> $headers */
        foreach ($headers as $name => $values) {
            $response = $response->withAddedHeader($name, $values);
        }

        return $response;
    }

    private function handle(RequestInterface $request): CurlHandle
    {
        if ($this->handle === null) {
            $handle = curl_init();

            if ($handle === false) {
                throw new CurlRequestException('Unable to initialize cURL.', $request);
            }

            $this->handle = $handle;
        }

        return $this->handle;
    }

    /**
     * @return list<string>
     */
    private function headerLines(RequestInterface $request): array
    {
        $lines = ['Expect:'];

        foreach (array_keys($request->getHeaders()) as $name) {
            $lines[] = $name . ': ' . $request->getHeaderLine((string) $name);
        }

        return $lines;
    }
}
