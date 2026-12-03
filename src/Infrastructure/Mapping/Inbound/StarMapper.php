<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Payment\StarBalance;
use EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction as T;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class StarMapper
{
    public function __construct(
        private UserMapper $users,
        private GiftMapper $gifts,
        private MediaMapper $media,
    ) {}

    public function balance(W\StarAmount $amount): StarBalance
    {
        return new StarBalance($amount->amount, $amount->nanostarAmount ?? 0);
    }

    public function transaction(W\StarTransaction $transaction): T\StarTransaction
    {
        return new T\StarTransaction(
            $transaction->id,
            new StarBalance($transaction->amount, $transaction->nanostarAmount ?? 0),
            UserMapper::date($transaction->date),
            $transaction->source === null ? null : $this->partner($transaction->source),
            $transaction->receiver === null ? null : $this->partner($transaction->receiver),
        );
    }

    public function partner(W\TransactionPartner $partner): T\TransactionPartner
    {
        try {
            return match (true) {
                $partner instanceof W\TransactionPartnerUser => new T\UserPartner(
                    $this->users->user($partner->user),
                    T\UserTransactionKind::tryFrom($partner->transactionType),
                    $partner->invoicePayload === null || $partner->invoicePayload === '' ? null : new InvoicePayload($partner->invoicePayload),
                    $partner->subscriptionPeriod === null ? null : Duration::seconds($partner->subscriptionPeriod),
                    $partner->paidMediaPayload,
                    $partner->gift === null ? null : $this->gifts->gift($partner->gift),
                    $partner->premiumSubscriptionDuration,
                    array_values(array_filter(array_map($this->media->paidMediaItem(...), $partner->paidMedia ?? []))),
                    $partner->affiliate === null ? null : new T\Affiliate(
                        match (true) {
                            $partner->affiliate->affiliateUser !== null => $this->users->user($partner->affiliate->affiliateUser),
                            $partner->affiliate->affiliateChat !== null => $this->users->chat($partner->affiliate->affiliateChat),
                            default => null,
                        },
                        $partner->affiliate->commissionPerMille,
                        new StarBalance($partner->affiliate->amount, $partner->affiliate->nanostarAmount ?? 0),
                    ),
                ),
                $partner instanceof W\TransactionPartnerChat => new T\ChatPartner(
                    $this->users->chat($partner->chat),
                    $partner->gift === null ? null : $this->gifts->gift($partner->gift),
                ),
                $partner instanceof W\TransactionPartnerAffiliateProgram => new T\AffiliateProgramPartner(
                    $partner->commissionPerMille,
                    $partner->sponsorUser === null ? null : $this->users->user($partner->sponsorUser),
                ),
                $partner instanceof W\TransactionPartnerFragment => match (true) {
                    $partner->withdrawalState instanceof W\RevenueWithdrawalStateSucceeded => new T\FragmentPartner(
                        T\WithdrawalStatus::Succeeded,
                        UserMapper::date($partner->withdrawalState->date),
                        new Url($partner->withdrawalState->url),
                    ),
                    $partner->withdrawalState instanceof W\RevenueWithdrawalStatePending => new T\FragmentPartner(T\WithdrawalStatus::Pending),
                    $partner->withdrawalState instanceof W\RevenueWithdrawalStateFailed => new T\FragmentPartner(T\WithdrawalStatus::Failed),
                    default => new T\FragmentPartner(),
                },
                $partner instanceof W\TransactionPartnerTelegramAds => new T\TelegramAdsPartner(),
                $partner instanceof W\TransactionPartnerTelegramApi => new T\TelegramApiPartner($partner->requestCount),
                default => new T\OtherPartner(),
            };
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid transaction partner.', $exception);
        }
    }
}
