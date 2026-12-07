<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use SplFileInfo;

/**
 * Dependency rule of the layered architecture: Domain <- Application <- Infrastructure.
 */
final class ArchitectureTest extends TestCase
{
    private const ROOT = 'EugeneErg\TelegramBotApiClient\\';

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function layers(): iterable
    {
        yield 'Domain depends on nothing else' => ['Domain', ['Application', 'Infrastructure']];
        yield 'Application does not depend on Infrastructure' => ['Application', ['Infrastructure']];
    }

    /**
     * @param list<string> $forbidden
     */
    #[DataProvider('layers')]
    public function testLayerDependencies(string $layer, array $forbidden): void
    {
        $violations = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src/' . $layer));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            foreach ($forbidden as $target) {
                if (str_contains($contents, self::ROOT . $target . '\\')) {
                    $violations[] = $file->getFilename() . ' -> ' . $target;
                }
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * Not covered by semantic versioning: free to change in any release.
     */
    private const INTERNAL = [
        'Infrastructure/Gateway/',
        'Infrastructure/Mapping/',
        'Infrastructure/Serialization/',
        'Infrastructure/Api/ApiEndpoint.php',
        'Infrastructure/Api/FileDownloader.php',
        'Infrastructure/Api/HttpRawClient.php',
        'Infrastructure/Api/RequestBuilder.php',
        'Infrastructure/Api/ResponseDecoder.php',
        'Infrastructure/Api/RetryingRawClient.php',
        'Infrastructure/Http/CurlConnectionException.php',
        'Infrastructure/Http/CurlNetworkException.php',
        'Infrastructure/Http/CurlRequestException.php',
        'Infrastructure/Http/MultipartFormData.php',
        'Testing/WireFaker.php',
        'Domain/Message/Outgoing/LocationLimits.php',
        'Application/Port/BotGateway.php',
        'Application/Port/BotSettingsGateway.php',
        'Application/Port/BusinessGateway.php',
        'Application/Port/CallbackGateway.php',
        'Application/Port/ChatGateway.php',
        'Application/Port/FileGateway.php',
        'Application/Port/ForumGateway.php',
        'Application/Port/GameGateway.php',
        'Application/Port/GiftGateway.php',
        'Application/Port/InlineGateway.php',
        'Application/Port/ManagedBotGateway.php',
        'Application/Port/MemberGateway.php',
        'Application/Port/MessageGateway.php',
        'Application/Port/PaymentGateway.php',
        'Application/Port/StarGateway.php',
        'Application/Port/StickerGateway.php',
        'Application/Port/UpdateDeserializer.php',
        'Application/Port/UpdateGateway.php',
        'Application/Port/UserGateway.php',
        'Application/Port/WebhookGateway.php',
        'Application/Port/WidgetGateway.php',
    ];

    public function testInternalClassesAreMarked(): void
    {
        $unmarked = [];

        foreach ($this->classes() as $path => $class) {
            if (self::isInternalPath($path) && !str_contains((string) (new ReflectionClass($class))->getDocComment(), '@internal')) {
                $unmarked[] = $path;
            }
        }

        self::assertSame([], $unmarked);
    }

    /**
     * Flags of the public API are opt-in: a boolean parameter defaults to false. These are the exceptions,
     * where Telegram's own default is on; changing any default changes what existing code sends.
     */
    private const TRUE_BY_DEFAULT = [
        'Application\\Bot::setGameScore $editMessage',
        'Domain\\Business\\AcceptedGifts::__construct $fromChannels',
        'Domain\\Business\\AcceptedGifts::__construct $limited',
        'Domain\\Business\\AcceptedGifts::__construct $premiumSubscription',
        'Domain\\Business\\AcceptedGifts::__construct $unique',
        'Domain\\Business\\AcceptedGifts::__construct $unlimited',
        'Domain\\Chat\\Member\\AdministratorRights::anonymously $anonymous',
        'Domain\\Gift\\GiftQuery::__construct $fromBlockchain',
        'Domain\\Gift\\GiftQuery::__construct $limitedNonUpgradable',
        'Domain\\Gift\\GiftQuery::__construct $limitedUpgradable',
        'Domain\\Gift\\GiftQuery::__construct $unique',
        'Domain\\Gift\\GiftQuery::__construct $unlimited',
        'Domain\\Keyboard\\Reply\\ReplyKeyboard::__construct $resize',
        'Domain\\Message\\Outgoing\\PollMessage::allowRevoting $allow',
        'Domain\\Message\\Rich\\RichMessage::blocks $detectEntities',
        'Domain\\Message\\Rich\\RichMessage::html $detectEntities',
        'Domain\\Message\\Rich\\RichMessage::markdown $detectEntities',
        'Domain\\Poll\\Poll::__construct $isAnonymous',
    ];

    public function testBooleanParametersDefaultToFalse(): void
    {
        $trueByDefault = [];

        foreach ($this->classes() as $path => $class) {
            $reflection = new ReflectionClass($class);

            if (self::isInternalPath($path) || str_contains($path, 'Infrastructure/Raw/')) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class || str_contains((string) $method->getDocComment(), '@internal')) {
                    continue;
                }

                foreach ($method->getParameters() as $parameter) {
                    if (self::typeNames($parameter->getType()) === ['bool'] && $parameter->isDefaultValueAvailable() && $parameter->getDefaultValue() === true) {
                        $trueByDefault[] = substr($class, strlen(self::ROOT)) . '::' . $method->getName() . ' $' . $parameter->getName();
                    }
                }
            }
        }

        sort($trueByDefault);
        self::assertSame(self::TRUE_BY_DEFAULT, $trueByDefault);
    }

    public function testPublicSignaturesDoNotExposeInternalClasses(): void
    {
        $internal = [];
        $public = [];

        foreach ($this->classes() as $path => $class) {
            if (self::isInternalPath($path)) {
                $internal[$class] = true;
            } else {
                $public[] = $class;
            }
        }

        $exposed = [];

        foreach ($public as $class) {
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class || str_contains((string) $method->getDocComment(), '@internal')) {
                    continue;
                }

                $types = [$method->getReturnType(), ...array_map(static fn(ReflectionParameter $parameter) => $parameter->getType(), $method->getParameters())];

                foreach ($types as $type) {
                    foreach (self::typeNames($type) as $name) {
                        if (isset($internal[$name])) {
                            $exposed[] = $class . '::' . $method->getName() . ' -> ' . $name;
                        }
                    }
                }
            }
        }

        self::assertSame([], $exposed);
    }

    private static function isInternalPath(string $path): bool
    {
        foreach (self::INTERNAL as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function typeNames(?ReflectionType $type): array
    {
        return match (true) {
            $type instanceof ReflectionNamedType => [$type->getName()],
            $type instanceof ReflectionUnionType, $type instanceof ReflectionIntersectionType => array_merge(...array_map(self::typeNames(...), $type->getTypes())),
            default => [],
        };
    }

    /**
     * @return array<string, class-string> path relative to src => class
     */
    private function classes(): array
    {
        $root = dirname(__DIR__, 2) . '/src/';
        $classes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = substr($file->getPathname(), strlen($root));
            $class = self::ROOT . str_replace('/', '\\', substr($path, 0, -4));

            if (class_exists($class) || interface_exists($class) || enum_exists($class) || trait_exists($class)) {
                $classes[$path] = $class;
            }
        }

        ksort($classes);

        return $classes;
    }
}
