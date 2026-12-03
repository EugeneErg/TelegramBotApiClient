<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * The bot no longer has to pay for messages it sends to the user.
 */
final readonly class PaidMessagesWaived implements ServiceEvent {}
