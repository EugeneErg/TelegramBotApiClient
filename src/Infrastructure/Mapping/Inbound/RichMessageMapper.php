<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Message\Content\RichContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButtonStyle;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Text\CustomEmojiId;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use InvalidArgumentException;
use ValueError;

/**
 * Received rich messages. Unknown or malformed blocks and text fragments become
 * Unsupported* values instead of failing the whole message.
 *
 * @internal
 */
final readonly class RichMessageMapper
{
    private const STYLES = [
        W\RichTextBold::class => Text\TextStyle::Bold,
        W\RichTextItalic::class => Text\TextStyle::Italic,
        W\RichTextUnderline::class => Text\TextStyle::Underline,
        W\RichTextStrikethrough::class => Text\TextStyle::Strikethrough,
        W\RichTextSpoiler::class => Text\TextStyle::Spoiler,
        W\RichTextSubscript::class => Text\TextStyle::Subscript,
        W\RichTextSuperscript::class => Text\TextStyle::Superscript,
        W\RichTextMarked::class => Text\TextStyle::Marked,
        W\RichTextCode::class => Text\TextStyle::Code,
    ];

    public function __construct(
        private UserMapper $users,
        private FileMapper $files,
        private KeyboardMapper $keyboards,
        private Normalizer $normalizer,
    ) {}

    public function content(W\RichMessage $message): RichContent
    {
        return new RichContent($this->blocks($message->blocks), $message->isRtl ?? false);
    }

    /**
     * @param W\RichText|string|list<mixed> $text
     */
    public function text(W\RichText|string|array $text): Text\RichText
    {
        if (is_string($text)) {
            return new Text\PlainText($text);
        }

        if (is_array($text)) {
            return new Text\Fragments(...array_map($this->part(...), $text));
        }

        $style = self::STYLES[$text::class] ?? null;

        if ($style !== null && property_exists($text, 'text')) {
            /** @var W\RichText|string|list<mixed> $inner */
            $inner = $text->text;

            return new Text\Styled($style, $this->text($inner));
        }

        try {
            return match (true) {
                $text instanceof W\RichTextUrl => new Text\Linked(Text\LinkKind::Url, $this->text($text->text), $text->url),
                $text instanceof W\RichTextEmailAddress => new Text\Linked(Text\LinkKind::EmailAddress, $this->text($text->text), $text->emailAddress),
                $text instanceof W\RichTextPhoneNumber => new Text\Linked(Text\LinkKind::PhoneNumber, $this->text($text->text), $text->phoneNumber),
                $text instanceof W\RichTextBankCardNumber => new Text\Linked(Text\LinkKind::BankCardNumber, $this->text($text->text), $text->bankCardNumber),
                $text instanceof W\RichTextTonAddress => new Text\Linked(Text\LinkKind::TonAddress, $this->text($text->text), $text->address),
                $text instanceof W\RichTextMention => new Text\Linked(Text\LinkKind::Mention, $this->text($text->text), $text->username),
                $text instanceof W\RichTextHashtag => new Text\Linked(Text\LinkKind::Hashtag, $this->text($text->text), $text->hashtag),
                $text instanceof W\RichTextCashtag => new Text\Linked(Text\LinkKind::Cashtag, $this->text($text->text), $text->cashtag),
                $text instanceof W\RichTextBotCommand => new Text\Linked(Text\LinkKind::BotCommand, $this->text($text->text), $text->botCommand),
                $text instanceof W\RichTextDateTime => new Text\FormattedDate($this->text($text->text), UserMapper::date($text->unixTime), $text->dateTimeFormat),
                $text instanceof W\RichTextTextMention => new Text\UserMention($this->text($text->text), $this->users->user($text->user)),
                $text instanceof W\RichTextCustomEmoji => new Text\CustomEmojiText(new CustomEmojiId($text->customEmojiId), $text->alternativeText),
                $text instanceof W\RichTextMathematicalExpression => new Text\MathText($text->expression),
                $text instanceof W\RichTextButton => new Text\ButtonText($this->button($text->button)),
                $text instanceof W\RichTextAnchor => new Text\Anchor($text->name),
                $text instanceof W\RichTextAnchorLink => new Text\AnchorLink($this->text($text->text), $text->anchorName),
                $text instanceof W\RichTextReference => new Text\Reference($this->text($text->text), $text->name),
                $text instanceof W\RichTextReferenceLink => new Text\ReferenceLink($this->text($text->text), $text->referenceName),
                default => $this->unsupportedText($text),   // a rich text kind newer than this version
            };
        } catch (InvalidArgumentException) {
            return $this->unsupportedText($text);
        }
    }

    private function part(mixed $part): Text\RichText
    {
        // @infection-ignore-all the hydrator only gives rich text, strings and lists of them here; the rest is for the type system
        return match (true) {
            $part instanceof W\RichText, is_string($part) => $this->text($part),
            is_array($part) => $this->text(array_values($part)),
            default => new Text\UnsupportedRichText('unknown', []),
        };
    }

    private function button(W\RichMessageButton $button): RichButton
    {
        $text = $this->text($button->text);
        $plain = $text->plainText() === '' ? '?' : $text->plainText();
        $action = $button->disabled !== null ? null : $this->keyboards->button(new W\InlineKeyboardButton(
            $plain,
            url: $button->url,
            callbackData: $button->callbackData,
            webApp: $button->webApp,
            loginUrl: $button->loginUrl,
            switchInlineQuery: $button->switchInlineQuery,
            switchInlineQueryCurrentChat: $button->switchInlineQueryCurrentChat,
            switchInlineQueryChosenChat: $button->switchInlineQueryChosenChat,
            copyText: $button->copyText,
        ));

        return new RichButton($text, $action, $button->style === null ? null : RichButtonStyle::tryFrom($button->style));
    }

    /**
     * @param array<mixed> $blocks
     *
     * @return list<Block\RichBlock>
     */
    private function blocks(array $blocks): array
    {
        $mapped = [];

        foreach ($blocks as $block) {
            if ($block instanceof W\RichBlock) {
                $mapped[] = $this->block($block);
            }
        }

        return $mapped;
    }

    private function block(W\RichBlock $block): Block\RichBlock
    {
        try {
            return match (true) {
                $block instanceof W\RichBlockParagraph => new Block\Paragraph($this->text($block->text)),
                $block instanceof W\RichBlockSectionHeading => new Block\Heading($this->text($block->text), $block->size),
                $block instanceof W\RichBlockPreformatted => new Block\Preformatted($this->text($block->text), $block->language),
                $block instanceof W\RichBlockFooter => new Block\Footer($this->text($block->text)),
                $block instanceof W\RichBlockDivider => new Block\Divider(),
                $block instanceof W\RichBlockMathematicalExpression => new Block\MathBlock($block->expression),
                $block instanceof W\RichBlockAnchor => new Block\AnchorBlock($block->name),
                $block instanceof W\RichBlockList => new Block\ListBlock(array_map($this->listItem(...), $block->items)),
                $block instanceof W\RichBlockBlockQuotation => new Block\Quotation($this->blocks($block->blocks), $this->optionalText($block->credit)),
                $block instanceof W\RichBlockExpandableBlockQuotation => new Block\Quotation($this->blocks($block->blocks), $this->optionalText($block->credit), expandable: true),
                $block instanceof W\RichBlockPullQuotation => new Block\PullQuote($this->text($block->text), $this->optionalText($block->credit)),
                $block instanceof W\RichBlockCollage => new Block\Gallery(Block\GalleryKind::Collage, $this->blocks($block->blocks), $this->caption($block->caption)),
                $block instanceof W\RichBlockSlideshow => new Block\Gallery(Block\GalleryKind::Slideshow, $this->blocks($block->blocks), $this->caption($block->caption)),
                $block instanceof W\RichBlockTable => new Block\Table(
                    array_map(fn(array $row): array => array_map($this->cell(...), $row), $block->cells),
                    $block->isBordered ?? false,
                    $block->isStriped ?? false,
                    $block->isCompact ?? false,
                    $this->optionalText($block->caption),
                ),
                $block instanceof W\RichBlockDetails => new Block\Details($this->text($block->summary), $this->blocks($block->blocks), $block->isOpen ?? false),
                $block instanceof W\RichBlockMap => new Block\MapBlock(
                    new GeoPoint($block->location->latitude, $block->location->longitude),
                    $block->zoom,
                    $block->width,
                    $block->height,
                    $this->caption($block->caption),
                ),
                $block instanceof W\RichBlockButtons => new Block\ButtonRow(
                    array_map($this->button(...), $block->buttons),
                    $block->align === null ? null : Block\HorizontalAlignment::from($block->align),
                ),
                $block instanceof W\RichBlockPhoto => new Block\MediaBlock($this->files->photoSizes($block->photo), $this->caption($block->caption), $block->hasSpoiler ?? false),
                $block instanceof W\RichBlockVideo => new Block\MediaBlock($this->files->video($block->video), $this->caption($block->caption), $block->hasSpoiler ?? false),
                $block instanceof W\RichBlockAnimation => new Block\MediaBlock($this->files->animation($block->animation), $this->caption($block->caption), $block->hasSpoiler ?? false),
                $block instanceof W\RichBlockAudio => new Block\MediaBlock($this->files->audio($block->audio), $this->caption($block->caption)),
                $block instanceof W\RichBlockDocument => new Block\MediaBlock($this->files->document($block->document), $this->caption($block->caption)),
                $block instanceof W\RichBlockVoiceNote => new Block\MediaBlock($this->files->voice($block->voiceNote), $this->caption($block->caption)),
                $block instanceof W\RichBlockThinking => new Block\Thinking($this->text($block->text)),
                $block instanceof W\UnknownRichBlock => new Block\UnsupportedBlock($block->type, $this->data($block->data)),
            };
        } catch (ValueError|InvalidArgumentException) {
            return $this->unsupportedBlock($block);
        }
    }

    private function listItem(W\RichBlockListItem $item): Block\ListItem
    {
        return new Block\ListItem(
            $this->blocks($item->blocks),
            $item->hasCheckbox === true ? ($item->isChecked ?? false) : null,
            $item->value,
            $item->type === null ? null : Block\ListLabelType::from($item->type),
            $item->label,
        );
    }

    private function cell(W\RichBlockTableCell $cell): Block\TableCell
    {
        return new Block\TableCell(
            $cell->text === null ? null : $this->text($cell->text),
            $cell->isHeader ?? false,
            $cell->colspan ?? 1,
            $cell->rowspan ?? 1,
            Block\HorizontalAlignment::from($cell->align),
            Block\VerticalAlignment::from($cell->valign),
        );
    }

    private function caption(?W\RichBlockCaption $caption): ?Block\Caption
    {
        return $caption === null ? null : new Block\Caption($this->text($caption->text), $this->optionalText($caption->credit));
    }

    /**
     * @param W\RichText|string|list<mixed>|null $text
     */
    private function optionalText(W\RichText|string|array|null $text): ?Text\RichText
    {
        return $text === null ? null : $this->text($text);
    }

    private function unsupportedText(W\RichText $text): Text\UnsupportedRichText
    {
        $data = $this->normalized($text);

        return new Text\UnsupportedRichText(is_string($data['type'] ?? null) ? $data['type'] : 'unknown', $data);
    }

    private function unsupportedBlock(W\RichBlock $block): Block\UnsupportedBlock
    {
        $data = $this->normalized($block);

        return new Block\UnsupportedBlock(is_string($data['type'] ?? null) ? $data['type'] : 'unknown', $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalized(object $value): array
    {
        $data = $this->normalizer->normalize($value, null);

        return $this->data(is_array($data) ? $data : []);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<string, mixed>
     */
    private function data(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            // @infection-ignore-all PHP keeps numeric keys as integers whatever the cast; the cast is for the type system
            $result[(string) $key] = $value;
        }

        return $result;
    }
}
