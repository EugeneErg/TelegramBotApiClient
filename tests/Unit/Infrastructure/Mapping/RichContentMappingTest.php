<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\File\VoiceFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\UrlButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\RichContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class RichContentMappingTest extends TestCase
{
    public function testEveryBlockKind(): void
    {
        $rich = $this->rich([
            ['type' => 'heading', 'text' => 'Отчёт', 'size' => 2],
            ['type' => 'paragraph', 'text' => ['Итог: ', ['type' => 'bold', 'text' => ['рост ', ['type' => 'italic', 'text' => '5%']]]]],
            ['type' => 'pre', 'text' => 'echo 1;', 'language' => 'php'],
            ['type' => 'footer', 'text' => 'подвал'],
            ['type' => 'divider'],
            ['type' => 'mathematical_expression', 'expression' => 'e^{i\pi}+1=0'],
            ['type' => 'anchor', 'name' => 'top'],
            ['type' => 'list', 'items' => [
                ['label' => '1.', 'blocks' => [['type' => 'paragraph', 'text' => 'раз']], 'value' => 1, 'type' => '1'],
                ['label' => '☑', 'blocks' => [['type' => 'paragraph', 'text' => 'два']], 'has_checkbox' => true, 'is_checked' => true],
            ]],
            ['type' => 'blockquote', 'blocks' => [['type' => 'paragraph', 'text' => 'цитата']], 'credit' => 'автор'],
            ['type' => 'expandable_blockquote', 'blocks' => [['type' => 'paragraph', 'text' => 'длинно']]],
            ['type' => 'pullquote', 'text' => 'крупно'],
            ['type' => 'collage', 'blocks' => [['type' => 'photo', 'photo' => [Fixtures::photoSize('p', 90)], 'has_spoiler' => true]], 'caption' => ['text' => 'подпись', 'credit' => 'фото']],
            ['type' => 'slideshow', 'blocks' => [['type' => 'voice_note', 'voice_note' => ['file_id' => 'v', 'file_unique_id' => 'vu', 'duration' => 3]]]],
            ['type' => 'table', 'cells' => [
                [['text' => 'A', 'is_header' => true, 'align' => 'center', 'valign' => 'middle'], ['align' => 'left', 'valign' => 'top']],
                [['text' => '1', 'colspan' => 2, 'align' => 'right', 'valign' => 'bottom']],
            ], 'is_bordered' => true, 'caption' => 'таблица'],
            ['type' => 'details', 'summary' => 'подробнее', 'blocks' => [['type' => 'paragraph', 'text' => 'скрыто']], 'is_open' => true],
            ['type' => 'map', 'location' => ['latitude' => 55.75, 'longitude' => 37.62], 'zoom' => 12, 'width' => 600, 'height' => 300],
            ['type' => 'buttons', 'buttons' => [
                ['text' => 'Сайт', 'url' => 'https://example.com', 'style' => 'link'],
                ['text' => 'Ок', 'callback_data' => 'ok'],
                ['text' => 'Нельзя', 'disabled' => []],
            ], 'align' => 'center'],
        ]);

        self::assertFalse($rich->rightToLeft);
        [$heading, $paragraph, $pre, $footer, $divider, $math, $anchor, $list, $quote, $expandable, $pull, $collage, $slideshow, $table, $details, $map, $buttons] = $rich->blocks;

        self::assertInstanceOf(Block\Heading::class, $heading);
        self::assertSame(2, $heading->level);
        self::assertInstanceOf(Block\Paragraph::class, $paragraph);
        self::assertSame('Итог: рост 5%', $paragraph->text->plainText());
        self::assertInstanceOf(Text\Fragments::class, $paragraph->text);
        $bold = $paragraph->text->parts[1];
        self::assertInstanceOf(Text\Styled::class, $bold);
        self::assertSame(Text\TextStyle::Bold, $bold->style);
        self::assertInstanceOf(Block\Preformatted::class, $pre);
        self::assertSame('php', $pre->language);
        self::assertInstanceOf(Block\Footer::class, $footer);
        self::assertInstanceOf(Block\Divider::class, $divider);
        self::assertInstanceOf(Block\MathBlock::class, $math);
        self::assertInstanceOf(Block\AnchorBlock::class, $anchor);

        self::assertInstanceOf(Block\ListBlock::class, $list);
        self::assertSame([null, true], [$list->items[0]->checked, $list->items[1]->checked]);
        self::assertSame(Block\ListLabelType::Numbers, $list->items[0]->labelType);
        self::assertSame('1.', $list->items[0]->label);

        self::assertInstanceOf(Block\Quotation::class, $quote);
        self::assertFalse($quote->expandable);
        self::assertSame('автор', $quote->credit?->plainText());
        self::assertInstanceOf(Block\Quotation::class, $expandable);
        self::assertTrue($expandable->expandable);
        self::assertInstanceOf(Block\PullQuote::class, $pull);

        self::assertInstanceOf(Block\Gallery::class, $collage);
        self::assertSame(Block\GalleryKind::Collage, $collage->kind);
        self::assertSame('фото', $collage->caption?->credit?->plainText());
        $photo = $collage->blocks[0];
        self::assertInstanceOf(Block\MediaBlock::class, $photo);
        self::assertInstanceOf(PhotoSizes::class, $photo->file);
        self::assertTrue($photo->hasSpoiler);
        self::assertInstanceOf(Block\Gallery::class, $slideshow);
        self::assertInstanceOf(Block\MediaBlock::class, $slideshow->blocks[0]);
        self::assertInstanceOf(VoiceFile::class, $slideshow->blocks[0]->file);

        self::assertInstanceOf(Block\Table::class, $table);
        self::assertTrue($table->bordered);
        self::assertTrue($table->rows[0][0]->header);
        self::assertSame(Block\HorizontalAlignment::Center, $table->rows[0][0]->align);
        self::assertNull($table->rows[0][1]->text);
        self::assertSame(2, $table->rows[1][0]->colspan);

        self::assertInstanceOf(Block\Details::class, $details);
        self::assertTrue($details->open);
        self::assertInstanceOf(Block\MapBlock::class, $map);
        self::assertSame(55.75, $map->center->latitude);

        self::assertInstanceOf(Block\ButtonRow::class, $buttons);
        self::assertSame(Block\HorizontalAlignment::Center, $buttons->align);
        self::assertInstanceOf(UrlButton::class, $buttons->buttons[0]->action);
        self::assertSame(RichButtonStyle::Link, $buttons->buttons[0]->style);
        self::assertInstanceOf(CallbackButton::class, $buttons->buttons[1]->action);
        self::assertTrue($buttons->buttons[2]->isDisabled());
    }

    public function testEveryTextKind(): void
    {
        $text = $this->paragraphText([
            ['type' => 'url', 'text' => 'сайт', 'url' => 'https://example.com'],
            ['type' => 'email_address', 'text' => 'почта', 'email_address' => 'a@b.c'],
            ['type' => 'phone_number', 'text' => 'тел', 'phone_number' => '+1'],
            ['type' => 'bank_card_number', 'text' => 'карта', 'bank_card_number' => '4242'],
            ['type' => 'ton_address', 'text' => 'ton', 'address' => 'EQ'],
            ['type' => 'mention', 'text' => '@bot', 'username' => 'bot'],
            ['type' => 'hashtag', 'text' => '#tag', 'hashtag' => 'tag'],
            ['type' => 'cashtag', 'text' => '$USD', 'cashtag' => 'USD'],
            ['type' => 'bot_command', 'text' => '/start', 'bot_command' => 'start'],
            ['type' => 'date_time', 'text' => 'завтра', 'unix_time' => 1_700_000_000, 'date_time_format' => 'r'],
            ['type' => 'text_mention', 'text' => 'Ваня', 'user' => Fixtures::user()],
            ['type' => 'custom_emoji', 'custom_emoji_id' => 'e1', 'alternative_text' => '🙂'],
            ['type' => 'mathematical_expression', 'expression' => 'x^2'],
            ['type' => 'button', 'button' => ['text' => 'Жми', 'copy_text' => ['text' => 'скопировано']]],
            ['type' => 'anchor', 'name' => 'a1'],
            ['type' => 'anchor_link', 'text' => 'наверх', 'anchor_name' => ''],
            ['type' => 'reference', 'text' => 'сноска', 'name' => 'r1'],
            ['type' => 'reference_link', 'text' => '[1]', 'reference_name' => 'r1'],
            ['type' => 'underline', 'text' => 'u'],
            ['type' => 'strikethrough', 'text' => 's'],
            ['type' => 'spoiler', 'text' => 'sp'],
            ['type' => 'subscript', 'text' => 'sub'],
            ['type' => 'superscript', 'text' => 'sup'],
            ['type' => 'marked', 'text' => 'm'],
            ['type' => 'code', 'text' => 'c'],
        ]);

        self::assertInstanceOf(Text\Fragments::class, $text);
        $kinds = array_map(static fn(Text\RichText $part): string => $part instanceof Text\Linked ? $part->kind->value : ($part instanceof Text\Styled ? $part->style->value : $part::class), $text->parts);

        self::assertSame([
            'url', 'email_address', 'phone_number', 'bank_card_number', 'ton_address', 'mention', 'hashtag', 'cashtag', 'bot_command',
            Text\FormattedDate::class, Text\UserMention::class, Text\CustomEmojiText::class, Text\MathText::class, Text\ButtonText::class,
            Text\Anchor::class, Text\AnchorLink::class, Text\Reference::class, Text\ReferenceLink::class,
            'underline', 'strikethrough', 'spoiler', 'subscript', 'superscript', 'marked', 'code',
        ], $kinds);
        self::assertSame('сайтпочтателкартаton@bot#tag$USD/startзавтраВаня🙂x^2Жминаверхсноска[1]usspsubsupmc', $text->plainText());
    }

    public function testUnknownAndMalformedPartsDoNotBreakTheMessage(): void
    {
        $rich = $this->rich([
            ['type' => 'hologram', 'depth' => 3],
            ['type' => 'heading', 'text' => 'слишком мелко', 'size' => 9],
            ['type' => 'paragraph', 'text' => ['ok ', ['type' => 'sparkle', 'text' => 'new']]],
        ], rtl: true);

        self::assertTrue($rich->rightToLeft);
        self::assertInstanceOf(Block\UnsupportedBlock::class, $rich->blocks[0]);
        self::assertSame('hologram', $rich->blocks[0]->type);
        self::assertInstanceOf(Block\UnsupportedBlock::class, $rich->blocks[1]);
        self::assertSame('heading', $rich->blocks[1]->type);
        self::assertInstanceOf(Block\Paragraph::class, $rich->blocks[2]);
        self::assertInstanceOf(Text\Fragments::class, $rich->blocks[2]->text);
        self::assertInstanceOf(Text\UnsupportedRichText::class, $rich->blocks[2]->text->parts[1]);
        self::assertSame('ok ', $rich->blocks[2]->text->plainText());
    }

    /**
     * @param list<array<string, mixed>> $blocks
     */
    private function rich(array $blocks, bool $rtl = false): RichContent
    {
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['rich_message' => ['blocks' => $blocks, 'is_rtl' => $rtl]]), W\Message::class));
        self::assertInstanceOf(RichContent::class, $message->content);

        return $message->content;
    }

    /**
     * @param list<array<string, mixed>> $parts
     */
    private function paragraphText(array $parts): Text\RichText
    {
        $paragraph = $this->rich([['type' => 'paragraph', 'text' => $parts]])->blocks[0];
        self::assertInstanceOf(Block\Paragraph::class, $paragraph);

        return $paragraph->text;
    }
}
