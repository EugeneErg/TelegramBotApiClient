<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Testing;

use EugeneErg\TelegramBotApiClient\Domain\Update\Update;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ListType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\NamedType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\ScalarType;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\TypeRef;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Type\UnionType;
use EugeneErg\TelegramBotApiClient\Telegram;
use Http\Discovery\Psr17FactoryDiscovery;
use JsonException;
use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Telegram without the network, for testing your bot: it answers every Bot API call with a plausible result,
 * records what was called and can be told to answer differently or fail.
 *
 * ```php
 * $fake = new FakeTelegram();
 * $bot = $fake->telegram()->bot();
 * $handler->handle($fake->textMessage('/start'));
 * self::assertSame('Hi!', $fake->lastCall('sendMessage')->parameter('text'));
 * ```
 *
 * It sits where the HTTP client would, so the whole client runs as in production: serialization, mapping, errors.
 */
final class FakeTelegram implements ClientInterface
{
    public const TOKEN = '123456789:FAKE-token-for-tests_0123456789abcd';

    private readonly Schema $schema;
    private readonly WireFaker $faker;
    private readonly ResponseFactoryInterface $responses;
    private ?Telegram $telegram = null;

    /** @var list<FakeCall> */
    private array $calls = [];

    /** @var array<string, list<array{ok: bool, result?: mixed, error_code?: int, description?: string, parameters?: array<string, int>}>> */
    private array $queued = [];

    /** @var array<string, string> file id => contents */
    private array $files = [];

    public function __construct(?ResponseFactoryInterface $responseFactory = null)
    {
        $this->schema = Schema::bundled();
        $this->faker = new WireFaker($this->schema);
        $this->responses = $responseFactory ?? Psr17FactoryDiscovery::findResponseFactory();
    }

    /**
     * The client to pass to the code under test; any other options of Telegram::create() can be given instead.
     */
    public function telegram(): Telegram
    {
        return $this->telegram ??= Telegram::create(self::TOKEN, httpClient: $this);
    }

    /**
     * The next calls of $method return these results, one per call, in wire form (as in the Bot API documentation).
     * Objects may be partial: missing required fields are filled in.
     */
    public function willReturn(string $method, mixed ...$results): self
    {
        $type = $this->resultType($method);

        foreach ($results as $result) {
            $this->queued[$method][] = ['ok' => true, 'result' => $this->complete($type, $result)];
        }

        return $this;
    }

    /**
     * The next call of $method fails as Telegram would, e.g. willFail('sendMessage', 403, 'Forbidden: bot was blocked by the user').
     */
    public function willFail(string $method, int $errorCode, string $description, ?int $retryAfter = null): self
    {
        $this->resultType($method);
        $this->queued[$method][] = ['ok' => false, 'error_code' => $errorCode, 'description' => $description]
            + ($retryAfter === null ? [] : ['parameters' => ['retry_after' => $retryAfter]]);

        return $this;
    }

    /**
     * Makes a file downloadable: getFile returns a path for it, and downloading returns these contents.
     */
    public function withFile(string $fileId, string $contents): self
    {
        $this->files[$fileId] = $contents;

        return $this;
    }

    /**
     * @return list<FakeCall> every call, or only the calls of one method
     */
    public function calls(?string $method = null): array
    {
        return $method === null
            ? $this->calls
            : array_values(array_filter($this->calls, static fn(FakeCall $call): bool => $call->method === $method));
    }

    public function lastCall(string $method): FakeCall
    {
        $calls = $this->calls($method);

        return $calls[array_key_last($calls) ?? throw new LogicException(sprintf('%s was not called.', $method))];
    }

    /**
     * An update as the bot would receive it, from a partial wire form: update(['message' => ['text' => 'Hi']]).
     *
     * @param array<string, mixed> $update
     */
    public function update(array $update): Update
    {
        $wire = $this->faker->object('Update', $update);

        return $this->telegram()->webhookParser()->parse(self::json($wire));
    }

    /**
     * A text message from a user: in a private chat with them, or in the given group (a negative id);
     * a leading "/command" is marked as a command.
     */
    public function textMessage(string $text, int $userId = 1001, ?int $chatId = null): Update
    {
        return $this->update(['message' => $this->messageWire($text, self::user($userId), $chatId ?? $userId)]);
    }

    /**
     * A press of an inline button with this callback data, on a message the bot sent.
     */
    public function callbackQuery(string $data, int $userId = 1001, ?int $chatId = null): Update
    {
        return $this->update(['callback_query' => [
            'id' => 'query-' . $this->faker->nextId(),
            'from' => self::user($userId),
            'chat_instance' => 'instance-' . ($chatId ?? $userId),
            'data' => $data,
            'message' => $this->messageWire('', self::user(1, isBot: true), $chatId ?? $userId),
        ]]);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        if (preg_match('#/file/bot[^/]+/files/(.+)#', $path, $match) === 1) {
            $contents = $this->files[rawurldecode($match[1])] ?? null;

            return $contents === null ? $this->response(404, 'Not Found') : $this->response(200, $contents);
        }

        if (preg_match('#/bot[^/]+/(\w+)$#', $path, $match) !== 1) {
            throw new LogicException('Not a Bot API request: ' . $path);
        }

        $method = $match[1];
        [$parameters, $uploads] = $this->parameters($method, $request);
        $this->calls[] = new FakeCall($method, $parameters, $uploads);
        $answer = ($this->queued[$method] ?? []) === []
            ? ['ok' => true, 'result' => $this->result($method, $parameters)]
            : array_shift($this->queued[$method]);

        return $this->response($answer['error_code'] ?? 200, self::json($answer));
    }

    /**
     * @param array<string, mixed> $from
     *
     * @return array<array-key, mixed>
     */
    private function messageWire(string $text, array $from, int $chatId): array
    {
        $message = [
            'date' => time(),   // a dated message is an accessible one
            // @infection-ignore-all 0 is no chat id
            'chat' => $chatId > 0 ? ['id' => $chatId, 'type' => 'private', 'first_name' => 'Test'] : ['id' => $chatId, 'type' => 'supergroup', 'title' => 'Group'],
            'from' => $from,
            'text' => $text,
        ];

        if (preg_match('#^/\w+(@\w+)?#', $text, $command) === 1) {
            $message['entities'] = [['type' => 'bot_command', 'offset' => 0, 'length' => strlen($command[0])]];
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    private static function user(int $id, bool $isBot = false): array
    {
        return ['id' => $id, 'is_bot' => $isBot, 'first_name' => $isBot ? 'Bot' : 'Test'];
    }

    private function resultType(string $method): TypeRef
    {
        return $this->schema->methodResult($method) ?? throw new LogicException(sprintf('"%s" is not a Bot API method.', $method));
    }

    private function complete(TypeRef $type, mixed $result): mixed
    {
        return match (true) {
            $type instanceof NamedType && is_array($result) && !array_is_list($result) => $this->faker->object($type->name, $result),
            $type instanceof ListType && is_array($result) && array_is_list($result) => array_map(fn(mixed $item): mixed => $this->complete($type->itemType, $item), $result),
            $type instanceof UnionType && is_array($result) => $this->complete($type->types[0], $result),
            default => $result,
        };
    }

    /**
     * What Telegram would answer: the result type filled in, with the sent values where the result echoes them.
     *
     * @param array<string, mixed> $parameters
     */
    private function result(string $method, array $parameters): mixed
    {
        $type = $this->resultType($method);

        if ($type instanceof UnionType && array_key_exists('inline_message_id', $parameters)) {
            return true;   // edits of inline messages return True
        }

        $named = $type instanceof UnionType ? $type->types[0] : $type;

        return match (true) {
            // the only methods that answer a bare string: links and bot tokens
            $method === 'exportChatInviteLink' => 'https://t.me/+fake-invite',
            $method === 'createInvoiceLink' => 'https://t.me/$fake-invoice',
            $method === 'getManagedBotToken', $method === 'replaceManagedBotToken' => '987654321:FAKE-managed-bot-token_0123456789ab',
            $method === 'getFile' => $this->faker->object('File', [
                'file_id' => $parameters['file_id'] ?? '',
                'file_path' => 'files/' . (is_string($parameters['file_id'] ?? null) ? $parameters['file_id'] : ''),
            ]),
            $named instanceof NamedType && $named->name === 'Message' => $this->sentMessage($parameters),
            $named instanceof ListType && $named->itemType instanceof NamedType && $named->itemType->name === 'Message' => array_map(
                fn(): array => $this->sentMessage($parameters),
                is_array($parameters['media'] ?? null) ? $parameters['media'] : (is_array($parameters['message_ids'] ?? null) ? $parameters['message_ids'] : [null]),
            ),
            // copies and forwards of several messages answer one id per message
            $named instanceof ListType && is_array($parameters['message_ids'] ?? null) => array_map(
                fn(): mixed => $this->faker->default($named->itemType),
                $parameters['message_ids'],
            ),
            default => $this->faker->default($named),
        };
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<array-key, mixed>
     */
    private function sentMessage(array $parameters): array
    {
        $chat = $parameters['chat_id'] ?? null;
        $given = [
            'chat' => match (true) {
                // @infection-ignore-all 0 is no chat id
                is_int($chat) => ['id' => $chat, 'type' => $chat > 0 ? 'private' : 'supergroup', 'title' => 'Chat'],
                is_string($chat) => ['id' => -$this->faker->nextId(), 'type' => 'channel', 'title' => 'Chat', 'username' => ltrim($chat, '@')],
                default => ['id' => -$this->faker->nextId(), 'type' => 'channel', 'title' => 'Chat'],
            },
            'from' => self::user(1, isBot: true),
        ];

        foreach (['text', 'caption', 'message_thread_id', 'business_connection_id'] as $echoed) {
            if (array_key_exists($echoed, $parameters)) {
                $given[$echoed] = $parameters[$echoed];
            }
        }

        if (is_int($parameters['message_id'] ?? null)) {
            $given['message_id'] = $parameters['message_id'];   // an edit returns the edited message
        }

        return $this->faker->object('Message', $given);
    }

    /**
     * @return array{array<string, mixed>, array<string, FakeUpload>}
     */
    private function parameters(string $method, RequestInterface $request): array
    {
        $body = (string) $request->getBody();
        $contentType = $request->getHeaderLine('Content-Type');

        if (!str_starts_with($contentType, 'multipart/form-data')) {
            $decoded = $body === '' ? [] : json_decode($body, true);

            return [is_array($decoded) ? self::stringKeys($decoded) : [], []];
        }

        if (preg_match('/boundary=(.+)/', $contentType, $match) !== 1) {
            throw new LogicException('A multipart request without a boundary.');
        }

        $types = [];

        foreach ($this->schema->methodParameters($method) as $field) {
            $types[$field->wireName] = $field->type;
        }

        $parameters = [];
        $uploads = [];

        // @infection-ignore-all the dashes before a boundary are cut off by the part pattern either way
        foreach (explode('--' . $match[1], $body) as $part) {
            if (preg_match('/^\r\nContent-Disposition: form-data; name="([^"]*)"(?:; filename="([^"]*)")?\r\n(?:Content-Type: ([^\r]*)\r\n)?\r\n(.*)\r\n/s', $part, $field) !== 1) {
                continue;
            }

            [, $name, $filename, $mimeType, $value] = $field;

            if ($filename !== '') {
                $uploads[$name] = new FakeUpload($filename, $mimeType, $value);
            } else {
                $parameters[$name] = isset($types[$name]) && !($types[$name] === ScalarType::String) ? self::decode($value) : $value;
            }
        }

        return [$parameters, $uploads];
    }

    private static function decode(string $value): mixed
    {
        if (str_starts_with($value, 'attach://')) {
            return $value;
        }

        try {
            return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $value;
        }
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<string, mixed>
     */
    private static function stringKeys(array $values): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            // @infection-ignore-all PHP keeps numeric keys as integers whatever the cast; the cast is for the type system
            $result[(string) $key] = $value;
        }

        return $result;
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function response(int $status, string $body): ResponseInterface
    {
        $response = $this->responses->createResponse($status);
        $response->getBody()->write($body);

        return $response->withHeader('Content-Type', 'application/json');
    }
}
