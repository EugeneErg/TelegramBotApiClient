<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Payment\Transaction;

enum UserTransactionKind: string
{
    case InvoicePayment = 'invoice_payment';
    case PaidMediaPayment = 'paid_media_payment';
    case GiftPurchase = 'gift_purchase';
    case PremiumPurchase = 'premium_purchase';
    case BusinessAccountTransfer = 'business_account_transfer';
}
