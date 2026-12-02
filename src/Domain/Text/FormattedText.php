<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text;

use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\BotCommand;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity\MessageEntity;
use InvalidArgumentException;

/**
 * Text with entities, as received in messages and captions.
 *
 * Entity offsets are measured in UTF-16 code units, like Telegram does; use {@see substring()}
 * to get the text of an entity correctly for emoji and other characters outside the BMP.
 */
final readonly class FormattedText
{
    /** @var list<MessageEntity> */
    public array $entities;

    public function __construct(public string $text, MessageEntity ...$entities)
    {
        $length = self::utf16Length($text);

        foreach ($entities as $entity) {
            if ($entity->end() > $length) {
                throw new InvalidArgumentException(sprintf('Entity %s exceeds the text length.', $entity::class));
            }
        }

        $this->entities = array_values($entities);
    }

    public function substring(MessageEntity $entity): string
    {
        $utf16 = mb_convert_encoding($this->text, 'UTF-16LE', 'UTF-8');

        return mb_convert_encoding(substr($utf16, $entity->offset * 2, $entity->length * 2), 'UTF-8', 'UTF-16LE');
    }

    /**
     * @template T of MessageEntity
     *
     * @param class-string<T> $kind
     *
     * @return list<T>
     */
    public function entitiesOf(string $kind): array
    {
        return array_values(array_filter($this->entities, static fn(MessageEntity $entity): bool => $entity instanceof $kind));
    }

    /**
     * The bot command the text starts with, e.g. "/start" for "/start@my_bot payload".
     */
    public function leadingCommand(): ?string
    {
        foreach ($this->entitiesOf(BotCommand::class) as $command) {
            if ($command->offset === 0) {
                return explode('@', $this->substring($command), 2)[0];
            }
        }

        return null;
    }

    public static function utf16Length(string $text): int
    {
        return intdiv(strlen(mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')), 2);
    }
}
