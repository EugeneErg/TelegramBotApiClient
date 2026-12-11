<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Chat\Boost;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageId;
use EugeneErg\TelegramBotApiClient\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;

/**
 * @internal
 */
final readonly class BoostMapper
{
    public function __construct(private UserMapper $users) {}

    public function boost(W\ChatBoost $boost): Boost\ChatBoost
    {
        return new Boost\ChatBoost(
            new Boost\BoostId($boost->boostId),
            UserMapper::date($boost->addDate),
            UserMapper::date($boost->expirationDate),
            $this->source($boost->source),
        );
    }

    public function removal(W\ChatBoostRemoved $removed): Boost\BoostRemoval
    {
        return new Boost\BoostRemoval(
            $this->users->chat($removed->chat),
            new Boost\BoostId($removed->boostId),
            UserMapper::date($removed->removeDate),
            $this->source($removed->source),
        );
    }

    private function source(W\ChatBoostSource $source): Boost\BoostSource
    {
        return match (true) {
            $source instanceof W\ChatBoostSourcePremium => new Boost\PremiumBoost($this->users->user($source->user)),
            $source instanceof W\ChatBoostSourceGiftCode => new Boost\GiftCodeBoost($this->users->user($source->user)),
            $source instanceof W\ChatBoostSourceGiveaway => new Boost\GiveawayBoost(
                new MessageId($source->giveawayMessageId),
                $source->user === null ? null : $this->users->user($source->user),
                $source->prizeStarCount,
                $source->isUnclaimed ?? false,
            ),
            $source instanceof W\UnknownChatBoostSource => throw MappingException::unknown('boost source', $source->getDiscriminator()),
        };
    }
}
