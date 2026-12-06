<?php

namespace App\DataFixtures;

use App\Entity\LabelColor;
use App\Entity\Project;
use App\Entity\Role;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * The demo data: 3 users, 2 projects and 40 tasks. The login page lists the users, with their
 * shared password. The data is the same on each load, so a demo script can rely on it.
 */
final class AppFixtures extends Fixture
{
    public const PASSWORD = 'phem-demo';

    private const USERS = [
        'ana' => ['ana@example.com', 'Ana Novak'],
        'mo' => ['mo@example.com', 'Mo Haddad'],
        'yonel' => ['yonel@example.com', 'Yonel Ceruto'],
    ];

    private const LABELS = [
        'UI' => LabelColor::Paper,
        'Forms' => LabelColor::Paper,
        'Real time' => LabelColor::Board,
        'Cache' => LabelColor::Mint,
        'Security' => LabelColor::Paper,
        'Docs' => LabelColor::Paper,
        'Bug' => LabelColor::Signal,
    ];

    /**
     * The tasks of each column: title, assignee, labels, priority, estimate.
     *
     * @var array<string, array<string, list<array{string, ?string, list<string>, int, ?int}>>>
     */
    private const TASKS = [
        'PHEM' => [
            'To do' => [
                ['Archive with undo', 'yonel', ['UI'], 3, 2],
                ['Assignee combobox with server results', 'mo', ['Forms'], 2, 3],
                ['Offline page for the PWA', null, ['UI'], 4, 1],
                ['Keyboard shortcuts: / and c', 'ana', ['UI'], 3, 2],
                ['Upload attachments with a preview', null, ['Forms'], 3, 5],
                ['Rate limit the quick add', 'ana', ['Security'], 2, 1],
                ['Velocity chart on the insights page', null, [], 4, 3],
                ['Install button for the PWA', 'yonel', ['UI'], 5, 1],
                ['Copy a task link to the clipboard', null, ['UI'], 5, 1],
                ['Reorder the columns in the settings', 'mo', ['Forms'], 4, 3],
            ],
            'In progress' => [
                ['Drag cards between columns', 'yonel', ['UI', 'Real time'], 1, 5],
                ['Task page in a modal', 'mo', ['UI'], 2, 3],
                ['Filters in the URL', 'ana', ['UI'], 2, 2],
                ['Comment feed with load more', 'mo', ['Real time'], 3, 3],
            ],
            'Review' => [
                ['Sync moves in real time', 'ana', ['Real time'], 1, 3],
                ['Toast in the other browser', 'ana', ['Real time'], 2, 1],
                ['Unsaved-changes warning in the task form', 'yonel', ['Forms', 'Bug'], 2, 2],
                ['Validation while typing', 'mo', ['Forms'], 3, 2],
            ],
            'Done' => [
                ['Sign in with a password', 'yonel', ['Security'], 2, 2],
                ['App shell with a menubar', 'yonel', ['UI'], 3, 2],
                ['Dark theme', 'ana', ['UI'], 4, 1],
                ['Postgres in Docker', 'mo', [], 3, 1],
                ['Cached public page', 'yonel', ['Cache'], 3, 3],
                ['Clear the history at logout', 'ana', ['Security'], 2, 1],
                ['Empty projects page', 'mo', ['UI'], 5, 1],
                ['Docs links on each screen', null, ['Docs'], 5, 2],
                ['Demo users on the login page', 'ana', ['Docs'], 5, 1],
                ['Tailwind and the UI theme', 'yonel', ['UI'], 3, 1],
            ],
        ],
        'WEB' => [
            'To do' => [
                ['New landing page copy', 'yonel', ['Docs'], 2, 3],
                ['Search in the docs', null, ['UI'], 3, 5],
                ['Fix the broken link in the footer', 'ana', ['Bug'], 1, 1],
                ['Newsletter sign-up form', null, ['Forms'], 4, 2],
            ],
            'In progress' => [
                ['Sandbox of the docs in the browser', 'yonel', ['UI'], 1, 8],
                ['Social cards for each doc', 'ana', ['Docs'], 3, 2],
            ],
            'Review' => [
                ['Dark mode of the website', 'ana', ['UI'], 3, 2],
                ['Cache headers of the docs', 'yonel', ['Cache'], 2, 1],
            ],
            'Done' => [
                ['Move the docs to Markdown', 'yonel', ['Docs'], 2, 3],
                ['Navigation of the docs', 'yonel', ['UI'], 3, 2],
                ['Plausible analytics', 'ana', [], 4, 1],
                ['Deploy on each push to main', 'yonel', ['Security'], 2, 2],
            ],
        ],
    ];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $users = [];

        foreach (self::USERS as $handle => [$email, $name]) {
            $users[$handle] = $user = new User($email, $name);
            $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));

            $manager->persist($user);
        }

        $phem = new Project('PHEM', 'Phem Demo', 'The demo app of Phem: a task board, real time, with no hand-written JavaScript.');
        $phem->setPublic(true);
        $phem->addMember($users['ana'], Role::Admin);
        $phem->addMember($users['mo'], Role::Member);
        $phem->addMember($users['yonel'], Role::Member);

        // Ana is a viewer here, to show what a viewer cannot do.
        $web = new Project('WEB', 'Website', 'The website and the docs of Phem.');
        $web->addMember($users['yonel'], Role::Admin);
        $web->addMember($users['ana'], Role::Viewer);

        foreach ([$phem, $web] as $project) {
            $this->loadBoard($manager, $project, $users);
        }

        $manager->flush();
    }

    /**
     * @param array<string, User> $users
     */
    private function loadBoard(ObjectManager $manager, Project $project, array $users): void
    {
        $manager->persist($project);

        $labels = [];

        foreach (self::LABELS as $name => $color) {
            $labels[$name] = $project->addLabel($name, $color);
        }

        $limits = ['In progress' => 4, 'Review' => 3];

        foreach (self::TASKS[$project->getKey()] as $columnName => $rows) {
            $column = $project->addColumn($columnName, $limits[$columnName] ?? null);

            foreach ($rows as $position => [$title, $assignee, $labelNames, $priority, $estimate]) {
                $task = new Task($column, $title, $position);
                $task->assign(null !== $assignee ? $users[$assignee] : null);
                $task->setPriority($priority);
                $task->setEstimate($estimate);

                foreach ($labelNames as $name) {
                    $task->addLabel($labels[$name]);
                }

                $manager->persist($task);
            }
        }
    }
}
