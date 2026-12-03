<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use EugeneErg\TelegramBotApiClient\Domain\Text\Entity;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use LogicException;

/**
 * @internal
 */
final readonly class TextMapper
{
    private const SIMPLE_ENTITIES = [
        Entity\Mention::class => 'mention',
        Entity\Hashtag::class => 'hashtag',
        Entity\Cashtag::class => 'cashtag',
        Entity\BotCommand::class => 'bot_command',
        Entity\UrlLink::class => 'url',
        Entity\Email::class => 'email',
        Entity\PhoneNumber::class => 'phone_number',
        Entity\BankCardNumber::class => 'bank_card_number',
        Entity\TonAddress::class => 'ton_address',
        Entity\Bold::class => 'bold',
        Entity\Italic::class => 'italic',
        Entity\Underline::class => 'underline',
        Entity\Strikethrough::class => 'strikethrough',
        Entity\Spoiler::class => 'spoiler',
        Entity\Blockquote::class => 'blockquote',
        Entity\ExpandableBlockquote::class => 'expandable_blockquote',
        Entity\Code::class => 'code',
    ];

    public function __construct(private UserMapper $users) {}

    /**
     * @return array{text: string, parseMode: ?string, entities: ?list<W\MessageEntity>}
     */
    public function text(MessageText $text): array
    {
        return [
            'text' => $text->text,
            'parseMode' => $text->parseMode?->value,
            'entities' => $text->entities === [] ? null : array_map($this->entity(...), $text->entities),
        ];
    }

    public function entity(Entity\MessageEntity $entity): W\MessageEntity
    {
        $simple = self::SIMPLE_ENTITIES[$entity::class] ?? null;

        if ($simple !== null) {
            return new W\MessageEntity($simple, $entity->offset, $entity->length);
        }

        return match (true) {
            $entity instanceof Entity\Pre => new W\MessageEntity('pre', $entity->offset, $entity->length, language: $entity->language),
            $entity instanceof Entity\TextLink => new W\MessageEntity('text_link', $entity->offset, $entity->length, url: $entity->url->value),
            $entity instanceof Entity\TextMention => new W\MessageEntity('text_mention', $entity->offset, $entity->length, user: $this->users->user($entity->user)),
            $entity instanceof Entity\CustomEmoji => new W\MessageEntity('custom_emoji', $entity->offset, $entity->length, customEmojiId: $entity->emojiId->value),
            $entity instanceof Entity\FormattedDateTime => new W\MessageEntity(
                'date_time',
                $entity->offset,
                $entity->length,
                unixTime: $entity->dateTime->getTimestamp(),
                dateTimeFormat: $entity->format,
            ),
            $entity instanceof Entity\UnknownEntity => new W\MessageEntity($entity->type, $entity->offset, $entity->length),
            default => throw new LogicException(sprintf('Unsupported entity %s.', $entity::class)),
        };
    }
}
