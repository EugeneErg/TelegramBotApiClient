<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Gateway;

use EugeneErg\TelegramBotApiClient\Application\Port\BotGateway;
use EugeneErg\TelegramBotApiClient\Domain\User\BotProfile;
use EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound\UserMapper;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\Close;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\GetMe;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method\LogOut;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\RawClientInterface;

final readonly class BotAdapter implements BotGateway
{
    public function __construct(
        private RawClientInterface $client,
        private UserMapper $users,
    ) {}

    public function me(): BotProfile
    {
        return $this->users->botProfile($this->client->call(new GetMe()));
    }

    public function logOut(): void
    {
        $this->client->call(new LogOut());
    }

    public function close(): void
    {
        $this->client->call(new Close());
    }
}
