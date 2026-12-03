<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * Text pointing somewhere: a URL, an e-mail, a phone, a @username, a #hashtag, a /command…
 */
final readonly class Linked implements RichText
{
    /**
     * @param string $target the URL, address, number, username, tag or command, as Telegram gives it
     */
    public function __construct(public LinkKind $kind, public RichText $text, public string $target) {}

    public function plainText(): string
    {
        return $this->text->plainText();
    }
}
