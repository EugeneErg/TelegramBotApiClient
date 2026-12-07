<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Domain\Text\Entity;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class TextMapper
{
    private const SIMPLE_ENTITIES = [
        'mention' => Entity\Mention::class,
        'hashtag' => Entity\Hashtag::class,
        'cashtag' => Entity\Cashtag::class,
        'bot_command' => Entity\BotCommand::class,
        'url' => Entity\UrlLink::class,
        'email' => Entity\Email::class,
        'phone_number' => Entity\PhoneNumber::class,
        'bank_card_number' => Entity\BankCardNumber::class,
        'ton_address' => Entity\TonAddress::class,
        'bold' => Entity\Bold::class,
        'italic' => Entity\Italic::class,
        'underline' => Entity\Underline::class,
        'strikethrough' => Entity\Strikethrough::class,
        'spoiler' => Entity\Spoiler::class,
        'blockquote' => Entity\Blockquote::class,
        'expandable_blockquote' => Entity\ExpandableBlockquote::class,
        'code' => Entity\Code::class,
    ];

    public function __construct(
        private UserMapper $users,
        private Normalizer $normalizer,
    ) {}

    /**
     * @param list<W\MessageEntity>|null $entities
     */
    public function formatted(string $text, ?array $entities): FormattedText
    {
        return new FormattedText($text, ...array_map($this->entity(...), $entities ?? []));
    }

    /**
     * @param list<W\MessageEntity>|null $entities
     */
    public function optional(?string $text, ?array $entities): ?FormattedText
    {
        return $text === null || $text === '' ? null : $this->formatted($text, $entities);
    }

    private function entity(W\MessageEntity $entity): Entity\MessageEntity
    {
        try {
            return $this->known($entity) ?? $this->unknown($entity);
        } catch (InvalidArgumentException) {
            return $this->unknown($entity);
        }
    }

    private function known(W\MessageEntity $entity): ?Entity\MessageEntity
    {
        $simple = self::SIMPLE_ENTITIES[$entity->type] ?? null;

        if ($simple !== null) {
            return new $simple($entity->offset, $entity->length);
        }

        return match (true) {
            $entity->type === 'pre' => new Entity\Pre($entity->offset, $entity->length, $entity->language),
            $entity->type === 'text_link' && $entity->url !== null => new Entity\TextLink($entity->offset, $entity->length, new Url($entity->url)),
            $entity->type === 'text_mention' && $entity->user !== null => new Entity\TextMention($entity->offset, $entity->length, $this->users->user($entity->user)),
            $entity->type === 'custom_emoji' && $entity->customEmojiId !== null => new Entity\CustomEmoji($entity->offset, $entity->length, new CustomEmojiId($entity->customEmojiId)),
            $entity->type === 'date_time' && $entity->unixTime !== null => new Entity\FormattedDateTime($entity->offset, $entity->length, UserMapper::date($entity->unixTime), $entity->dateTimeFormat),
            default => null,
        };
    }

    private function unknown(W\MessageEntity $entity): Entity\UnknownEntity
    {
        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($entity, null);

        return new Entity\UnknownEntity(max(0, $entity->offset), max(1, $entity->length), $entity->type, $data);
    }
}
