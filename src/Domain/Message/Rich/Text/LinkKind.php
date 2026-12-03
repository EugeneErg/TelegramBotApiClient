<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Rich\Text;

/**
 * What the target of a linked fragment is.
 */
enum LinkKind: string
{
    case Url = 'url';
    case EmailAddress = 'email_address';
    case PhoneNumber = 'phone_number';
    case BankCardNumber = 'bank_card_number';
    case TonAddress = 'ton_address';
    case Mention = 'mention';
    case Hashtag = 'hashtag';
    case Cashtag = 'cashtag';
    case BotCommand = 'bot_command';
}
