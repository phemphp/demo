<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class TaskFormTest extends E2eTestCase
{
    public function testAnEmptyTitleShowsAnErrorWhileTheUserTypesAndIsNotSaved(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $modal = $this->openTask($page, 'Validation while typing');
        expect($modal->getByText('Changes not saved'))->toHaveCount(0);

        $modal->getByLabel('Title')->fill('');

        // The server checks the draft with no submit.
        expect($modal->getByText('Give the task a title.'))->toBeVisible();
        expect($modal->getByText('Changes not saved'))->toBeVisible();

        $modal->getByRole('button', ['name' => 'Save task'])->click();

        expect($modal->getByText('Give the task a title.'))->toBeVisible();
        expect($modal)->toBeVisible();
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);
        self::assertMatchesRegularExpression('#/p/PHEM/t/18$#', $page->url());
    }

    public function testTheGuardAsksBeforeTheModalClosesWithChangesNotSaved(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $modal = $this->openTask($page, 'Unsaved-changes warning in the task form');
        // A user needs some time to answer: phem takes a "no" with no wait as a browser that blocks
        // the questions, and lets the modal close.
        $page->evaluate(<<<'JS'
            () => {
                window.questions = []
                window.answer = false
                window.confirm = (question) => {
                    window.questions.push(question)
                    for (const asked = performance.now(); performance.now() - asked < 100;);

                    return window.answer
                }
            }
            JS);

        $modal->getByLabel('Title')->fill('Warning about the changes that are not saved');
        expect($modal->getByText('Changes not saved'))->toBeVisible();

        // The user answers no: the modal stays, with the draft.
        $page->keyboard()->press('Escape');
        expect($modal->getByLabel('Title'))->toHaveValue('Warning about the changes that are not saved');
        self::assertSame(['Discard your changes to PHEM-17?'], $page->evaluate('() => window.questions'));

        // The user answers yes: the modal closes, and the task keeps its title.
        $page->evaluate('() => { window.answer = true }');
        $page->keyboard()->press('Escape');

        expect($modal)->toHaveCount(0);
        expect($page->getByRole('link', ['name' => 'Unsaved-changes warning in the task form']))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testTheAssigneeSearchGetsTheMembersFromTheServer(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Upload attachments with a preview']);
        expect($card->getByTitle('Nobody'))->toBeVisible();
        $modal = $this->openTask($page, 'Upload attachments with a preview');
        $assignee = $modal->getByRole('combobox', ['name' => 'Assignee']);

        $assignee->fill('zzz');
        expect($page->getByText('No member matches "zzz".'))->toBeVisible();

        $assignee->fill('riv');
        $option = $page->getByRole('option', ['name' => 'Sam Rivera']);
        expect($option)->toContainText('sam@example.com');
        expect($page->getByRole('option'))->toHaveCount(1);
        $option->click();
        expect($assignee)->toHaveValue('Sam Rivera');

        $modal->getByRole('button', ['name' => 'Save task'])->click();

        expect($modal)->toHaveCount(0);
        expect($card->getByTitle('Sam Rivera'))->toBeVisible();

        // The clear button assigns nobody again.
        $modal = $this->openTask($page, 'Upload attachments with a preview');
        expect($modal->getByRole('combobox', ['name' => 'Assignee']))->toHaveValue('Sam Rivera');
        $modal->getByRole('button', ['name' => 'Assign nobody'])->click();
        $modal->getByRole('button', ['name' => 'Save task'])->click();

        expect($modal)->toHaveCount(0);
        expect($card->getByTitle('Nobody'))->toBeVisible();
        self::assertSame(0, $card->getByTitle('Sam Rivera')->count());
    }

    public function testTheLabelsOfTheFormShowOnTheCard(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Upload attachments with a preview']);
        expect($card->getByText('Bug', ['exact' => true]))->toHaveCount(0);
        $modal = $this->openTask($page, 'Upload attachments with a preview');
        $chips = $modal->getByRole('toolbar', ['name' => 'Chosen labels']);
        expect($chips->locator('[aria-label="Forms"]'))->toBeVisible();
        expect($chips->locator('[aria-label="Bug"]'))->toBeHidden();

        // The list shows the labels that have the text.
        $modal->getByRole('combobox', ['name' => 'Labels'])->fill('bu');
        expect($page->getByRole('option'))->toHaveCount(1);
        $page->getByRole('option', ['name' => 'Bug'])->click();
        expect($chips->locator('[aria-label="Bug"]'))->toBeVisible();

        $modal->getByRole('button', ['name' => 'Save task'])->click();

        expect($modal)->toHaveCount(0);
        expect($card->getByText('Bug', ['exact' => true]))->toBeVisible();
        expect($card->getByText('Forms', ['exact' => true]))->toBeVisible();

        // The button of a chip takes the label away.
        $modal = $this->openTask($page, 'Upload attachments with a preview');
        $modal->getByRole('button', ['name' => 'Remove Bug'])->click();
        expect($chips->locator('[aria-label="Bug"]'))->toBeHidden();
        $modal->getByRole('button', ['name' => 'Save task'])->click();

        expect($modal)->toHaveCount(0);
        expect($card->getByText('Bug', ['exact' => true]))->toHaveCount(0);
        self::assertSame(1, $card->getByText('Forms', ['exact' => true])->count());
    }

    public function testTheFirstPriorityShowsOnTheCardAndTheDescriptionStays(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $priority = $page->getByRole('slider', ['name' => 'Priority']);
        expect($priority)->toHaveAttribute('aria-valuenow', '3');

        $page->getByRole('main')->getByLabel('Description')->fill('A member picks the files, and sees the images before the upload.');
        $priority->focus();
        $priority->press('Home');
        expect($priority)->toHaveAttribute('aria-valuenow', '1');
        $page->getByRole('button', ['name' => 'Save task'])->click();

        expect($page->locator('[data-phem-toast]'))->toContainText('PHEM-5 saved');
        expect($page->getByText('PHEM-5 · 5 points · P1'))->toBeVisible();

        $modal = $this->openTask($page, 'Upload attachments with a preview');
        expect($modal->getByLabel('Description'))->toHaveValue('A member picks the files, and sees the images before the upload.');
        self::assertSame('1', $modal->getByRole('slider', ['name' => 'Priority'])->getAttribute('aria-valuenow'));
    }

    public function testARemovedItemOfTheChecklistTakesItsErrorWithItAndTheOtherItemsAreSaved(): void
    {
        // Sam is the admin of WEB. Another test makes Mo a viewer of WEB.
        $page = $this->visit('/p/WEB', as: 'sam@example.com');
        $modal = $this->openTask($page, 'Sandbox of the docs in the browser');
        $checklist = $modal->getByRole('group', ['name' => 'Checklist']);
        expect($checklist->getByRole('listitem'))->toHaveCount(2);
        expect($checklist->getByRole('checkbox', ['name' => 'Item 1 is done']))->toBeChecked();
        expect($checklist->getByRole('checkbox', ['name' => 'Item 2 is done']))->not()->toBeChecked();

        $checklist->getByRole('button', ['name' => 'Add an item'])->click();
        expect($checklist->getByRole('listitem'))->toHaveCount(3);
        $checklist->getByRole('textbox', ['name' => 'Item 2'])->fill('');

        // The server checks the items of the draft with no submit.
        expect($checklist->getByText('Write the item, or remove it.'))->toBeVisible();

        // The third item is empty, and the user did not change it. It moves to the index of the
        // second item, which had the error.
        $checklist->getByRole('button', ['name' => 'Remove item 2'])->click();

        expect($checklist->getByRole('listitem'))->toHaveCount(2);
        expect($checklist->getByRole('textbox', ['name' => 'Item 2']))->toHaveValue('');
        expect($checklist->getByText('Write the item, or remove it.'))->toHaveCount(0);

        $checklist->getByRole('textbox', ['name' => 'Item 2'])->fill('Share a link to a sandbox');
        $checklist->getByRole('checkbox', ['name' => 'Item 2 is done'])->click();
        $modal->getByRole('button', ['name' => 'Save task'])->click();
        expect($modal)->toHaveCount(0);

        $checklist = $this->openTask($page, 'Sandbox of the docs in the browser')->getByRole('group', ['name' => 'Checklist']);
        expect($checklist->getByRole('textbox', ['name' => 'Item 1']))->toHaveValue('Compile a .phem file in the browser');
        expect($checklist->getByRole('textbox', ['name' => 'Item 2']))->toHaveValue('Share a link to a sandbox');
        expect($checklist->getByRole('checkbox', ['name' => 'Item 2 is done']))->toBeChecked();
        self::assertSame(2, $checklist->getByRole('listitem')->count());
    }

    /** Opens the task of a card of the board, and gives its modal. */
    private function openTask(PageInterface $page, string $title): LocatorInterface
    {
        $page->getByRole('link', ['name' => $title])->click();
        expect($this->modal($page)->getByLabel('Title'))->toHaveValue($title);

        return $this->modal($page);
    }
}
