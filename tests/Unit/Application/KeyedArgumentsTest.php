<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use Closure;
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineAnswer;
use EugeneErg\TelegramBotApiClient\Domain\Inline\InlineQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Inline\Result\Article;
use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMedia;
use EugeneErg\TelegramBotApiClient\Domain\Message\Rich\RichMessage;
use EugeneErg\TelegramBotApiClient\Domain\Passport\DataFieldError;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingOption;
use EugeneErg\TelegramBotApiClient\Domain\Payment\ShippingQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Sticker\NewSticker;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\AreaPosition;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\LinkArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\Area\StoryArea;
use EugeneErg\TelegramBotApiClient\Domain\Story\NewStory;
use EugeneErg\TelegramBotApiClient\Domain\Story\StoryPhoto;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use EugeneErg\TelegramBotApiClient\Tests\Double\DomainBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Collections passed with keys (an associative array, or a spread with string keys) still go out as JSON arrays.
 */
final class KeyedArgumentsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(Bot): mixed, string, string}>
     */
    public static function calls(): iterable
    {
        $builder = new DomainBuilder();
        $option = $builder->build(ShippingOption::class);
        $sticker = $builder->build(NewSticker::class);
        $error = $builder->build(DataFieldError::class);
        $article = $builder->build(Article::class);
        $area = new StoryArea(new AreaPosition(1, 1, 1, 1), $builder->build(LinkArea::class));

        yield 'deleted messages' => [static fn(Bot $bot) => $bot->deleteMany(-100, 1, ...['next' => 2]), 'deleteMessages', 'message_ids'];
        yield 'copied messages' => [static fn(Bot $bot) => $bot->copyMany(-100, ['a' => 1, 'b' => 2], 42), 'copyMessages', 'message_ids']; // @phpstan-ignore argument.type (keys are dropped at run time)
        yield 'business messages' => [static fn(Bot $bot) => $bot->business(new BusinessConnectionId('bc'))->deleteMessages(['a' => 1]), 'deleteBusinessMessages', 'message_ids']; // @phpstan-ignore argument.type (keys are dropped at run time)
        yield 'shipping options' => [static fn(Bot $bot) => $bot->answerShippingQuery(new ShippingQueryId('q'), $option, ...['next' => $option]), 'answerShippingQuery', 'shipping_options'];
        yield 'users with access' => [static fn(Bot $bot) => $bot->managedBot(5)->restrictAccess(['a' => 7]), 'setManagedBotAccessSettings', 'added_user_ids'];
        yield 'new set stickers' => [static fn(Bot $bot) => $bot->stickers()->create(7, 'set_by_bot', 'Set', ['a' => $sticker]), 'createNewStickerSet', 'stickers']; // @phpstan-ignore argument.type (keys are dropped at run time)
        yield 'sticker emoji' => [static fn(Bot $bot) => $bot->stickers()->setEmoji(new FileId('s'), '🙂', ...['next' => '😀']), 'setStickerEmojiList', 'emoji_list'];
        yield 'sticker keywords' => [static fn(Bot $bot) => $bot->stickers()->setKeywords(new FileId('s'), ...['first' => 'cat']), 'setStickerKeywords', 'keywords'];
        yield 'passport errors' => [static fn(Bot $bot) => $bot->user(7)->setPassportErrors(['a' => $error]), 'setPassportDataErrors', 'errors'];
        yield 'inline results' => [static fn(Bot $bot) => $bot->answerInlineQuery(new InlineQueryId('q'), InlineAnswer::of(...['first' => $article])), 'answerInlineQuery', 'results'];
        yield 'rich media' => [static fn(Bot $bot) => $bot->send(RichMessage::html('<p>a</p>', ['a' => new RichMedia('m', new PhotoMessage(new FileId('p')))]), 42), 'sendRichMessage', 'rich_message.media']; // @phpstan-ignore argument.type (keys are dropped at run time)
        yield 'story areas' => [static fn(Bot $bot) => $bot->business(new BusinessConnectionId('bc'))->postStory(new NewStory(new StoryPhoto(LocalFile::fromContents('jpeg', 'a.jpg')), areas: ['a' => $area])), 'postStory', 'areas']; // @phpstan-ignore argument.type (keys are dropped at run time)
    }

    /**
     * @param Closure(Bot): mixed $call
     */
    #[DataProvider('calls')]
    public function testCollectionGoesOutAsAList(Closure $call, string $method, string $parameter): void
    {
        $fake = new FakeTelegram();
        $call($fake->telegram()->bot());
        $path = explode('.', $parameter);
        $value = $fake->lastCall($method)->parameter(array_shift($path));

        foreach ($path as $key) {
            $value = is_array($value) ? $value[$key] ?? null : null;
        }

        self::assertIsArray($value);
        self::assertNotEmpty($value);
        self::assertTrue(array_is_list($value), implode(', ', array_keys($value)));
    }
}
