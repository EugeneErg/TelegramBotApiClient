<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Outbound;

use Closure;
use EugeneErg\TelegramBotApiClient\Domain\File\AnimationFile;
use EugeneErg\TelegramBotApiClient\Domain\File\AudioFile;
use EugeneErg\TelegramBotApiClient\Domain\File\DocumentFile;
use EugeneErg\TelegramBotApiClient\Domain\File\PhotoSizes;
use EugeneErg\TelegramBotApiClient\Domain\File\VideoFile;
use EugeneErg\TelegramBotApiClient\Domain\File\VoiceFile;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;
use ReflectionClass;

/**
 * Blocks of a rich message to send. What Telegram would not accept, or would silently
 * ignore, is rejected here: unknown parts, received-only details, the thinking placeholder
 * outside drafts, button features rich buttons do not have.
 *
 * @internal
 */
final readonly class RichBlockMapper
{
    private const STYLES = [
        'bold' => W\RichTextBold::class,
        'italic' => W\RichTextItalic::class,
        'underline' => W\RichTextUnderline::class,
        'strikethrough' => W\RichTextStrikethrough::class,
        'spoiler' => W\RichTextSpoiler::class,
        'subscript' => W\RichTextSubscript::class,
        'superscript' => W\RichTextSuperscript::class,
        'marked' => W\RichTextMarked::class,
        'code' => W\RichTextCode::class,
    ];

    /**
     * @param Closure(Outgoing\PhotoMessage|Outgoing\VideoMessage|Outgoing\AnimationMessage|Outgoing\AudioMessage|Outgoing\DocumentMessage|Outgoing\VoiceMessage): (W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaVoiceNote) $media
     */
    public function __construct(
        private UserMapper $users,
        private Closure $media,
    ) {}

    /**
     * @param list<Block\RichBlock> $blocks
     *
     * @return list<W\InputRichBlock>
     */
    public function blocks(array $blocks, bool $draft): array
    {
        return array_map(fn(Block\RichBlock $block): W\InputRichBlock => $this->block($block, $draft), $blocks);
    }

    /**
     * @return W\RichText|string|list<W\RichText|string>
     */
    public function text(Text\RichText $text): W\RichText|string|array
    {
        $linked = fn(Text\Linked $link): W\RichText => match ($link->kind) {
            Text\LinkKind::Url => new W\RichTextUrl($this->text($link->text), $link->target),
            Text\LinkKind::EmailAddress => new W\RichTextEmailAddress($this->text($link->text), $link->target),
            Text\LinkKind::PhoneNumber => new W\RichTextPhoneNumber($this->text($link->text), $link->target),
            Text\LinkKind::BankCardNumber => new W\RichTextBankCardNumber($this->text($link->text), $link->target),
            Text\LinkKind::TonAddress => new W\RichTextTonAddress($this->text($link->text), $link->target),
            Text\LinkKind::Mention => new W\RichTextMention($this->text($link->text), $link->target),
            Text\LinkKind::Hashtag => new W\RichTextHashtag($this->text($link->text), $link->target),
            Text\LinkKind::Cashtag => new W\RichTextCashtag($this->text($link->text), $link->target),
            Text\LinkKind::BotCommand => new W\RichTextBotCommand($this->text($link->text), $link->target),
        };

        return match (true) {
            $text instanceof Text\PlainText => $text->value,
            $text instanceof Text\Fragments => $this->fragments($text),
            $text instanceof Text\Styled => new (self::STYLES[$text->style->value])($this->text($text->text)),
            $text instanceof Text\Linked => $linked($text),
            $text instanceof Text\FormattedDate => new W\RichTextDateTime($this->text($text->text), $text->at->getTimestamp(), $text->format),
            $text instanceof Text\UserMention => new W\RichTextTextMention($this->text($text->text), $this->users->user($text->user)),
            $text instanceof Text\CustomEmojiText => new W\RichTextCustomEmoji($text->emoji->value, $text->alternative),
            $text instanceof Text\MathText => new W\RichTextMathematicalExpression($text->latex),
            $text instanceof Text\ButtonText => new W\RichTextButton($this->button($text->button)),
            $text instanceof Text\Anchor => new W\RichTextAnchor($text->name),
            $text instanceof Text\AnchorLink => new W\RichTextAnchorLink($this->text($text->text), $text->anchor),
            $text instanceof Text\Reference => new W\RichTextReference($this->text($text->text), $text->name),
            $text instanceof Text\ReferenceLink => new W\RichTextReferenceLink($this->text($text->text), $text->reference),
            $text instanceof Text\UnsupportedRichText => throw new InvalidArgumentException(sprintf('Rich text of unknown type "%s" cannot be sent.', $text->type)),
            default => throw new InvalidArgumentException(sprintf('Unsupported rich text %s.', $text::class)),
        };
    }

    public function button(RichButton $button): W\RichMessageButton
    {
        $action = $button->action;
        $text = $this->text($button->text);
        $style = $button->style?->value;

        if ($action === null) {
            return new W\RichMessageButton($text, $style, disabled: new W\DisabledButton());
        }

        if ($action->icon !== null || $action->style !== null || $action->disabled) {
            throw new InvalidArgumentException('A rich message button takes its look from RichButton: the action must have no icon, style or disabled flag.');
        }

        return match (true) {
            $action instanceof Inline\UrlButton => new W\RichMessageButton($text, $style, url: $action->url->value),
            $action instanceof Inline\CallbackButton => new W\RichMessageButton($text, $style, callbackData: $action->data->value),
            $action instanceof Inline\WebAppButton => new W\RichMessageButton($text, $style, webApp: new W\WebAppInfo($action->url->value)),
            $action instanceof Inline\LoginButton => new W\RichMessageButton($text, $style, loginUrl: new W\LoginUrl(
                $action->loginUrl->url->value,
                $action->loginUrl->forwardText,
                $action->loginUrl->botUsername === null ? null : throw new InvalidArgumentException('A rich message login button cannot name another bot.'),
                Flag::orNull($action->loginUrl->requestWriteAccess),
            )),
            $action instanceof Inline\SwitchInlineQueryButton => $action->currentChat
                ? new W\RichMessageButton($text, $style, switchInlineQueryCurrentChat: $action->query)
                : new W\RichMessageButton($text, $style, switchInlineQuery: $action->query),
            $action instanceof Inline\ChosenChatInlineQueryButton => new W\RichMessageButton($text, $style, switchInlineQueryChosenChat: new W\SwitchInlineQueryChosenChat(
                $action->query === '' ? null : $action->query,
                Flag::orNull($action->allowUsers),
                Flag::orNull($action->allowBots),
                Flag::orNull($action->allowGroups),
                Flag::orNull($action->allowChannels),
            )),
            $action instanceof Inline\CopyTextButton => new W\RichMessageButton($text, $style, copyText: new W\CopyTextButton($action->textToCopy)),
            default => throw new InvalidArgumentException(sprintf('%s cannot be used in a rich message.', (new ReflectionClass($action))->getShortName())),
        };
    }

    /**
     * @return list<W\RichText|string>
     */
    private function fragments(Text\Fragments $fragments): array
    {
        $parts = [];

        foreach ($fragments->parts as $part) {
            $mapped = $this->text($part);
            array_push($parts, ...(is_array($mapped) ? $mapped : [$mapped]));
        }

        return $parts;
    }

    private function block(Block\RichBlock $block, bool $draft): W\InputRichBlock
    {
        return match (true) {
            $block instanceof Block\Paragraph => new W\InputRichBlockParagraph($this->text($block->text)),
            $block instanceof Block\Heading => new W\InputRichBlockSectionHeading($this->text($block->text), $block->level),
            $block instanceof Block\Preformatted => new W\InputRichBlockPreformatted($this->text($block->text), $block->language),
            $block instanceof Block\Footer => new W\InputRichBlockFooter($this->text($block->text)),
            $block instanceof Block\Divider => new W\InputRichBlockDivider(),
            $block instanceof Block\MathBlock => new W\InputRichBlockMathematicalExpression($block->latex),
            $block instanceof Block\AnchorBlock => new W\InputRichBlockAnchor($block->name),
            $block instanceof Block\ListBlock => new W\InputRichBlockList(array_map(fn(Block\ListItem $item): W\InputRichBlockListItem => $this->listItem($item, $draft), $block->items)),
            $block instanceof Block\Quotation => $block->expandable
                ? new W\InputRichBlockExpandableBlockQuotation($this->blocks($block->blocks, $draft), $this->optional($block->credit))
                : new W\InputRichBlockBlockQuotation($this->blocks($block->blocks, $draft), $this->optional($block->credit)),
            $block instanceof Block\PullQuote => new W\InputRichBlockPullQuotation($this->text($block->text), $this->optional($block->credit)),
            $block instanceof Block\Gallery => match ($block->kind) {
                Block\GalleryKind::Collage => new W\InputRichBlockCollage($this->blocks($block->blocks, $draft), $this->caption($block->caption)),
                Block\GalleryKind::Slideshow => new W\InputRichBlockSlideshow($this->blocks($block->blocks, $draft), $this->caption($block->caption)),
            },
            $block instanceof Block\Table => new W\InputRichBlockTable(
                array_map(fn(array $row): array => array_map($this->cell(...), $row), $block->rows),
                Flag::orNull($block->bordered),
                Flag::orNull($block->striped),
                Flag::orNull($block->compact),
                $this->optional($block->caption),
            ),
            $block instanceof Block\Details => new W\InputRichBlockDetails($this->text($block->summary), $this->blocks($block->blocks, $draft), Flag::orNull($block->open)),
            $block instanceof Block\MapBlock => new W\InputRichBlockMap(
                new W\Location($block->center->latitude, $block->center->longitude),
                $block->zoom,
                $block->width,
                $block->height,
                $this->caption($block->caption),
            ),
            $block instanceof Block\ButtonRow => new W\InputRichBlockButtons(array_map($this->button(...), $block->buttons), $block->align?->value),
            $block instanceof Block\MediaEmbed => $this->mediaBlock(($this->media)($block->media), $this->caption($block->caption)),
            $block instanceof Block\MediaBlock => $this->mediaBlock($this->received($block), $this->caption($block->caption)),
            $block instanceof Block\Thinking => $draft
                ? new W\InputRichBlockThinking($this->text($block->text))
                : throw new InvalidArgumentException('The thinking placeholder can be used only in drafts.'),
            $block instanceof Block\UnsupportedBlock => throw new InvalidArgumentException(sprintf('A rich block of unknown type "%s" cannot be sent.', $block->type)),
            default => throw new InvalidArgumentException(sprintf('Unsupported rich block %s.', $block::class)),
        };
    }

    private function mediaBlock(
        W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaVoiceNote $media,
        ?W\RichBlockCaption $caption,
    ): W\InputRichBlock {
        return match (true) {
            $media instanceof W\InputMediaPhoto => new W\InputRichBlockPhoto($media, $caption),
            $media instanceof W\InputMediaVideo => new W\InputRichBlockVideo($media, $caption),
            $media instanceof W\InputMediaAnimation => new W\InputRichBlockAnimation($media, $caption),
            $media instanceof W\InputMediaAudio => new W\InputRichBlockAudio($media, $caption),
            $media instanceof W\InputMediaDocument => new W\InputRichBlockDocument($media, $caption),
            $media instanceof W\InputMediaVoiceNote => new W\InputRichBlockVoiceNote($media, $caption),
        };
    }

    /**
     * A received media block is sent again by the file ids it already has.
     */
    private function received(Block\MediaBlock $block): W\InputMediaPhoto|W\InputMediaVideo|W\InputMediaAnimation|W\InputMediaAudio|W\InputMediaDocument|W\InputMediaVoiceNote
    {
        $file = $block->file;
        $spoiler = Flag::orNull($block->hasSpoiler);

        return match (true) {
            $file instanceof PhotoSizes => new W\InputMediaPhoto($file->largest()->file->id->value, hasSpoiler: $spoiler),
            $file instanceof VideoFile => new W\InputMediaVideo($file->file->file->id->value, hasSpoiler: $spoiler),
            $file instanceof AnimationFile => new W\InputMediaAnimation($file->file->file->id->value, hasSpoiler: $spoiler),
            $file instanceof AudioFile => new W\InputMediaAudio($file->file->file->id->value),
            $file instanceof DocumentFile => new W\InputMediaDocument($file->file->file->id->value),
            $file instanceof VoiceFile => new W\InputMediaVoiceNote($file->file->id->value),
        };
    }

    private function listItem(Block\ListItem $item, bool $draft): W\InputRichBlockListItem
    {
        if ($item->label !== null) {
            throw new InvalidArgumentException('A list item label is chosen by Telegram: set labelType and value instead.');
        }

        return new W\InputRichBlockListItem(
            $this->blocks($item->blocks, $draft),
            $item->checked === null ? null : true,
            $item->checked === true ? true : null,
            $item->value,
            $item->labelType?->value,
        );
    }

    private function cell(Block\TableCell $cell): W\RichBlockTableCell
    {
        return new W\RichBlockTableCell(
            $cell->align->value,
            $cell->valign->value,
            $this->optional($cell->text),
            Flag::orNull($cell->header),
            $cell->colspan === 1 ? null : $cell->colspan,
            $cell->rowspan === 1 ? null : $cell->rowspan,
        );
    }

    private function caption(?Block\Caption $caption): ?W\RichBlockCaption
    {
        return $caption === null ? null : new W\RichBlockCaption($this->text($caption->text), $this->optional($caption->credit));
    }

    /**
     * @return W\RichText|string|list<W\RichText|string>|null
     */
    private function optional(?Text\RichText $text): W\RichText|string|array|null
    {
        return $text === null ? null : $this->text($text);
    }
}
