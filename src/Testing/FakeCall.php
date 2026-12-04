<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Testing;

use LogicException;

/**
 * One Bot API call the code under test made, with its parameters as Telegram received them.
 */
final readonly class FakeCall
{
    /**
     * @param string $method the Bot API method, e.g. "sendMessage"
     * @param array<string, mixed> $parameters wire names and values, as in the Bot API documentation
     * @param array<string, FakeUpload> $uploads uploaded files by part name: a parameter's own name, or the name
     *                                           that "attach://name" refers to (albums, polls)
     */
    public function __construct(
        public string $method,
        public array $parameters,
        public array $uploads = [],
    ) {}

    public function has(string $parameter): bool
    {
        return array_key_exists($parameter, $this->parameters);
    }

    public function parameter(string $name): mixed
    {
        if (!$this->has($name)) {
            throw new LogicException(sprintf('%s was called without "%s".', $this->method, $name));
        }

        return $this->parameters[$name];
    }

    /**
     * The file a parameter refers to, e.g. upload('photo') for a photo sent from a local file.
     */
    public function upload(string $parameter): FakeUpload
    {
        if (isset($this->uploads[$parameter])) {
            return $this->uploads[$parameter];   // a single file is sent under the parameter's own name
        }

        $reference = $this->parameter($parameter);

        if (!is_string($reference) || !str_starts_with($reference, 'attach://')) {
            throw new LogicException(sprintf('"%s" of %s is not an uploaded file.', $parameter, $this->method));
        }

        return $this->uploads[substr($reference, strlen('attach://'))]
            ?? throw new LogicException(sprintf('%s refers to a missing upload "%s".', $this->method, $reference));
    }
}
