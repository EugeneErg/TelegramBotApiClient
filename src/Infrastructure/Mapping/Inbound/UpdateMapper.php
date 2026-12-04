<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping\Inbound;

use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackData;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQuery;
use EugeneErg\TelegramBotApiClient\Domain\Callback\CallbackQueryId;
use EugeneErg\TelegramBotApiClient\Domain\Callback\GameRequest;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\DraftId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Draft\GenerationStop;
use EugeneErg\TelegramBotApiClient\Domain\Message\InlineMessageId;
use EugeneErg\TelegramBotApiClient\Domain\Message\MessageThreadId;
use EugeneErg\TelegramBotApiClient\Domain\Payment\InvoicePayload;
use EugeneErg\TelegramBotApiClient\Domain\Payment\SubscriptionState;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Url;
use EugeneErg\TelegramBotApiClient\Domain\Update;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookStatus;
use EugeneErg\TelegramBotApiClient\Infrastructure\Exception\MappingException;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\UnknownFields;
use InvalidArgumentException;

/**
 * @internal
 */
final readonly class UpdateMapper
{
    private WidgetMapper $widgets;

    public function __construct(
        private UserMapper $users,
        private MessageMapper $messages,
        private PollMapper $polls,
        private PaymentMapper $payments,
        private InlineMapper $inline,
        private ChatMapper $chats,
        private ReactionMapper $reactions,
        private BusinessMapper $business,
        private BoostMapper $boosts,
        private Normalizer $normalizer,
    ) {
        $this->widgets = new WidgetMapper($users, $normalizer);
    }

    public function update(W\Update $update): Update\Update
    {
        $id = new Update\UpdateId($update->updateId);

        try {
            return new Update\Update($id, $this->event($update));
        } catch (MappingException|InvalidArgumentException $exception) {
            return new Update\Update($id, $this->unsupported($update, $exception->getMessage()));
        }
    }

    public function callbackQuery(W\CallbackQuery $query): CallbackQuery
    {
        $origin = match (true) {
            $query->message !== null => $this->messages->maybeInaccessible($query->message),
            $query->inlineMessageId !== null => new InlineMessageId($query->inlineMessageId),
            default => throw MappingException::because('Callback query has neither a message nor an inline message id.'),
        };

        try {
            $payload = match (true) {
                $query->data !== null && $query->data !== '' => new CallbackData($query->data),
                $query->gameShortName !== null => new GameRequest($query->gameShortName),
                default => null,
            };
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid callback data.', $exception);
        }

        return new CallbackQuery(
            new CallbackQueryId($query->id),
            $this->users->user($query->from),
            $origin,
            $query->chatInstance,
            $payload,
        );
    }

    public function webhookStatus(W\WebhookInfo $info): WebhookStatus
    {
        return new WebhookStatus(
            $info->url === '' ? null : new Url($info->url),
            $info->hasCustomCertificate,
            $info->pendingUpdateCount,
            $info->ipAddress,
            $info->lastErrorDate === null ? null : UserMapper::date($info->lastErrorDate),
            $info->lastErrorMessage,
            $info->lastSynchronizationErrorDate === null ? null : UserMapper::date($info->lastSynchronizationErrorDate),
            $info->maxConnections,
            array_values(array_filter(array_map(Update\UpdateType::tryFrom(...), $info->allowedUpdates ?? []))),
        );
    }

    private function event(W\Update $update): Update\UpdateEvent
    {
        return match (true) {
            $update->message !== null => new Update\MessageReceived($this->messages->message($update->message)),
            $update->editedMessage !== null => new Update\MessageEdited($this->messages->message($update->editedMessage)),
            $update->channelPost !== null => new Update\ChannelPostPublished($this->messages->message($update->channelPost)),
            $update->editedChannelPost !== null => new Update\ChannelPostEdited($this->messages->message($update->editedChannelPost)),
            $update->callbackQuery !== null => new Update\CallbackQueryReceived($this->callbackQuery($update->callbackQuery)),
            $update->poll !== null => new Update\PollUpdated($this->polls->poll($update->poll)),
            $update->pollAnswer !== null => new Update\PollAnswered($this->polls->answer($update->pollAnswer)),
            $update->shippingQuery !== null => new Update\ShippingQueryReceived($this->payments->shippingQuery($update->shippingQuery)),
            $update->preCheckoutQuery !== null => new Update\PreCheckoutQueryReceived($this->payments->preCheckoutQuery($update->preCheckoutQuery)),
            $update->inlineQuery !== null => new Update\InlineQueryReceived($this->inline->query($update->inlineQuery)),
            $update->chosenInlineResult !== null => new Update\InlineResultChosen($this->inline->chosenResult($update->chosenInlineResult)),
            $update->myChatMember !== null => new Update\BotMembershipChanged($this->chats->membershipChange($update->myChatMember)),
            $update->chatMember !== null => new Update\MembershipChanged($this->chats->membershipChange($update->chatMember)),
            $update->chatJoinRequest !== null => new Update\JoinRequestReceived($this->chats->joinRequest($update->chatJoinRequest)),
            $update->messageReaction !== null => new Update\ReactionChanged($this->reactions->change($update->messageReaction)),
            $update->messageReactionCount !== null => new Update\ReactionCountsChanged($this->reactions->counts($update->messageReactionCount)),
            $update->businessConnection !== null => new Update\BusinessConnectionChanged($this->business->connection($update->businessConnection)),
            $update->businessMessage !== null => new Update\BusinessMessageReceived($this->messages->message($update->businessMessage)),
            $update->editedBusinessMessage !== null => new Update\BusinessMessageEdited($this->messages->message($update->editedBusinessMessage)),
            $update->deletedBusinessMessages !== null => new Update\BusinessMessagesDeleted($this->business->deleted($update->deletedBusinessMessages)),
            $update->chatBoost !== null => new Update\ChatBoosted($this->users->chat($update->chatBoost->chat), $this->boosts->boost($update->chatBoost->boost)),
            $update->removedChatBoost !== null => new Update\ChatBoostRemoved($this->boosts->removal($update->removedChatBoost)),
            $update->purchasedPaidMedia !== null => new Update\PaidMediaPurchased($this->users->user($update->purchasedPaidMedia->from), $update->purchasedPaidMedia->paidMediaPayload),
            $update->stoppedMessageGeneration !== null => new Update\MessageGenerationStopped($this->generationStop($update->stoppedMessageGeneration)),
            $update->widgetQuery !== null => new Update\WidgetQueryReceived($this->widgets->query($update->widgetQuery)),
            $update->sharedWidgetQuery !== null => new Update\SharedWidgetQueryReceived($this->widgets->sharedQuery($update->sharedWidgetQuery)),
            $update->managedBot !== null => new Update\ManagedBotChanged($this->users->user($update->managedBot->user), $this->users->user($update->managedBot->bot)),
            $update->guestMessage !== null => new Update\GuestMessageReceived($this->messages->message($update->guestMessage)),
            $update->subscription !== null => $this->subscription($update->subscription),
            default => $this->unsupported($update),
        };
    }

    private function generationStop(W\MessageGenerationStopped $stop): GenerationStop
    {
        try {
            $draftId = new DraftId($stop->draftId);
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid draft identifier.', $exception);
        }

        return new GenerationStop(
            $this->users->chat($stop->chat),
            $draftId,
            $stop->messageThreadId === null ? null : new MessageThreadId($stop->messageThreadId),
        );
    }

    private function subscription(W\BotSubscriptionUpdated $subscription): Update\SubscriptionChanged
    {
        try {
            $payload = new InvoicePayload($subscription->invoicePayload);
        } catch (InvalidArgumentException $exception) {
            throw MappingException::because('Invalid subscription invoice payload.', $exception);
        }

        return new Update\SubscriptionChanged($this->users->user($subscription->user), $payload, SubscriptionState::tryFrom($subscription->state));
    }

    private function unsupported(W\Update $update, ?string $reason = null): Update\UnsupportedUpdate
    {
        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($update, null);
        $data += UnknownFields::of($update);
        $type = 'unknown';

        foreach (array_keys($data) as $field) {
            if ($field !== 'update_id') {
                $type = $field;

                break;
            }
        }

        return new Update\UnsupportedUpdate($type, $data, $reason);
    }

}
