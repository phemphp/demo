<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Board\AttachmentStore;
use App\Entity\User;
use App\Repository\{AttachmentRepository, ProjectRepository, TaskRepository, UserRepository};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function Playwright\Testing\expect;

final class NonMemberTest extends E2eTestCase
{
    private const string EMAIL = 'kim@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        // Each user of AppFixtures is a member of each project.
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist(new User(self::EMAIL, 'Kim Park'));
        $em->flush();
    }

    protected function tearDown(): void
    {
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $task = $container->get(TaskRepository::class)->getByNumber($container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM']), 5);

        foreach ($container->get(AttachmentRepository::class)->findForTask($task) as $attachment) {
            $container->get(AttachmentStore::class)->remove($attachment);
        }

        // The sign-in page of the other tests shows the users of AppFixtures only.
        if (null !== $user = $container->get(UserRepository::class)->findOneByEmail(self::EMAIL)) {
            $em->remove($user);
            $em->flush();
        }

        parent::tearDown();
    }

    public function testAUserWithNoProjectsSeesAnEmptyPage(): void
    {
        $page = $this->visit('/projects', as: self::EMAIL);

        expect($page->getByText('Hello, Kim Park.'))->toBeVisible();
        expect($page->getByRole('heading', ['name' => 'No projects yet']))->toBeVisible();
        self::assertSame(0, $page->getByRole('meter')->count());
    }

    public function testTheServerRefusesThePagesOfAProjectToAUserWhoIsNotAMember(): void
    {
        $page = $this->visit('/projects', as: self::EMAIL);
        expect($page->getByRole('heading', ['name' => 'No projects yet']))->toBeVisible();
        $paths = ['/p/PHEM', '/p/PHEM/activity', '/p/PHEM/insights', '/p/PHEM/settings', '/p/PHEM/t/1'];

        $codes = $page->evaluate('async (paths) => Promise.all(paths.map(async (path) => (await fetch(path)).status))', $paths);

        self::assertSame([403, 403, 403, 403, 403], $codes);
    }

    public function testOnlyTheMembersOfAProjectOpenTheFilesOfItsTasks(): void
    {
        $container = static::getContainer();
        $task = $container->get(TaskRepository::class)->getByNumber($container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM']), 5);
        $file = tempnam(sys_get_temp_dir(), 'e2e');
        file_put_contents($file, 'The notes of the meeting.');
        $container->get(AttachmentStore::class)->add($task, new UploadedFile($file, 'notes.txt', test: true), null);
        $path = '/attachments/'.$container->get(AttachmentRepository::class)->findForTask($task)[0]->getId();

        // A guest goes to the sign-in page.
        $guest = $this->get($path);
        self::assertSame(302, $guest->getStatusCode());
        self::assertStringEndsWith('/login', (string) $guest->headers->get('Location'));

        $kim = $this->visit('/projects', as: self::EMAIL);
        expect($kim->getByRole('heading', ['name' => 'No projects yet']))->toBeVisible();
        self::assertSame(403, $kim->evaluate('async (path) => (await fetch(path)).status', $path));

        $mo = $this->visitInNewBrowser('/projects', as: 'mo@example.com');
        expect($mo->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertSame(200, $mo->evaluate('async (path) => (await fetch(path)).status', $path));
    }
}
