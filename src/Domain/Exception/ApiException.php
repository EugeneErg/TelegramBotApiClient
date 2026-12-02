<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

use RuntimeException;
use Throwable;

/**
 * The Bot API answered with "ok": false.
 */
class ApiException extends RuntimeException implements TelegramExceptionInterface
{
    final public function __construct(
        private readonly string $method,
        private readonly int $errorCode,
        private readonly string $description,
        private readonly ?int $retryAfter = null,
        private readonly ?int $migrateToChatId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct(sprintf('Telegram method "%s" failed (%d): %s', $method, $errorCode, $description), $errorCode, $previous);
    }

    public static function fromResponse(
        string $method,
        int $errorCode,
        string $description,
        ?int $retryAfter = null,
        ?int $migrateToChatId = null,
    ): self {
        $class = match (true) {
            $retryAfter !== null, $errorCode === 429 => TooManyRequestsException::class,
            $migrateToChatId !== null => ChatMigratedException::class,
            $errorCode === 400 => BadRequestException::class,
            $errorCode === 401 => UnauthorizedException::class,
            $errorCode === 403 => ForbiddenException::class,
            $errorCode === 404 => NotFoundException::class,
            $errorCode === 409 => ConflictException::class,
            $errorCode >= 500 => ServerErrorException::class,
            default => self::class,
        };

        return new $class($method, $errorCode, $description, $retryAfter, $migrateToChatId);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getErrorCode(): int
    {
        return $this->errorCode;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Seconds to wait before repeating the request (flood control).
     */
    protected function retryAfterSeconds(): ?int
    {
        return $this->retryAfter;
    }

    protected function migrateToChatIdValue(): ?int
    {
        return $this->migrateToChatId;
    }
}
