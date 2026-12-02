<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Tests\Unit\Application;

use EugeneErg\TelegramBotApiClient\Domain\Message\BusinessConnectionId;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Checklist;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ChecklistTasksAdded;
use EugeneErg\TelegramBotApiClient\Domain\Message\Content\Service\ChecklistTasksDone;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistItem;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\ChecklistMessage;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\SendOptions;
use EugeneErg\TelegramBotApiClient\Domain\User\User;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Method as M;
use EugeneErg\TelegramBotApiClient\Infrastructure\Raw\Type as W;
use EugeneErg\TelegramBotApiClient\Tests\Double\FakeRawClient;
use EugeneErg\TelegramBotApiClient\Tests\Double\Fixtures;
use EugeneErg\TelegramBotApiClient\Tests\Double\Gateways;
use EugeneErg\TelegramBotApiClient\Tests\Double\Mappers;
use EugeneErg\TelegramBotApiClient\Tests\Double\Wire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ChecklistTest extends TestCase
{
    private const CHECKLIST = [
        'title' => 'Покупки',
        'tasks' => [
            ['id' => 1, 'text' => 'Хлеб', 'completed_by_user' => ['id' => 7, 'is_bot' => false, 'first_name' => 'Ann'], 'completion_date' => 1700000000],
            ['id' => 2, 'text' => 'Молоко'],
        ],
        'others_can_mark_tasks_as_done' => true,
    ];

    public function testSendsAndEditsChecklist(): void
    {
        $client = new FakeRawClient(static fn(): W\Message => Wire::hydrate(Fixtures::message(1, ['checklist' => self::CHECKLIST, 'business_connection_id' => 'bc']), W\Message::class));
        $bot = Gateways::bot($client);
        $checklist = new ChecklistMessage('Покупки', [new ChecklistItem(1, 'Хлеб'), new ChecklistItem(2, 'Молоко')], othersCanMarkTasksAsDone: true);

        $sent = $bot->send($checklist, 42, options: (new SendOptions())->forBusinessConnection(new BusinessConnectionId('bc')));
        $bot->editChecklist($sent, new ChecklistMessage('Покупки', [new ChecklistItem(1, 'Хлеб')]));

        self::assertInstanceOf(Checklist::class, $sent->content);
        self::assertTrue($sent->content->tasks[0]->isDone());
        self::assertInstanceOf(User::class, $sent->content->tasks[0]->completedBy);
        self::assertFalse($sent->content->tasks[1]->isDone());
        [$send, $edit] = $client->calls;
        self::assertInstanceOf(M\SendChecklist::class, $send);
        self::assertSame('bc', $send->businessConnectionId);
        self::assertEquals(new W\InputChecklist('Покупки', tasks: [new W\InputChecklistTask(1, 'Хлеб'), new W\InputChecklistTask(2, 'Молоко')], othersCanMarkTasksAsDone: true), $send->checklist);
        self::assertInstanceOf(M\EditMessageChecklist::class, $edit);
        self::assertSame('bc', $edit->businessConnectionId);
    }

    public function testChecklistNeedsBusinessConnection(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Gateways::bot(new FakeRawClient())->send(new ChecklistMessage('T', [new ChecklistItem(1, 'A')]), 42);
    }

    public function testServiceEvents(): void
    {
        $done = Mappers::messages()->message(Wire::hydrate(Fixtures::message(2, ['checklist_tasks_done' => [
            'checklist_message' => Fixtures::message(1, ['checklist' => self::CHECKLIST]), 'marked_as_done_task_ids' => [2],
        ]]), W\Message::class))->content;
        self::assertInstanceOf(ChecklistTasksDone::class, $done);
        self::assertSame(2, $done->done[0]->value);
        self::assertInstanceOf(Checklist::class, $done->checklist?->content);

        $added = Mappers::messages()->message(Wire::hydrate(Fixtures::message(3, ['checklist_tasks_added' => ['tasks' => [['id' => 3, 'text' => 'Сыр']]]]), W\Message::class))->content;
        self::assertInstanceOf(ChecklistTasksAdded::class, $added);
        self::assertSame('Сыр', $added->tasks[0]->text->value);
    }

    public function testLimits(): void
    {
        foreach ([
            static fn() => new ChecklistItem(0, 'A'),
            static fn() => new ChecklistItem(1, str_repeat('a', 101)),
            static fn() => new ChecklistMessage('', [new ChecklistItem(1, 'A')]),
            static fn() => new ChecklistMessage('T', [new ChecklistItem(1, 'A'), new ChecklistItem(1, 'B')]),
            static fn() => new ChecklistMessage('T', array_map(static fn(int $i): ChecklistItem => new ChecklistItem($i, 'T'), range(1, 31))),
        ] as $create) {
            try {
                $create();
                self::fail('Expected an exception.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
