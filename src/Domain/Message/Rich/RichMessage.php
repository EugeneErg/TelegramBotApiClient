<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use InvalidArgumentException;

/**
 * A rich formatted message (headings, lists, tables, embedded media…) described in
 * Telegram's rich HTML or Markdown. Send it like any other content:
 *
 *     $bot->send(RichMessage::html('<h1>Отчёт</h1><p><img src="tg://photo?id=chart"></p>', [
 *         new RichMedia('chart', new PhotoMessage(LocalFile::fromPath('/tmp/chart.png'))),
 *     ]), $chat);
 *
 * Rich HTML and Markdown are their own dialects, not the parse modes of ordinary messages.
 */
final readonly class RichMessage implements OutgoingContent
{
    /** @var list<RichMedia> */
    public array $media;

    /**
     * @param array<mixed> $media
     */
    private function __construct(
        public RichFormat $format,
        public string $source,
        array $media,
        public bool $rightToLeft,
        public bool $detectEntities,
    ) {
        if (trim($source) === '') {
            throw new InvalidArgumentException('A rich message must not be empty.');
        }

        Elements::check($media, 'Rich message media', RichMedia::class);
        /** @var list<RichMedia> $media */
        $media = array_values($media);
        $ids = array_map(static fn(RichMedia $item): string => $item->id, $media);

        if (count($ids) !== count(array_unique($ids))) {
            throw new InvalidArgumentException('Rich message media ids must be unique.');
        }

        $this->media = $media;
    }

    /**
     * @param list<RichMedia> $media files referenced from the HTML by tg://…?id= links
     * @param bool $detectEntities let Telegram find URLs, mentions, hashtags, commands and phone numbers in the text
     */
    public static function html(string $html, array $media = [], bool $rightToLeft = false, bool $detectEntities = true): self
    {
        return new self(RichFormat::Html, $html, $media, $rightToLeft, $detectEntities);
    }

    /**
     * @param list<RichMedia> $media files referenced from the Markdown by tg://…?id= links
     * @param bool $detectEntities let Telegram find URLs, mentions, hashtags, commands and phone numbers in the text
     */
    public static function markdown(string $markdown, array $media = [], bool $rightToLeft = false, bool $detectEntities = true): self
    {
        return new self(RichFormat::Markdown, $markdown, $media, $rightToLeft, $detectEntities);
    }
}
