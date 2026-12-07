<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

use EugeneErg\TelegramBotApiClient\Domain\Gift\Gift;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\PaidMediaItem;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Elements;
use EugeneErg\TelegramBotApiClient\Domain\User\User;

/**
 * A user paid the bot or received something from it.
 */
final readonly class UserPartner implements TransactionPartner
{
    /**
     * @param ?UserTransactionKind $kind null for a kind unknown to the library
     * @param ?InvoicePayload $payload of the paid invoice
     * @param ?Duration $subscriptionPeriod of a paid subscription
     * @param ?string $paidMediaPayload of bought paid media
     * @param ?Gift $gift sent by the bot
     * @param ?int $premiumMonths of a Telegram Premium subscription gifted by the bot
     * @param list<PaidMediaItem> $paidMedia bought by the user
     */
    public function __construct(
        public User $user,
        public ?UserTransactionKind $kind,
        public ?InvoicePayload $payload = null,
        public ?Duration $subscriptionPeriod = null,
        public ?string $paidMediaPayload = null,
        public ?Gift $gift = null,
        public ?int $premiumMonths = null,
        public array $paidMedia = [],
        public ?Affiliate $affiliate = null,
    ) {
        Elements::check($paidMedia, 'User partner paid media', PaidMediaItem::class);
    }
}
