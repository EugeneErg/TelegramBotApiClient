<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Api;

use EugeneErg\TelegramBotApiClient\Domain\Exception\ApiException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\BadRequestException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ChatMigratedException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\ForbiddenException;
use EugeneErg\TelegramBotApiClient\Domain\Exception\TooManyRequestsException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Api\ResponseDecoder;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\InvalidResponseException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\SerializationException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type\BotFullInfo;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ResponseDecoderTest extends TestCase
{
    private ResponseDecoder $decoder;

    protected function setUp(): void
    {
        $schema = Schema::bundled();
        $this->decoder = new ResponseDecoder($schema, new Hydrator($schema));
    }

    public function testHydratesResult(): void
    {
        $me = $this->decode('getMe', ['ok' => true, 'result' => Fixtures::botInfo()]);

        self::assertInstanceOf(BotFullInfo::class, $me);
        self::assertSame('test_bot', $me->username);
    }

    public function testBooleanResult(): void
    {
        self::assertTrue($this->decode('deleteMessage', ['ok' => true, 'result' => true]));
    }

    public function testApiError(): void
    {
        try {
            $this->decode('sendMessage', ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403);
            self::fail('Exception expected');
        } catch (ForbiddenException $exception) {
            self::assertSame('Forbidden: bot was blocked by the user', $exception->getDescription());
            self::assertSame('sendMessage', $exception->getMethod());
        }
    }

    public function testRateLimitWithParameters(): void
    {
        try {
            $this->decode('sendMessage', ['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 5]], 429);
            self::fail('Exception expected');
        } catch (TooManyRequestsException $exception) {
            self::assertSame(5, $exception->getRetryAfter()->seconds);
        }
    }

    public function testChatMigrated(): void
    {
        $this->expectException(ChatMigratedException::class);

        $this->decode('sendMessage', ['ok' => false, 'error_code' => 400, 'description' => 'migrated', 'parameters' => ['migrate_to_chat_id' => -100123]], 400);
    }

    public function testErrorWithoutDetailsUsesHttpStatus(): void
    {
        try {
            $this->decode('getMe', ['ok' => false], 502);
            self::fail('Exception expected');
        } catch (ApiException $exception) {
            self::assertSame(502, $exception->getErrorCode());
            self::assertSame('Unknown error', $exception->getDescription());
        }
    }

    public function testMalformedParametersAreIgnored(): void
    {
        try {
            $this->decode('getMe', ['ok' => false, 'error_code' => 400, 'description' => 'x', 'parameters' => ['retry_after' => 'soon']], 400);
            self::fail('Exception expected');
        } catch (ApiException $exception) {
            self::assertInstanceOf(BadRequestException::class, $exception);
        }
    }

    public function testInvalidJson(): void
    {
        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Invalid response to "getMe" (HTTP 502): <html>Bad Gateway</html>');

        $this->decoder->decode('getMe', new Response(502, [], '<html>Bad Gateway</html>'));
    }

    public function testEnvelopeWithoutOk(): void
    {
        $this->expectException(InvalidResponseException::class);

        $this->decode('getMe', ['result' => true]);
    }

    public function testEnvelopeWithoutResult(): void
    {
        $this->expectException(InvalidResponseException::class);

        $this->decode('getMe', ['ok' => true]);
    }

    public function testLongBodyIsTruncatedInMessage(): void
    {
        try {
            $this->decoder->decode('getMe', new Response(500, [], str_repeat('x', 1000)));
            self::fail('Exception expected');
        } catch (InvalidResponseException $exception) {
            self::assertLessThan(300, strlen($exception->getMessage()));
        }
    }

    public function testUnknownMethod(): void
    {
        $this->expectException(SerializationException::class);

        $this->decode('doMagic', ['ok' => true, 'result' => true]);
    }

    /**
     * @param array<string, mixed> $envelope
     */
    private function decode(string $method, array $envelope, int $status = 200): mixed
    {
        return $this->decoder->decode($method, new Response($status, [], json_encode($envelope, JSON_THROW_ON_ERROR)));
    }

    public function testLongBodiesAreShortenedInTheMessage(): void
    {
        $fits = str_repeat('a', 200);

        self::assertSame('Invalid response to "getMe" (HTTP 502): ' . $fits, InvalidResponseException::create('getMe', 502, $fits)->getMessage());
        self::assertSame('Invalid response to "getMe" (HTTP 502): ' . $fits . '...', InvalidResponseException::create('getMe', 502, $fits . 'b')->getMessage());
    }
}
