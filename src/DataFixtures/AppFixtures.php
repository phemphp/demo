<?php

namespace App\DataFixtures;

use App\Entity\Activity;
use App\Entity\ActivityType;
use App\Entity\Comment;
use App\Entity\LabelColor;
use App\Entity\Project;
use App\Entity\Role;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture
{
    public const PASSWORD = 'phem-demo';

    public const string SAM_TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

    private const USERS = [
        'ana' => ['ana@example.com', 'Ana Novak'],
        'mo' => ['mo@example.com', 'Mo Haddad'],
        'sam' => ['sam@example.com', 'Sam Rivera'],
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
                ['Archive with undo', 'sam', ['UI'], 3, 2],
                ['Assignee combobox with server results', 'mo', ['Forms'], 2, 3],
                ['Offline page for the PWA', null, ['UI'], 4, 1],
                ['Keyboard shortcuts: / and c', 'ana', ['UI'], 3, 2],
                ['Upload attachments with a preview', null, ['Forms'], 3, 5],
                ['Rate limit the quick add', 'ana', ['Security'], 2, 1],
                ['Velocity chart on the insights page', null, [], 4, 3],
                ['Install button for the PWA', 'sam', ['UI'], 5, 1],
                ['Copy a task link to the clipboard', null, ['UI'], 5, 1],
                ['Reorder the columns in the settings', 'mo', ['Forms'], 4, 3],
            ],
            'In progress' => [
                ['Drag cards between columns', 'sam', ['UI', 'Real time'], 1, 5],
                ['Task page in a modal', 'mo', ['UI'], 2, 3],
                ['Filters in the URL', 'ana', ['UI'], 2, 2],
                ['Comment feed with load more', 'mo', ['Real time'], 3, 3],
            ],
            'Review' => [
                ['Sync moves in real time', 'ana', ['Real time'], 1, 3],
                ['Toast in the other browser', 'ana', ['Real time'], 2, 1],
                ['Unsaved-changes warning in the task form', 'sam', ['Forms', 'Bug'], 2, 2],
                ['Validation while typing', 'mo', ['Forms'], 3, 2],
            ],
            'Done' => [
                ['Sign in with a password', 'sam', ['Security'], 2, 2],
                ['App shell with a menubar', 'sam', ['UI'], 3, 2],
                ['Dark theme', 'ana', ['UI'], 4, 1],
                ['Postgres in Docker', 'mo', [], 3, 1],
                ['Cached public page', 'sam', ['Cache'], 3, 3],
                ['Clear the history at logout', 'ana', ['Security'], 2, 1],
                ['Empty projects page', 'mo', ['UI'], 5, 1],
                ['Docs links on each screen', null, ['Docs'], 5, 2],
                ['Demo users on the login page', 'ana', ['Docs'], 5, 1],
                ['Tailwind and the UI theme', 'sam', ['UI'], 3, 1],
            ],
        ],
        'WEB' => [
            'To do' => [
                ['New landing page copy', 'sam', ['Docs'], 2, 3],
                ['Search in the docs', null, ['UI'], 3, 5],
                ['Fix the broken link in the footer', 'ana', ['Bug'], 1, 1],
                ['Newsletter sign-up form', null, ['Forms'], 4, 2],
            ],
            'In progress' => [
                ['Sandbox of the docs in the browser', 'sam', ['UI'], 1, 8],
                ['Social cards for each doc', 'ana', ['Docs'], 3, 2],
            ],
            'Review' => [
                ['Dark mode of the website', 'ana', ['UI'], 3, 2],
                ['Cache headers of the docs', 'sam', ['Cache'], 2, 1],
            ],
            'Done' => [
                ['Move the docs to Markdown', 'sam', ['Docs'], 2, 3],
                ['Navigation of the docs', 'sam', ['UI'], 3, 2],
                ['Plausible analytics', 'ana', [], 4, 1],
                ['Deploy on each push to main', 'sam', ['Security'], 2, 2],
            ],
        ],
    ];

    /**
     * The comments of some tasks, by title: the author and the text.
     *
     * @var array<string, list<array{string, string}>>
     */
    private const COMMENTS = [
        'Drag cards between columns' => [
            ['ana', 'Can we keep the hole in the old place while the card moves? It helps to see where it came from.'],
            ['sam', 'Yes: the gap marker of phem-sortable does that. It opens a hole in the new column too.'],
            ['mo', 'Works on my phone. A long press starts the drag.'],
        ],
        'Comment feed with load more' => [
            ['ana', 'The newest comment goes at the end, like a chat.'],
            ['mo', 'Agreed. The activity page goes the other way: the newest first.'],
        ],
        'Filters in the URL' => [
            ['sam', 'A shared link must open the same view, with the same filters.'],
        ],
    ];

    /**
     * The checklists of some tasks, by title: the text of each item, and whether it is done.
     *
     * @var array<string, list<array{string, bool}>>
     */
    private const CHECKLISTS = [
        'Task page in a modal' => [
            ['Open the task from a card', true],
            ['Keep the board under the modal', true],
            ['Show a bottom sheet on a phone', false],
        ],
        'Sandbox of the docs in the browser' => [
            ['Compile a .phem file in the browser', true],
            ['Show the errors of phemc', false],
        ],
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $users = [];

        foreach (self::USERS as $handle => [$email, $name]) {
            $users[$handle] = $user = new User($email, $name);
            $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));

            $manager->persist($user);
        }

        // Sam signs in with a code of an authenticator app too: the page of the code shows it.
        $users['sam']->setTotpSecret(self::SAM_TOTP_SECRET);

        $phem = new Project('PHEM', 'Phem Demo', 'The demo app of Phem: a task board, real time, with no hand-written JavaScript.');
        $phem->setPublic(true);
        $phem->addMember($users['ana'], Role::Admin);
        $phem->addMember($users['mo'], Role::Member);
        $phem->addMember($users['sam'], Role::Member);

        // Ana is a viewer here, to show what a viewer cannot do.
        $web = new Project('WEB', 'Website', 'The website and the docs of Phem.');
        $web->addMember($users['sam'], Role::Admin);
        $web->addMember($users['ana'], Role::Viewer);
        $web->addMember($users['mo'], Role::Member);

        foreach ([$phem, $web] as $project) {
            $this->loadBoard($manager, $project, $users);
        }

        $manager->flush();

        foreach ([$phem, $web] as $project) {
            $this->loadHistory($manager, $project, $users);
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

        foreach (self::TASKS[$project->getKey()] as $columnName => $rows) {
            $column = $project->addColumn($columnName);

            foreach ($rows as $position => [$title, $assignee, $labelNames, $priority, $estimate]) {
                $task = new Task($column, $title, $position);
                $task->assign(null !== $assignee ? $users[$assignee] : null);
                $task->setPriority($priority);
                $task->setEstimate($estimate);
                $task->setChecklist(array_map(
                    static fn (array $item): array => ['text' => $item[0], 'done' => $item[1]],
                    self::CHECKLISTS[$title] ?? [],
                ));

                foreach ($labelNames as $name) {
                    $task->addLabel($labels[$name]);
                }

                $manager->persist($task);
            }
        }
    }

    /**
     * Writes how each task got to its column: created in the first column, then moved, oldest
     * first, one hour apart. It ends one hour ago.
     *
     * @param array<string, User> $users
     */
    private function loadHistory(ObjectManager $manager, Project $project, array $users): void
    {
        $members = array_values(array_filter($users, static fn (User $user): bool => null !== $project->roleOf($user) && $project->roleOf($user)->canEditTasks()));
        $columns = $project->getColumns();
        $first = $columns[0];
        $tasks = $manager->getRepository(Task::class)->findBy(['project' => $project], ['id' => 'ASC']);
        $steps = [];

        foreach ($columns as $column) {
            foreach ($tasks as $task) {
                if ($task->getColumn() !== $column) {
                    continue;
                }

                $actor = $task->getAssignee() ?? $members[0];
                $steps[] = [$task, $members[$task->getNumber() % \count($members)], ActivityType::Created, ['column' => $first->getName()]];

                if ($column !== $first) {
                    $steps[] = [$task, $actor, ActivityType::Moved, ['from' => $first->getName(), 'column' => $column->getName()]];
                }
            }
        }

        $at = new \DateTimeImmutable(\sprintf('-%d hours', \count($steps) + 1));

        foreach ($steps as [$task, $actor, $type, $payload]) {
            $at = $at->modify('+1 hour');
            $manager->persist(new Activity($task, $actor, $type, $at, $payload));

            foreach (self::COMMENTS[$task->getTitle()] ?? [] as $index => [$author, $body]) {
                if (ActivityType::Moved !== $type) {
                    break;
                }

                $when = $at->modify(\sprintf('+%d minutes', 10 * ($index + 1)));
                $manager->persist(new Comment($task, $users[$author], $body, $when));
                $manager->persist(new Activity($task, $users[$author], ActivityType::Commented, $when));
            }
        }
    }
}
