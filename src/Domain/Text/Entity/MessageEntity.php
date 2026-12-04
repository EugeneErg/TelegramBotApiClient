<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Text\Entity;

use InvalidArgumentException;

/**
 * A special part of a text (bold, link, mention, ...). Offset and length are in UTF-16 code units.
 *
 * @phpstan-sealed BankCardNumber|Blockquote|Bold|BotCommand|Cashtag|Code|CustomEmoji|Email|ExpandableBlockquote|FormattedDateTime|Hashtag|Italic|Mention|PhoneNumber|Pre|Spoiler|Strikethrough|TextLink|TextMention|TonAddress|Underline|UnknownEntity|UrlLink
 */
abstract readonly class MessageEntity
{
    public function __construct(
        public int $offset,
        public int $length,
    ) {
        if ($offset < 0 || $length < 1) {
            throw new InvalidArgumentException('Entity offset must be non-negative and length positive.');
        }
    }

    public function end(): int
    {
        return $this->offset + $this->length;
    }
}
