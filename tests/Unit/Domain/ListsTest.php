<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Domain;

use Closure;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessRight;
use EugeneErg\TelegramBotApiClient\Domain\Business\BusinessRights;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\StickerFormat;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\CallbackButton;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Inline\InlineKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\ReplyKeyboard;
use EugeneErg\TelegramBotApiClient\Domain\Keyboard\Reply\TextButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Place;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PlaceProvider;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\MembersJoined;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidMediaMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PaidPhoto;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\VenueMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ButtonRow;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListBlock;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\ListItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Paragraph;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Quotation;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\Table;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Block\TableCell;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichButton;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\Fragments;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text\PlainText;
use EugeneErg\TelegramBotApiClient\Domain\Passport\FilesError;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementType;
use EugeneErg\TelegramBotApiClient\Domain\Passport\TranslationFilesError;
use EugeneErg\TelegramBotApiClient\Domain\Payment\LabeledPrice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Money;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ProviderInvoice;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Poll\Poll;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOption;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollOptionId;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Text\FormattedText;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSettings;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Domain\User\UserId;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Collections given with keys (an associative array, or a spread with string keys) are kept as lists:
 * Telegram expects JSON arrays, and a PHP array with keys would be sent as a JSON object.
 */
final class ListsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): array<mixed>}>
     */
    public static function collections(): iterable
    {
        $text = new PlainText('x');
        $paragraph = new Paragraph($text);
        $price = new LabeledPrice('a', Money::of(1, 'EUR'));
        $ann = new User(new UserId(1), 'Ann');
        $named = static fn(mixed $value): array => ['first' => $value, 'second' => $value];

        yield 'business rights' => [static fn(): array => (new BusinessRights(...['a' => BusinessRight::ManageStories]))->granted];
        yield 'inline keyboard row' => [static fn(): array => (new InlineKeyboard($named(new CallbackButton('a', 'a'))))->rows[0]]; // @phpstan-ignore argument.type (keys are dropped at runtime)
        yield 'inline keyboard rows' => [static fn(): array => (new InlineKeyboard(...['top' => [new CallbackButton('a', 'a')]]))->rows];
        yield 'reply keyboard row' => [static fn(): array => (new ReplyKeyboard([$named(new TextButton('a'))]))->rows[0]]; // @phpstan-ignore argument.type (keys are dropped at runtime)
        yield 'members joined' => [static fn(): array => (new MembersJoined(...['a' => $ann, 'b' => $ann]))->members];
        yield 'checklist' => [static fn(): array => (new ChecklistMessage('T', ['a' => new ChecklistItem(1, 'x'), 'b' => new ChecklistItem(2, 'y')]))->tasks]; // @phpstan-ignore argument.type (keys are dropped at runtime)
        yield 'paid media' => [static fn(): array => (new PaidMediaMessage(1, $named(new PaidPhoto(new FileId('p')))))->items]; // @phpstan-ignore argument.type (keys are dropped at runtime)
        yield 'quiz answers' => [static fn(): array => PollMessage::quiz('Q', ['a', 'b', 'c'], ...['x' => 0, 'y' => 2])->correctOptions];
        yield 'poll choices' => [static fn(): array => PollMessage::regular('Q', 'a', ...['x' => 'b'])->options];
        yield 'poll countries' => [static fn(): array => PollMessage::regular('Q', 'a', 'b')->onlyFromCountries('DE', ...['x' => 'FR'])->countryCodes];
        yield 'venue places' => [static fn(): array => (new VenueMessage(new GeoPoint(1, 2), 'T', 'A', ...['x' => new Place(PlaceProvider::Foursquare, 'f')]))->places];
        yield 'button row' => [static fn(): array => (new ButtonRow($named(new RichButton($text, new CallbackButton('a', 'a')))))->buttons];
        yield 'list block' => [static fn(): array => (new ListBlock(['a' => new ListItem([$paragraph])]))->items];
        yield 'table row' => [static fn(): array => (new Table([$named(new TableCell($text))]))->rows[0]];
        yield 'fragments' => [static fn(): array => (new Fragments(...['a' => $text, 'b' => $text]))->parts];
        yield 'passport files' => [static fn(): array => (new FilesError(PassportElementType::UtilityBill, $named('hash'), 'bad'))->fileHashes];
        yield 'invoice prices' => [static fn(): array => ProviderInvoice::create('1:t', 'T', 'D', 'p', $price, ...['x' => $price])->prices()];
        yield 'invoice tips' => [static fn(): array => ProviderInvoice::create('1:t', 'T', 'D', 'p', $price)->withTips(Money::of(10, 'EUR'), ...['x' => Money::of(5, 'EUR')])->suggestedTips];
        yield 'shipping prices' => [static fn(): array => (new ShippingOption('s', 'S', $price, ...['x' => $price]))->prices];
        yield 'sticker emoji' => [static fn(): array => (new NewSticker(new FileId('s'), StickerFormat::Static, $named('😀')))->emoji]; // @phpstan-ignore argument.type (keys are dropped at runtime)
        yield 'sticker keywords' => [static fn(): array => (new NewSticker(new FileId('s'), StickerFormat::Static, ['😀'], $named('cat')))->keywords]; // @phpstan-ignore argument.type (keys are dropped at runtime)
        yield 'correct answers' => [static fn(): array => (new DomainBuilder())->build(Poll::class, [
            'options' => [new PollOption(new PollOptionId('a'), new FormattedText('a'), 0), new PollOption(new PollOptionId('b'), new FormattedText('b'), 0)],
            'correctOptions' => [5, 1],
        ])->correctAnswers()];
        yield 'correct answers without gaps' => [static function (): array {
            $answers = (new DomainBuilder())->build(Poll::class, [
                'options' => [new PollOption(new PollOptionId('a'), new FormattedText('a'), 0)],
                'correctOptions' => [5, 0],
            ])->correctAnswers();
            self::assertCount(1, $answers);

            return $answers;
        }];
        yield 'quotation blocks' => [static fn(): array => (new Quotation(['a' => $paragraph]))->blocks];
        yield 'translation files' => [static fn(): array => (new TranslationFilesError(PassportElementType::Passport, $named('hash'), 'bad'))->fileHashes];
        yield 'poll options' => [static fn(): array => (new DomainBuilder())->build(Poll::class, ['options' => ['a' => new PollOption(new PollOptionId('a'), new FormattedText('a'), 0)]])->options];
        yield 'webhook updates' => [static fn(): array => (new WebhookSettings('https://example.com/hook', allowedUpdates: $named(UpdateType::Message)))->allowedUpdates]; // @phpstan-ignore argument.type (keys are dropped at runtime)
    }

    /**
     * @param Closure(): array<mixed> $collection
     */
    #[DataProvider('collections')]
    public function testKeysAreDropped(Closure $collection): void
    {
        $list = $collection();

        self::assertNotEmpty($list);
        self::assertTrue(array_is_list($list), implode(', ', array_map(strval(...), array_keys($list))));
    }
}
