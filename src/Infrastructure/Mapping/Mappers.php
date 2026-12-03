<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Infrastructure\Mapping;

use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Hydrator;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Normalizer;
use EugeneErg\TelegramBotApiClient\Infrastructure\Serialization\Schema;

/**
 * Builds the object graph of the anticorruption layer once, in one place.
 *
 * @internal
 */
final class Mappers
{
    private ?Inbound\UserMapper $users = null;

    private ?Inbound\FileMapper $files = null;

    private ?Inbound\MediaMapper $media = null;

    private ?Inbound\TextMapper $texts = null;

    private ?Inbound\PollMapper $polls = null;

    private ?Inbound\PaymentMapper $payments = null;

    private ?Outbound\InvoiceMapper $invoices = null;

    private ?Inbound\ReactionMapper $reactions = null;

    private ?Outbound\ReactionMapper $outReactions = null;

    private ?Inbound\BusinessMapper $business = null;

    private ?Inbound\GiftMapper $gifts = null;

    private ?Inbound\StarMapper $stars = null;

    private ?Inbound\BoostMapper $boosts = null;

    private ?Outbound\StoryMapper $outStories = null;

    private ?Inbound\ChatMapper $chats = null;

    private ?Outbound\ChatMapper $outChats = null;

    private ?Inbound\InlineMapper $inline = null;

    private ?Outbound\InlineMapper $outInline = null;

    private ?Inbound\MessageMapper $messages = null;

    private ?Inbound\UpdateMapper $updates = null;

    private ?Outbound\UserMapper $outUsers = null;

    private ?Outbound\TextMapper $outTexts = null;

    private ?Outbound\FileMapper $outFiles = null;

    private ?Outbound\KeyboardMapper $outKeyboards = null;

    private ?Outbound\SendMethodFactory $sendMethods = null;

    private readonly Normalizer $normalizer;

    public function __construct(private readonly Schema $schema)
    {
        $this->normalizer = new Normalizer($schema);
    }

    public function users(): Inbound\UserMapper
    {
        return $this->users ??= new Inbound\UserMapper();
    }

    public function files(): Inbound\FileMapper
    {
        return $this->files ??= new Inbound\FileMapper();
    }

    public function media(): Inbound\MediaMapper
    {
        return $this->media ??= new Inbound\MediaMapper($this->files(), $this->normalizer);
    }

    public function texts(): Inbound\TextMapper
    {
        return $this->texts ??= new Inbound\TextMapper($this->users(), $this->normalizer);
    }

    public function polls(): Inbound\PollMapper
    {
        return $this->polls ??= new Inbound\PollMapper($this->users(), $this->texts(), $this->media());
    }

    public function payments(): Inbound\PaymentMapper
    {
        return $this->payments ??= new Inbound\PaymentMapper($this->users());
    }

    public function invoices(): Outbound\InvoiceMapper
    {
        return $this->invoices ??= new Outbound\InvoiceMapper();
    }

    public function reactions(): Inbound\ReactionMapper
    {
        return $this->reactions ??= new Inbound\ReactionMapper($this->users());
    }

    public function outReactions(): Outbound\ReactionMapper
    {
        return $this->outReactions ??= new Outbound\ReactionMapper();
    }

    public function gifts(): Inbound\GiftMapper
    {
        return $this->gifts ??= new Inbound\GiftMapper($this->users(), $this->files(), $this->texts());
    }

    public function outStories(): Outbound\StoryMapper
    {
        return $this->outStories ??= new Outbound\StoryMapper($this->outFiles(), $this->outTexts(), $this->outReactions());
    }

    public function boosts(): Inbound\BoostMapper
    {
        return $this->boosts ??= new Inbound\BoostMapper($this->users());
    }

    public function stars(): Inbound\StarMapper
    {
        return $this->stars ??= new Inbound\StarMapper($this->users(), $this->gifts(), $this->media());
    }

    public function business(): Inbound\BusinessMapper
    {
        return $this->business ??= new Inbound\BusinessMapper($this->users());
    }

    public function chats(): Inbound\ChatMapper
    {
        return $this->chats ??= new Inbound\ChatMapper($this->users(), $this->messages(), $this->files(), $this->reactions(), $this->gifts());
    }

    public function outChats(): Outbound\ChatMapper
    {
        return $this->outChats ??= new Outbound\ChatMapper();
    }

    public function inline(): Inbound\InlineMapper
    {
        return $this->inline ??= new Inbound\InlineMapper($this->users());
    }

    public function outInline(): Outbound\InlineMapper
    {
        return $this->outInline ??= new Outbound\InlineMapper($this->sendMethods(), $this->outTexts(), $this->outKeyboards(), $this->invoices());
    }

    public function messages(): Inbound\MessageMapper
    {
        return $this->messages ??= new Inbound\MessageMapper(
            $this->users(),
            $this->texts(),
            $this->files(),
            new Inbound\KeyboardMapper($this->normalizer),
            $this->media(),
            $this->polls(),
            $this->payments(),
            $this->gifts(),
            $this->normalizer,
        );
    }

    public function updates(): Inbound\UpdateMapper
    {
        return $this->updates ??= new Inbound\UpdateMapper($this->users(), $this->messages(), $this->polls(), $this->payments(), $this->inline(), $this->chats(), $this->reactions(), $this->business(), $this->boosts(), $this->normalizer);
    }

    public function outUsers(): Outbound\UserMapper
    {
        return $this->outUsers ??= new Outbound\UserMapper();
    }

    public function outTexts(): Outbound\TextMapper
    {
        return $this->outTexts ??= new Outbound\TextMapper($this->outUsers());
    }

    public function outFiles(): Outbound\FileMapper
    {
        return $this->outFiles ??= new Outbound\FileMapper();
    }

    public function outKeyboards(): Outbound\KeyboardMapper
    {
        return $this->outKeyboards ??= new Outbound\KeyboardMapper(new Hydrator($this->schema), $this->outChats());
    }

    public function sendMethods(): Outbound\SendMethodFactory
    {
        return $this->sendMethods ??= new Outbound\SendMethodFactory($this->outUsers(), $this->outTexts(), $this->outFiles(), $this->outKeyboards(), $this->invoices());
    }
}
