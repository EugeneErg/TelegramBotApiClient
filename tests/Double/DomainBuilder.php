<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Double;

use Closure;
use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Bot\BotToken;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Background\BackgroundFill;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Background\SolidFill;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatUsername;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\ChatMember;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Member\Owner;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Supergroup;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileInfo;
use EugeneErg\TelegramBotApiClient\Domain\File\FileUniqueId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSize;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\TextButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\MembersJoined;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Text;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward\ForwardOrigin;
use EugeneErg\TelegramBotApiClient\Domain\Message\Forward\HiddenUserOrigin;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\Album;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListBlock;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListItem;
use EugeneErg\TelegramBotApiClient\Domain\Passport\FileError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\FilesError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\FrontSideError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementType;
use EugeneErg\TelegramBotApiClient\Domain\Passport\ReverseSideError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\SelfieError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\TranslationFileError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\TranslationFilesError;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Currency;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollId;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollKind;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOption;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use RuntimeException;

/**
 * Builds a domain object from its required parameters only, so that every optional one keeps its default.
 * Values are the simplest valid ones; a type that needs more than that has a recipe here.
 */
final class DomainBuilder
{
    /** @var array<class-string, Closure(): object> */
    private array $recipes;

    public function __construct()
    {
        $file = new FileInfo(new FileId('f'), new FileUniqueId('u'));

        $this->recipes = [
            DateTimeImmutable::class => static fn(): object => new DateTimeImmutable('@0'),
            Chat::class => static fn(): object => new Supergroup(new ChatId(-100), 'Group'),
            BackgroundFill::class => static fn(): object => new SolidFill(0),
            ForwardOrigin::class => static fn(): object => new HiddenUserOrigin(new DateTimeImmutable('@0'), 'Ann'),
            PhotoSizes::class => static fn(): object => new PhotoSizes(new PhotoSize($file, 1, 1)),
            LocalFile::class => static fn(): object => LocalFile::fromContents('x', 'a.bin'),
            Currency::class => static fn(): object => new Currency('EUR'),
            ChatMember::class => static fn(): object => new Owner(new User(new UserId(7), 'Ann')),
            MessageContent::class => static fn(): object => new Text(new FormattedText('a')),
            // collections that may not be empty
            Poll::class => static fn(): object => new Poll(new PollId('p'), new FormattedText('Q'), [new PollOption(new PollOptionId('o'), new FormattedText('a'), 0)], PollKind::Regular),
            ReplyKeyboard::class => static fn(): object => new ReplyKeyboard([[new TextButton('a')]]),
            PaidMediaMessage::class => static fn(): object => new PaidMediaMessage(1, [new PaidPhoto(new FileId('p'))]),
            ChecklistMessage::class => static fn(): object => new ChecklistMessage('T', [new ChecklistItem(1, 'a')]),
            ListBlock::class => static fn(): object => new ListBlock([new ListItem([])]),
            NewSticker::class => static fn(): object => new NewSticker(LocalFile::fromContents('x', 'a.webp'), StickerFormat::Static, ['🙂']),
            Album::class => static fn(): object => new Album(new PhotoMessage(new FileId('a')), new PhotoMessage(new FileId('b'))),
            MembersJoined::class => static fn(): object => new MembersJoined(new User(new UserId(7), 'Ann')),
            InlineKeyboard::class => static fn(): object => new InlineKeyboard([new CallbackButton('a', 'b')]),
            // values with a format
            ChatUsername::class => static fn(): object => new ChatUsername('channel_name'),
            Url::class => static fn(): object => new Url('https://example.com'),
            BotToken::class => static fn(): object => BotToken::fromString('123:abc'),
            // passport errors about files refer to document sections
            FileError::class => static fn(): object => new FileError(PassportElementType::UtilityBill, 'h', 'm'),
            FilesError::class => static fn(): object => new FilesError(PassportElementType::UtilityBill, ['h'], 'm'),
            FrontSideError::class => static fn(): object => new FrontSideError(PassportElementType::Passport, 'h', 'm'),
            ReverseSideError::class => static fn(): object => new ReverseSideError(PassportElementType::DriverLicense, 'h', 'm'),
            SelfieError::class => static fn(): object => new SelfieError(PassportElementType::Passport, 'h', 'm'),
            TranslationFileError::class => static fn(): object => new TranslationFileError(PassportElementType::Passport, 'h', 'm'),
            TranslationFilesError::class => static fn(): object => new TranslationFilesError(PassportElementType::Passport, ['h'], 'm'),
        ];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     * @param array<string, mixed> $given arguments by parameter name, used instead of built ones
     *
     * @return T
     */
    public function build(string $class, array $given = []): object
    {
        $object = $this->make($class, $given);

        if (!$object instanceof $class) {
            throw new RuntimeException(sprintf('Built %s instead of %s.', $object::class, $class));
        }

        return $object;
    }

    /**
     * The public way to create the class: its constructor, or a static factory when the constructor is private.
     */
    public static function creation(string $class): ?ReflectionMethod
    {
        if (!class_exists($class)) {
            return null;
        }

        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();

        if ($constructor !== null && $constructor->isPublic()) {
            return $constructor;
        }

        foreach ($reflection->getMethods(ReflectionMethod::IS_STATIC | ReflectionMethod::IS_PUBLIC) as $method) {
            $returns = $method->getReturnType();

            if ($returns instanceof ReflectionNamedType && in_array($returns->getName(), ['self', 'static', $class], true)) {
                return $method;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $given arguments by parameter name, used instead of built ones
     */
    private function make(string $class, array $given = []): object
    {
        if ($given === [] && isset($this->recipes[$class])) {
            return ($this->recipes[$class])();
        }

        if (!class_exists($class) && !interface_exists($class) && !enum_exists($class)) {
            throw new RuntimeException(sprintf('Unknown type %s.', $class));
        }

        $reflection = new ReflectionClass($class);

        if ($reflection->isEnum()) {
            $cases = $reflection->getConstants();

            return array_values(array_filter($cases, is_object(...)))[0] ?? throw new RuntimeException('An enum without cases.');
        }

        if ($reflection->isInterface() || $reflection->isAbstract()) {
            return $this->make($this->firstSealed($reflection));
        }

        if ($reflection->getConstructor() === null) {
            return $reflection->newInstance();
        }

        $creation = self::creation($class) ?? throw new RuntimeException(sprintf('%s cannot be created.', $class));
        $arguments = [];

        // a factory by URL takes URLs for its strings
        $urls = str_contains($creation->getName(), 'Url');

        foreach ($creation->getParameters() as $parameter) {
            if (array_key_exists($parameter->getName(), $given)) {
                $arguments[$parameter->getName()] = $given[$parameter->getName()];
            } elseif (!$parameter->isOptional()) {
                $arguments[$parameter->getName()] = $this->value($parameter->getType(), $urls ? 'url' : $parameter->getName());
            }
        }

        return $creation->isStatic()
            ? $this->object($creation->invokeArgs(null, $arguments))
            : $reflection->newInstanceArgs($arguments);
    }

    private function value(?ReflectionType $type, string $name): mixed
    {
        if ($type === null || $type->allowsNull()) {
            return null;
        }

        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $option) {
            if ($option instanceof ReflectionNamedType && $option->isBuiltin()) {
                return match ($option->getName()) {
                    'int' => 1,
                    'float' => 1.0,
                    'bool' => false,
                    'array' => [],
                    'string' => str_contains(strtolower($name), 'url') ? 'https://example.com' : 'a',
                    default => throw new RuntimeException(sprintf('No value for %s $%s.', $option->getName(), $name)),
                };
            }
        }

        $first = $types[0];

        return $first instanceof ReflectionNamedType ? $this->make($first->getName()) : throw new RuntimeException('Intersection types are not supported.');
    }

    /**
     * Every class a sealed hierarchy allows, by full name.
     *
     * @param class-string $class
     *
     * @return list<class-string>
     */
    public static function sealed(string $class): array
    {
        $reflection = new ReflectionClass($class);

        if (preg_match('/@phpstan-sealed (\S+)/', (string) $reflection->getDocComment(), $match) !== 1) {
            throw new RuntimeException(sprintf('%s is not sealed.', $class));
        }

        $source = (string) file_get_contents((string) $reflection->getFileName());
        $members = [];

        foreach (explode('|', $match[1]) as $name) {
            $member = preg_match('/^use ([\w\\\\]+\\\\' . preg_quote($name, '/') . ');/m', $source, $import) === 1
                ? $import[1]
                : $reflection->getNamespaceName() . '\\' . $name;
            $members[] = class_exists($member) || interface_exists($member) ? $member : throw new RuntimeException(sprintf('Unknown %s in %s.', $name, $class));
        }

        return $members;
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function firstSealed(ReflectionClass $reflection): string
    {
        if (!str_contains((string) $reflection->getDocComment(), '@phpstan-sealed')) {
            throw new RuntimeException(sprintf('No recipe for %s.', $reflection->getName()));
        }

        return self::sealed($reflection->getName())[0];
    }

    private function object(mixed $value): object
    {
        return is_object($value) ? $value : throw new RuntimeException('A factory returned no object.');
    }
}
