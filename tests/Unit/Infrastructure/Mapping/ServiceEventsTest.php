<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Background\FreeformGradientFill;
use EugeneErg\TelegramBotApiClient\Domain\Chat\Background\PatternBackground;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\MessageContent;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\UnsupportedContent;
use EugeneErg\TelegramBotApiClient\Domain\Passport\PassportElementType;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Stars;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Ton;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use PHPUnit\Framework\TestCase;

final class ServiceEventsTest extends TestCase
{
    public function testChatBackground(): void
    {
        $event = $this->content(['chat_background_set' => ['type' => [
            'type' => 'pattern',
            'document' => ['file_id' => 'd', 'file_unique_id' => 'ud'],
            'fill' => ['type' => 'freeform_gradient', 'colors' => [1, 2, 3]],
            'intensity' => 40,
            'is_moving' => true,
        ]]]);

        self::assertInstanceOf(Service\ChatBackgroundSet::class, $event);
        self::assertInstanceOf(PatternBackground::class, $event->background);
        self::assertSame(40, $event->background->intensity);
        self::assertTrue($event->background->moving);
        self::assertInstanceOf(FreeformGradientFill::class, $event->background->fill);
        self::assertSame([1, 2, 3], $event->background->fill->colors);
    }

    public function testCommunityEvents(): void
    {
        $added = $this->content(['community_chat_added' => ['community' => ['id' => 4, 'name' => 'Club']]]);
        self::assertInstanceOf(Service\CommunityChatAdded::class, $added);
        self::assertSame('Club', $added->community->name);
        self::assertInstanceOf(Service\CommunityChatJoined::class, $this->content(['community_chat_joined' => ['community' => ['id' => 4, 'name' => 'Club']]]));
        self::assertInstanceOf(Service\CommunityChatRemoved::class, $this->content(['community_chat_removed' => []]));
    }

    public function testPrices(): void
    {
        $direct = $this->content(['direct_message_price_changed' => ['are_direct_messages_enabled' => true, 'direct_message_star_count' => 10]]);
        self::assertInstanceOf(Service\DirectMessagePriceChanged::class, $direct);
        self::assertTrue($direct->enabled);
        self::assertTrue(Stars::amount(10)->equals($direct->price ?? Stars::amount(0)));

        $paid = $this->content(['paid_message_price_changed' => ['paid_message_star_count' => 3]]);
        self::assertInstanceOf(Service\PaidMessagePriceChanged::class, $paid);
        self::assertSame('3', $paid->price->getAmount());

        self::assertInstanceOf(Service\PaidMessagesWaived::class, $this->content(['paid_messages_waived' => []]));
    }

    public function testTonTransfer(): void
    {
        $transfer = $this->content(['ton_wallet_transfer' => ['transaction_id' => '', 'peer_address' => 'EQ1', 'amount' => '-1500000000', 'comment' => 'rent']]);
        self::assertInstanceOf(Service\TonWalletTransferred::class, $transfer);
        self::assertNull($transfer->transactionId);
        self::assertTrue(Ton::nanotons(-1_500_000_000)->equals($transfer->amount));

        self::assertInstanceOf(UnsupportedContent::class, $this->content(['ton_wallet_transfer' => ['transaction_id' => 't', 'peer_address' => 'EQ1', 'amount' => '1.5']]));
    }

    public function testWebsiteAndPassport(): void
    {
        $website = $this->content(['connected_website' => 'example.com']);
        self::assertInstanceOf(Service\WebsiteConnected::class, $website);
        self::assertSame('example.com', $website->domain);

        $file = ['file_id' => 'f', 'file_unique_id' => 'uf', 'file_size' => 100, 'file_date' => 1_700_000_000];
        $passport = $this->content(['passport_data' => [
            'data' => [
                ['type' => 'passport', 'hash' => 'h1', 'data' => 'enc', 'front_side' => $file, 'translation' => [$file]],
                ['type' => 'email', 'hash' => 'h2', 'email' => 'a@b.c'],
            ],
            'credentials' => ['data' => 'd', 'hash' => 'h', 'secret' => 's'],
        ]]);

        self::assertInstanceOf(Service\PassportDataReceived::class, $passport);
        self::assertSame(PassportElementType::Passport, $passport->elements[0]->type);
        self::assertSame(1_700_000_000, $passport->elements[0]->frontSide?->uploadedAt->getTimestamp());
        self::assertCount(1, $passport->elements[0]->translation);
        self::assertSame('a@b.c', $passport->elements[1]->email);
        self::assertSame('s', $passport->credentials->secret);
    }

    public function testPaidPost(): void
    {
        $message = Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, ['text' => 'Ad', 'is_paid_post' => true, 'paid_star_count' => 7]), W\Message::class));
        self::assertTrue($message->paidPost);
        self::assertSame('7', $message->paidPrice?->getAmount());
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function content(array $fields): MessageContent
    {
        return Mappers::messages()->message(Wire::hydrate(Fixtures::message(1, $fields), W\Message::class))->content;
    }
}
