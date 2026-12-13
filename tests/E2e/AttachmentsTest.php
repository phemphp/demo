<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Board\AttachmentStore;
use App\Repository\{AttachmentRepository, ProjectRepository, TaskRepository};
use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class AttachmentsTest extends E2eTestCase
{
    /** A PNG image of one pixel. */
    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /** @var list<string> the files that a test made for an upload */
    private array $files = [];

    protected function tearDown(): void
    {
        // The store keeps each file on the disk too: the next test starts with no files.
        $container = static::getContainer();
        $task = $container->get(TaskRepository::class)->getByNumber($container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM']), 5);

        foreach ($container->get(AttachmentRepository::class)->findForTask($task) as $attachment) {
            $container->get(AttachmentStore::class)->remove($attachment);
        }

        array_map(unlink(...), array_filter($this->files, is_file(...)));
        $this->files = [];

        parent::tearDown();
    }

    public function testAMemberAddsAFileAndRemovesIt(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $tab = $this->openFiles($page);
        expect($page->getByText('No files yet.'))->toBeVisible();
        expect($tab)->toContainText('0');

        $this->upload($page, $this->file('notes.txt', 'The notes of the meeting.'));

        expect($this->toast($page, '1 file added'))->toBeVisible();
        $tile = $this->tiles($page);
        expect($tile)->toContainText('notes.txt');
        expect($tile)->toContainText('1 KB');
        expect($tile->getByText('TXT', ['exact' => true]))->toBeVisible();
        expect($tab)->toContainText('1');
        // The form is ready for the next file.
        expect($this->input($page))->toHaveValue('');

        // A file that is not an image is a download.
        $download = $page->evaluate('async (url) => { const response = await fetch(url); return [response.status, response.headers.get("Content-Disposition"), await response.text()] }', $tile->getByRole('link')->getAttribute('href'));
        self::assertSame([200, 'attachment; filename=notes.txt', 'The notes of the meeting.'], $download);

        $page->getByRole('button', ['name' => 'Remove notes.txt'])->click();

        expect($this->toast($page, 'File removed'))->toBeVisible();
        expect($page->getByText('No files yet.'))->toBeVisible();
        expect($tab)->toContainText('0');
    }

    public function testAnImageShowsBeforeTheUploadAndOpensInANewTab(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $this->openFiles($page);
        $previews = $page->locator('[data-phem-image-input-target="preview"] img');
        expect($previews)->toHaveCount(0);

        $this->input($page)->setInputFiles($this->file('pixel.png', base64_decode(self::PNG)));

        // The browser shows the image that it has not sent yet.
        expect($previews)->toHaveCount(1);

        $page->getByRole('button', ['name' => 'Upload'])->click();

        expect($this->toast($page, '1 file added'))->toBeVisible();
        expect($previews)->toHaveCount(0);
        $link = $this->tiles($page)->getByRole('link');
        expect($link->getByRole('img', ['name' => 'pixel.png']))->toBeVisible();
        expect($link)->toHaveAttribute('target', '_blank');
        self::assertSame('inline; filename=pixel.png', $page->evaluate('async (url) => (await fetch(url)).headers.get("Content-Disposition")', $link->getAttribute('href')));
    }

    public function testTwoFilesGoInOneUpload(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $tab = $this->openFiles($page);

        $this->upload($page, $this->file('first.txt', 'One.'), $this->file('second.txt', 'Two.'));

        expect($this->toast($page, '2 files added'))->toBeVisible();
        expect($tab)->toContainText('2');
        self::assertSame(2, $this->tiles($page)->count());
    }

    public function testAFileOfAnotherTypeStopsTheUpload(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $tab = $this->openFiles($page);

        // The server reads the content of the file, not its name.
        $this->upload($page, $this->file('notes.txt', 'The notes of the meeting.'), $this->file('page.txt', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"></svg>'));

        expect($this->toast($page, 'is not an image, a PDF or a text file.'))->toContainText('"page.txt" is not an image');
        // The server stores no file of the upload, and the form keeps the files.
        expect($page->getByText('No files yet.'))->toBeVisible();
        self::assertStringContainsString('0', $this->text($tab));
        self::assertSame(2, $this->input($page)->evaluate('(input) => input.files.length'));
    }

    public function testAFileOver5MbStopsTheUpload(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $tab = $this->openFiles($page);

        $this->upload($page, $this->file('large.txt', str_repeat('The notes of the meeting. ', 210_000)));

        expect($this->toast($page, 'is over 5 MB.'))->toContainText('"large.txt" is over 5 MB.');
        // The server stores no file of the upload.
        expect($page->getByText('No files yet.'))->toBeVisible();
        self::assertStringContainsString('0', $this->text($tab));
    }

    public function testAnUploadWithNoFileAsksForAFile(): void
    {
        $page = $this->visit('/p/PHEM/t/5', as: 'mo@example.com');
        $this->openFiles($page);

        $page->getByRole('button', ['name' => 'Upload'])->click();

        expect($this->toast($page, 'Pick a file first.'))->toBeVisible();
        self::assertSame(1, $page->getByText('No files yet.')->count());
    }

    /** Opens the Files tab of the task page, and gives the tab. */
    private function openFiles(PageInterface $page): LocatorInterface
    {
        $tab = $page->getByRole('tab', ['name' => 'Files']);
        $tab->click();
        expect($page->getByRole('button', ['name' => 'Upload']))->toBeVisible();

        return $tab;
    }

    private function input(PageInterface $page): LocatorInterface
    {
        return $page->getByLabel('Add images, PDFs or text files (5 MB each)');
    }

    /** The files of the task, in the Files tab. */
    private function tiles(PageInterface $page): LocatorInterface
    {
        return $page->getByRole('tabpanel')->getByRole('listitem');
    }

    private function upload(PageInterface $page, string ...$files): void
    {
        $this->input($page)->setInputFiles($files);
        $page->getByRole('button', ['name' => 'Upload'])->click();
    }

    private function toast(PageInterface $page, string $text): LocatorInterface
    {
        return $page->locator('[data-phem-toast]')->filter(['hasText' => $text]);
    }

    /** Makes a file for an upload, and gives its path. */
    private function file(string $name, string $content): string
    {
        $dir = sys_get_temp_dir().'/e2e-uploads';
        if (!is_dir($dir)) {
            mkdir($dir);
        }

        file_put_contents($this->files[] = $dir.'/'.$name, $content);

        return $this->files[\count($this->files) - 1];
    }
}
