<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich;

use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\InlineMessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\OutgoingContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Blocks;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Details;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Gallery;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListBlock;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\MediaEmbed;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Quotation;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\RichBlock;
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
 * Rich HTML and Markdown are their own dialects, not the parse modes of ordinary messages;
 * RichMessage::blocks() builds the same from typed blocks without any markup.
 */
final readonly class RichMessage implements OutgoingContent, InlineMessageContent
{
    /** @var list<RichMedia> */
    public array $media;

    /** @var list<RichBlock> */
    public array $blocks;

    /**
     * @param ?string $source the HTML or Markdown; null for a message built from blocks
     * @param array<mixed> $media
     * @param array<mixed> $blocks
     */
    private function __construct(
        public RichFormat $format,
        public ?string $source,
        array $media,
        array $blocks,
        public bool $rightToLeft,
        public bool $detectEntities,
    ) {
        $this->blocks = Blocks::of($blocks, 'Rich message blocks');

        if ($source === null ? $this->blocks === [] : trim($source) === '') {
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
        return new self(RichFormat::Html, $html, $media, [], $rightToLeft, $detectEntities);
    }

    /**
     * @param list<RichMedia> $media files referenced from the Markdown by tg://…?id= links
     * @param bool $detectEntities let Telegram find URLs, mentions, hashtags, commands and phone numbers in the text
     */
    public static function markdown(string $markdown, array $media = [], bool $rightToLeft = false, bool $detectEntities = true): self
    {
        return new self(RichFormat::Markdown, $markdown, $media, [], $rightToLeft, $detectEntities);
    }

    /**
     * A message built from blocks: no markup to escape, every part typed.
     *
     *     RichMessage::blocks([
     *         new Heading(new PlainText('Отчёт')),
     *         new Paragraph(new Fragments(new PlainText('Рост '), new Styled(TextStyle::Bold, new PlainText('5%')))),
     *         new MediaEmbed(new PhotoMessage(LocalFile::fromPath('/tmp/chart.png')), new Caption(new PlainText('График'))),
     *     ]);
     *
     * @param list<RichBlock> $blocks
     * @param bool $detectEntities let Telegram find URLs, mentions, hashtags, commands and phone numbers in the text
     */
    public static function blocks(array $blocks, bool $rightToLeft = false, bool $detectEntities = true): self
    {
        return new self(RichFormat::Blocks, null, [], $blocks, $rightToLeft, $detectEntities);
    }

    /**
     * Whether some media must be uploaded or fetched by URL (drafts allow only files already on Telegram).
     */
    public function uploadsFiles(): bool
    {
        foreach ($this->media as $media) {
            if (!$media->isStoredOnTelegram()) {
                return true;
            }
        }

        return self::blocksUpload($this->blocks);
    }

    /**
     * @param list<RichBlock> $blocks
     */
    private static function blocksUpload(array $blocks): bool
    {
        foreach ($blocks as $block) {
            $nested = match (true) {
                $block instanceof MediaEmbed => !$block->isStoredOnTelegram(),
                $block instanceof Quotation, $block instanceof Gallery, $block instanceof Details => self::blocksUpload($block->blocks),
                $block instanceof ListBlock => self::blocksUpload(array_merge(...array_map(static fn(ListItem $item): array => $item->blocks, $block->items))),
                default => false,
            };

            if ($nested) {
                return true;
            }
        }

        return false;
    }
}
