<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use DateTimeImmutable;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Chat;
use EugeneErg\TelegramBotApiClient\Domain\Chat\ChatId;
use EugeneErg\TelegramBotApiClient\Domain\File\FileId;
use EugeneErg\TelegramBotApiClient\Domain\File\LocalFile;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LinkAttachment;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\LocationMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PhotoMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollChoice;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\PollMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\StickerMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Sender\UserSender;
use EugeneErg\TelegramBotApiClient\Domain\Poll\PollKind;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\GeoPoint;
use EugeneErg\TelegramBotApiClient\Domain\Text\MessageText;
use EugeneErg\TelegramBotApiClient\Domain\Update\PollAnswered;
use EugeneErg\TelegramBotApiClient\Domain\Update\PollUpdated;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\AttachmentCollector;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class PollMappingTest extends TestCase
{
    public function testQuizInMessage(): void
    {
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['poll' => self::quiz()]), W\Message::class));

        self::assertInstanceOf(Content\PollContent::class, $message->content);
        $poll = $message->content->poll;
        self::assertSame(PollKind::Quiz, $poll->kind);
        self::assertSame('2 + 2 = ?', $poll->question->value);
        self::assertSame([1], $poll->correctOptions);
        self::assertSame('4', $poll->correctAnswers()[0]->text->value);
        self::assertSame('Arithmetic', $poll->explanation?->value);
        self::assertInstanceOf(Content\Photo::class, $poll->explanationMedia);
        self::assertSame(600, $poll->openPeriod?->seconds);
        self::assertInstanceOf(Content\Link::class, $poll->options[0]->media);
        self::assertSame('https://example.com', $poll->options[0]->media->url->value);
        self::assertInstanceOf(UserSender::class, $poll->options[2]->addedBy);
        self::assertSame(1_700_000_500, $poll->options[2]->addedAt?->getTimestamp());
        self::assertInstanceOf(Content\LivePhoto::class, $poll->media);
        self::assertSame(2, $poll->media->livePhoto->duration->seconds);

        $empty = Mappers::graph()->media()->pollMedia(new W\PollMedia());
        self::assertInstanceOf(Content\UnsupportedContent::class, $empty);
    }

    public function testPollUpdatesAndAnswers(): void
    {
        $updates = Mappers::updates();

        $updated = $updates->update(Wire::hydrate(['update_id' => 1, 'poll' => self::quiz()], W\Update::class));
        self::assertInstanceOf(PollUpdated::class, $updated->event);

        $vote = $updates->update(Wire::hydrate(['update_id' => 2, 'poll_answer' => [
            'poll_id' => 'p', 'user' => Fixtures::user(), 'option_ids' => [0, 2], 'option_persistent_ids' => ['a', 'c'],
        ]], W\Update::class));
        self::assertInstanceOf(PollAnswered::class, $vote->event);
        self::assertInstanceOf(User::class, $vote->event->answer->voter);
        self::assertSame([0, 2], $vote->event->answer->optionIndexes);
        self::assertSame('c', $vote->event->answer->optionIds[1]->value);
        self::assertFalse($vote->event->answer->isRetracted());

        $retracted = $updates->update(Wire::hydrate(['update_id' => 3, 'poll_answer' => [
            'poll_id' => 'p', 'voter_chat' => Fixtures::supergroup(), 'option_ids' => [], 'option_persistent_ids' => [],
        ]], W\Update::class));
        self::assertInstanceOf(PollAnswered::class, $retracted->event);
        self::assertInstanceOf(Chat::class, $retracted->event->answer->voter);
        self::assertTrue($retracted->event->answer->isRetracted());
    }

    public function testOptionServiceEvents(): void
    {
        $added = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['poll_option_added' => [
            'option_persistent_id' => 'x', 'option_text' => 'Tacos',
            'poll_message' => ['chat' => Fixtures::chat(), 'message_id' => 5, 'date' => 0],
        ]]), W\Message::class))->content;

        self::assertInstanceOf(Service\PollOptionAdded::class, $added);
        self::assertSame('Tacos', $added->optionText->value);
        self::assertSame(5, $added->pollMessage?->id()->value);

        $deleted = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['poll_option_deleted' => [
            'option_persistent_id' => 'x', 'option_text' => 'Tacos',
        ]]), W\Message::class))->content;
        self::assertInstanceOf(Service\PollOptionDeleted::class, $deleted);
        self::assertNull($deleted->pollMessage);
    }

    public function testRegularPollPayload(): void
    {
        $attachments = new AttachmentCollector();
        $poll = PollMessage::regular(
            'Lunch?',
            new PollChoice('Pizza', new PhotoMessage(LocalFile::fromContents('jpg', 'pizza.jpg'))),
            new PollChoice('Sushi', new LinkAttachment('https://example.com/sushi')),
            new PollChoice('Here', new LocationMessage(new GeoPoint(1, 2))),
            new PollChoice('Fun', new StickerMessage(new FileId('sticker'))),
        )->notAnonymous()->allowAddingOptions()->closeAfter(Duration::minutes(10))->withDescription(MessageText::html('<b>Vote</b>'));

        $payload = (new Normalizer(Wire::schema()))->normalizeMethod(Mappers::sendMethods()->send($poll, new ChatId(1), null, new SendOptions()), $attachments);

        self::assertSame([
            'chat_id' => 1,
            'question' => 'Lunch?',
            'options' => [
                ['text' => 'Pizza', 'media' => ['type' => 'photo', 'media' => 'attach://attached_file_0']],
                ['text' => 'Sushi', 'media' => ['type' => 'link', 'url' => 'https://example.com/sushi']],
                ['text' => 'Here', 'media' => ['type' => 'location', 'latitude' => 1.0, 'longitude' => 2.0]],
                ['text' => 'Fun', 'media' => ['type' => 'sticker', 'media' => 'sticker']],
            ],
            'is_anonymous' => false,
            'type' => 'regular',
            'allow_adding_options' => true,
            'open_period' => 600,
            'description' => '<b>Vote</b>',
            'description_parse_mode' => 'HTML',
        ], $payload);
        self::assertCount(1, $attachments->files());
    }

    public function testQuizPayload(): void
    {
        $quiz = PollMessage::quiz('2 + 2 = ?', ['3', '4'], 1)->withExplanation('Arithmetic')->closeAt(new DateTimeImmutable('@1700000000'));

        $payload = (new Normalizer(Wire::schema()))->normalizeMethod(Mappers::sendMethods()->send($quiz, new ChatId(1), null, new SendOptions()), null);

        self::assertSame('quiz', $payload['type']);
        self::assertSame([1], $payload['correct_option_ids']);
        self::assertFalse($payload['allows_revoting']);
        self::assertSame('Arithmetic', $payload['explanation']);
        self::assertSame(1_700_000_000, $payload['close_date']);
        self::assertArrayNotHasKey('is_anonymous', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    private static function quiz(): array
    {
        $option = static fn(string $id, string $text, array $extra = []): array => ['persistent_id' => $id, 'text' => $text, 'voter_count' => 1] + $extra;

        return [
            'id' => 'p',
            'question' => '2 + 2 = ?',
            'options' => [
                $option('a', '3', ['media' => ['link' => ['url' => 'https://example.com']]]),
                $option('b', '4'),
                $option('c', '5', ['added_by_user' => Fixtures::user(9), 'addition_date' => 1_700_000_500]),
            ],
            'total_voter_count' => 3,
            'is_closed' => true,
            'is_anonymous' => false,
            'type' => 'quiz',
            'allows_multiple_answers' => false,
            'allows_revoting' => false,
            'members_only' => false,
            'correct_option_ids' => [1],
            'explanation' => 'Arithmetic',
            'explanation_media' => ['photo' => [Fixtures::photoSize('e', 100)]],
            'open_period' => 600,
            'media' => ['live_photo' => ['file_id' => 'lp', 'file_unique_id' => 'ulp', 'width' => 1, 'height' => 1, 'duration' => 2]],
        ];
    }
}
