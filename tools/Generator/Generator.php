<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tools\Generator;

use EugeneErg\TelegramBotApiClient\Tools\Generator\Render\FacadeRenderer;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Render\MethodRenderer;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Render\PhpRenderer;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Render\SchemaRenderer;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Render\TypeRenderer;
use EugeneErg\TelegramBotApiClient\Tools\Generator\Spec\ApiSpec;
use LogicException;
use RuntimeException;

/**
 * Generates the Bot API dependent part of the library from the specification.
 * Only files carrying the generated marker are ever overwritten or deleted.
 */
final class Generator
{
    public const TYPE_DIRECTORY = 'Infrastructure/Raw/Type';
    public const METHOD_DIRECTORY = 'Infrastructure/Raw/Method';

    /** @var array<string, string> relative path => contents */
    private array $files = [];

    private readonly ApiModel $model;

    private readonly TypeMapper $mapper;

    public function __construct(ApiSpec $spec)
    {
        $this->model = new ApiModel($spec);
        $this->mapper = new TypeMapper($this->model);
        $this->assertNoNameClashes();
    }

    /**
     * @return array<string, string> relative path (from src/) => contents
     */
    public function render(): array
    {
        if ($this->files !== []) {
            return $this->files;
        }

        $types = new TypeRenderer($this->model, $this->mapper);
        $methods = new MethodRenderer($this->model, $this->mapper);

        foreach ($this->model->objectTypes() as $type) {
            $this->files[self::TYPE_DIRECTORY . '/' . $type->name . '.php'] = $types->renderObject($type);
        }

        foreach ($this->model->unions() as $union) {
            $this->files[self::TYPE_DIRECTORY . '/' . $union->spec->name . '.php'] = $types->renderInterface($union);

            if ($union->fallback !== null) {
                $this->files[self::TYPE_DIRECTORY . '/' . $union->fallback . '.php'] = $types->renderFallback($union);
            }
        }

        foreach ($this->model->methods() as $method) {
            $this->files[self::METHOD_DIRECTORY . '/' . MethodRenderer::className($method) . '.php'] = $methods->render($method);
        }

        $this->files['Infrastructure/Raw/RawApiMethods.php'] = (new FacadeRenderer($this->model, $this->mapper))->render();
        $this->files['Infrastructure/Serialization/GeneratedSchema.php'] = (new SchemaRenderer($this->model, $this->mapper))->render();

        ksort($this->files);

        return $this->files;
    }

    /**
     * Writes the files into $sourceDirectory and removes stale generated files.
     *
     * @return array{written: int, removed: int}
     */
    public function write(string $sourceDirectory): array
    {
        $files = $this->render();
        $removed = 0;

        foreach ([self::TYPE_DIRECTORY, self::METHOD_DIRECTORY] as $directory) {
            $paths = glob($sourceDirectory . '/' . $directory . '/*.php');

            foreach ($paths === false ? [] : $paths as $path) {
                $relative = $directory . '/' . basename($path);

                if (!isset($files[$relative]) && self::isGenerated($path)) {
                    unlink($path);
                    ++$removed;
                }
            }
        }

        foreach ($files as $relative => $contents) {
            $path = $sourceDirectory . '/' . $relative;

            if (is_file($path) && !self::isGenerated($path)) {
                throw new RuntimeException(sprintf('Refusing to overwrite hand-written file %s.', $relative));
            }

            if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0o777, true) && !is_dir(dirname($path))) {
                throw new RuntimeException(sprintf('Unable to create directory for %s.', $relative));
            }

            if (file_put_contents($path, $contents) === false) {
                throw new RuntimeException(sprintf('Unable to write %s.', $relative));
            }
        }

        return ['written' => count($files), 'removed' => $removed];
    }

    public static function isGenerated(string $path): bool
    {
        $contents = file_get_contents($path);

        return $contents !== false && str_contains($contents, PhpRenderer::GENERATED_MARKER);
    }

    private function assertNoNameClashes(): void
    {
        $typeNames = array_keys($this->model->spec->types);

        foreach ($this->model->methods() as $method) {
            if (in_array(MethodRenderer::className($method), $typeNames, true)) {
                throw new LogicException(sprintf('Method class %s clashes with a type name.', MethodRenderer::className($method)));
            }
        }
    }
}
