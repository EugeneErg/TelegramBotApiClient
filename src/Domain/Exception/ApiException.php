<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Exception;

use EugeneErg\TelegramBotApiClient\Domain\Type\ResponseParameters;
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
        private readonly ?ResponseParameters $parameters = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct(sprintf('Telegram method "%s" failed (%d): %s', $method, $errorCode, $description), $errorCode, $previous);
    }

    public static function fromResponse(
        string $method,
        int $errorCode,
        string $description,
        ?ResponseParameters $parameters = null,
    ): self {
        return match (true) {
            $parameters?->retryAfter !== null => new TooManyRequestsException($method, $errorCode, $description, $parameters),
            $parameters?->migrateToChatId !== null => new ChatMigratedException($method, $errorCode, $description, $parameters),
            $errorCode === 400 => new BadRequestException($method, $errorCode, $description, $parameters),
            $errorCode === 401 => new UnauthorizedException($method, $errorCode, $description, $parameters),
            $errorCode === 403 => new ForbiddenException($method, $errorCode, $description, $parameters),
            $errorCode === 404 => new NotFoundException($method, $errorCode, $description, $parameters),
            $errorCode === 409 => new ConflictException($method, $errorCode, $description, $parameters),
            $errorCode === 429 => new TooManyRequestsException($method, $errorCode, $description, $parameters),
            $errorCode >= 500 => new ServerErrorException($method, $errorCode, $description, $parameters),
            default => new self($method, $errorCode, $description, $parameters),
        };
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

    public function getParameters(): ?ResponseParameters
    {
        return $this->parameters;
    }
}
