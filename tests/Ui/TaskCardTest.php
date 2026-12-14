<?php

declare(strict_types=1);

namespace App\Tests\Ui;

use App\Board\TaskMover;
use App\Entity\{Project, Task, User};
use App\Repository\{ProjectRepository, TaskRepository, UserRepository};
use Phem\Test\{ComponentTester, InteractsWithPhem};
use Phem\ToastType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The card of a task, with the tasks of the PHEM project of AppFixtures.
 */
final class TaskCardTest extends KernelTestCase
{
    use InteractsWithPhem;

    private const string CARD = 'App\Ui\Board\TaskCard';

    public function testACardShowsTheTaskItsAssigneeAndItsLabels(): void
    {
        // PHEM-11, "Drag cards between columns": Sam, 5 points, priority 1, two labels.
        $card = $this->card(11, canEdit: false)
            ->assertSelectorExists('li[aria-label="Drag cards between columns"]')
            ->assertSelectorTextContains('a[href="/p/PHEM/t/11"][data-phem-modal]', 'Drag cards between columns')
            ->assertSee('PHEM-11 · 5 points · P1')
            ->assertSelectorExists('[data-slot="avatar"][title="Sam Rivera"]')
            ->assertSelectorTextContains('[data-slot="avatar"]', 'SR');

        self::assertSame(['Real time', 'UI'], $this->labels($card));
    }

    public function testACardShowsOnePointAndNoAssignee(): void
    {
        // PHEM-3, "Offline page for the PWA": nobody, 1 point, priority 4.
        $this->card(3, canEdit: false)
            ->assertSee('PHEM-3 · 1 point')
            ->assertDontSee('1 points')
            ->assertDontSee('P1')
            ->assertSelectorExists('[data-slot="avatar"][title="Nobody"]');
    }

    public function testACardWithNoLabelHasNoLabelRow(): void
    {
        // PHEM-7, "Velocity chart on the insights page".
        self::assertSame([], $this->labels($this->card(7, canEdit: false)));
    }

    public function testAMemberGetsTheActionsOfTheCard(): void
    {
        $id = $this->task(11)->getId();

        $card = $this->card(11, canEdit: true)
            ->assertSelectorExists(\sprintf('li[data-phem-sortable-target="item"][data-phem-sortable-id="%d"]', $id))
            ->assertSelectorExists('[aria-label="PHEM-11: right click or long press for actions"]')
            ->assertSelectorExists('button[aria-label="Actions of PHEM-11"]')
            ->assertSelectorTextContains(\sprintf('#archive-task-%d [role="alertdialog"]', $id), 'Archive PHEM-11?')
            // The task is in this column, so it cannot move to it.
            ->assertSelectorCount(1, '[data-slot="menu"] [data-slot="menu-item"][aria-disabled="true"]')
            ->assertSelectorTextContains('[data-slot="menu"] [data-slot="menu-item"][aria-disabled="true"]', 'In progress');

        // The context menu and the button menu have the same items.
        $card->assertSelectorCount(2, \sprintf('[data-slot="menu-item"][data-phem-dialog-for="archive-task-%d"]', $id));
    }

    public function testAViewerGetsNoActions(): void
    {
        $this->card(11, canEdit: false)
            ->assertSelectorNotExists('[data-phem-sortable-target]')
            ->assertSelectorNotExists('[data-phem-sortable-id]')
            ->assertSelectorNotExists('[aria-label*="for actions"]')
            ->assertSelectorNotExists('button[aria-label="Actions of PHEM-11"]')
            ->assertSelectorNotExists('[role="alertdialog"]')
            ->assertSelectorExists('a[href="/p/PHEM/t/11"]');
    }

    public function testAnArchiveTakesTheCardOffTheBoardAndTheUndoPutsItBack(): void
    {
        // PHEM-14, the last card of In progress: the undo puts it back in the same place.
        $id = $this->task(14)->getId();
        $card = 'li[aria-label="Comment feed with load more"]';
        $column = 'ul[aria-label="In progress"] > li:last-of-type';

        try {
            $board = $this->visit('/p/PHEM', user: $this->user('mo@example.com'))
                ->assertSelectorExists($column.'[aria-label="Comment feed with load more"]')
                ->click(\sprintf('#archive-task-%d button[data-phem-on-click]', $id))
                ->assertToast('Comment feed with load more', title: 'PHEM-14 archived')
                ->assertSelectorNotExists($card);

            self::assertTrue($this->task(14)->isArchived());

            // The Undo button of the toast sends the id of the task to the toast viewport.
            $board->call('[data-slot="toast-viewport"]', ['task' => $id])
                ->assertToast('Comment feed with load more', ToastType::Success, title: 'PHEM-14 is back')
                ->assertSelectorExists($column.'[aria-label="Comment feed with load more"]');

            self::assertFalse($this->task(14)->isArchived());
        } finally {
            if ($this->task(14)->isArchived()) {
                static::getContainer()->get(TaskMover::class)->restore($this->task(14), $this->user('mo@example.com'));
            }
        }
    }

    private function card(int $number, bool $canEdit): ComponentTester
    {
        $noop = static function (): void {};

        return $this->mount(self::CARD, [
            'task' => $this->task($number),
            'columns' => $this->project()->getColumns(),
            'canEdit' => $canEdit,
            'onMove' => $noop,
            'onArchive' => $noop,
        ]);
    }

    /**
     * @return list<string> the names of the labels of the card
     */
    private function labels(ComponentTester $card): array
    {
        $names = [];
        foreach ($card->document()->querySelectorAll('[data-slot="context-menu-trigger"] > div:nth-child(3) > span') as $label) {
            $names[] = trim($label->textContent);
        }

        return $names;
    }

    private function project(): Project
    {
        return static::getContainer()->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM']);
    }

    private function task(int $number): Task
    {
        return static::getContainer()->get(TaskRepository::class)->getByNumber($this->project(), $number);
    }

    private function user(string $email): User
    {
        return static::getContainer()->get(UserRepository::class)->findOneByEmail($email);
    }
}
