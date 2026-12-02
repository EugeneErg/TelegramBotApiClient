<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service;

/**
 * The supergroup has been created. Bots never receive it: a new supergroup has no members yet; it may appear in reply_to_message.
 */
final readonly class SupergroupCreated implements ServiceEvent {}
