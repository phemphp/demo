<?php

declare(strict_types=1);

namespace App\Tests\Ui;

use App\Entity\{Comment, Project, Role, Task, User};
use App\Repository\{AttachmentRepository, CommentRepository, ProjectRepository, TaskRepository, UserRepository};
use App\Ui\Board\QuickAdd;
use App\Ui\Task\{CommentFeed, TaskForm};
use Doctrine\ORM\EntityManagerInterface;
use Phem\Test\InteractsWithPhem;
use Phem\ToastType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * The access rules of the handlers, in the WEB project of AppFixtures. A page renders no control
 * for a viewer, so a browser cannot send these events as a viewer.
 *
 * The tests that save data restore the data of AppFixtures, which the e2e tests use.
 */
final class HandlerAccessTest extends KernelTestCase
{
    use InteractsWithPhem;

    /** @var array<string, Role> the roles before the test, by email */
    private array $roles = [];

    protected function setUp(): void
    {
        // Another test can change the roles of AppFixtures.
        $this->roles = [
            'mo@example.com' => $this->role('mo@example.com', Role::Member),
            'ana@example.com' => $this->role('ana@example.com', Role::Viewer),
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->roles as $email => $role) {
            $this->role($email, $role);
        }

        parent::tearDown();
    }

    public function testTheAccessCheckOfAMemberPassesBeforeTheTitleOfANewTask(): void
    {
        $this->mount(QuickAdd::class, ['project' => $this->project()], user: $this->user('mo@example.com'))
            ->submit('form', ['title' => ' '])
            ->assertToast('Give the task a title.', ToastType::Error);
    }

    public function testAMemberAddsATask(): void
    {
        $this->mount(QuickAdd::class, ['project' => $this->project()], user: $this->user('mo@example.com'))
            ->submit('form', ['title' => 'Write the changelog'])
            ->assertToast('Write the changelog', ToastType::Success);

        $tasks = static::getContainer()->get(TaskRepository::class);
        $task = $tasks->findOneBy(['title' => 'Write the changelog']);
        self::assertSame('To do', $task->getColumn()->getName());

        $this->delete($task);
    }

    public function testAViewerCannotAddATask(): void
    {
        $quickAdd = $this->mount(QuickAdd::class, ['project' => $this->project()], user: $this->user('ana@example.com'));

        $this->expectException(AccessDeniedException::class);

        $quickAdd->submit('form', ['title' => 'Write the changelog']);
    }

    public function testTheAccessCheckOfAMemberPassesBeforeTheTextOfAComment(): void
    {
        $this->mount(CommentFeed::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('mo@example.com'))
            ->submit('form')
            ->assertSee('Write a comment first.');
    }

    public function testAMemberPostsAComment(): void
    {
        $this->mount(CommentFeed::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('mo@example.com'))
            ->fill('textarea', 'The copy is ready.')
            ->submit('form')
            ->assertSee('The copy is ready.');

        $comments = static::getContainer()->get(CommentRepository::class)->findForTask($this->task());
        $comment = array_find($comments, static fn (Comment $each): bool => 'The copy is ready.' === $each->getBody());
        self::assertSame('mo@example.com', $comment->getAuthor()->getEmail());

        $this->delete($comment);
    }

    public function testAViewerCannotPostAComment(): void
    {
        $feed = $this->mount(CommentFeed::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('ana@example.com'));

        $this->expectException(AccessDeniedException::class);

        $feed->fill('textarea', 'The copy is ready.')->submit('form');
    }

    public function testTheAccessCheckOfAMemberPassesBeforeTheFieldsOfATask(): void
    {
        $this->mount(TaskForm::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('mo@example.com'))
            ->fill('input[maxlength="160"]', ' ')
            ->submit('form')
            ->assertNoRedirect()
            ->assertSee('Give the task a title.');
    }

    public function testAMemberSavesATask(): void
    {
        $title = $this->task()->getTitle();

        try {
            $this->mount(TaskForm::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('mo@example.com'))
                ->fill('input[maxlength="160"]', 'New landing page text')
                ->submit('form')
                ->assertRedirect('/p/WEB')
                ->assertToast('New landing page text', ToastType::Success, title: 'WEB-1 saved');

            self::assertSame('New landing page text', $this->task()->getTitle());
        } finally {
            $this->task()->rename($title);
            static::getContainer()->get(EntityManagerInterface::class)->flush();
        }
    }

    public function testAViewerCannotSaveATask(): void
    {
        $form = $this->mount(TaskForm::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('ana@example.com'));

        $this->expectException(AccessDeniedException::class);

        $form->submit('form');
    }

    public function testTheServerRefusesAFileOfAMemberWhoBecameAViewer(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($file, 'The notes of the meeting.');

        // The page of a viewer has no upload form: Mo opens the page as a member.
        $page = $this->visit('/p/WEB/t/1', user: $this->user('mo@example.com'))
            ->submit('form:has([name="files[]"])')
            ->assertToast('Pick a file first.', ToastType::Warning);
        $this->role('mo@example.com', Role::Viewer);

        // The server renders the page again with the role of the database: the page of a viewer
        // has no upload handler, so the browser reloads the page.
        $page->upload('[name="files[]"]', [$file])
            ->submit('form:has([name="files[]"])')
            ->assertReload();

        self::assertSame([], static::getContainer()->get(AttachmentRepository::class)->findForTask($this->task()));
    }

    public function testADropWithADetailThatIsNotValidIsABadRequest(): void
    {
        $task = (string) $this->task()->getId();

        // The id of the column is not a number.
        $this->visit('/p/WEB', user: $this->user('mo@example.com'))
            ->call('[aria-label="In progress"]', ['id' => $task, 'index' => 0, 'list' => 'done'])
            ->assertStatus(400);
    }

    private function delete(object $entity): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->remove($entity);
        $em->flush();
        // The database deletes the activities of a task, but the entity manager keeps them.
        $em->clear();
    }

    private function project(): Project
    {
        return static::getContainer()->get(ProjectRepository::class)->findOneBy(['key' => 'WEB']);
    }

    /** WEB-1, "New landing page copy": the first task of To do. */
    private function task(): Task
    {
        return static::getContainer()->get(TaskRepository::class)->getByNumber($this->project(), 1);
    }

    private function user(string $email): User
    {
        return static::getContainer()->get(UserRepository::class)->findOneByEmail($email);
    }

    /**
     * Gives the user a role in the project.
     *
     * @return Role the role that the user had
     */
    private function role(string $email, Role $role): Role
    {
        $user = $this->user($email);
        $membership = array_find($this->project()->getMemberships(), static fn ($each): bool => $each->getUser() === $user);
        $before = $membership->getRole();
        $membership->setRole($role);
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        return $before;
    }
}
