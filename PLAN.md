# Plan: "Phem Tasks", a demo app for Phem and the Base UI components

## 1. Goal

The app shows a Symfony developer, in about 5 minutes, that Phem can build a modern, real-time
and accessible app without hand-written JavaScript. Every screen uses the Base UI components
(`Phem\Ui`), and every screen links to the Phem doc of the features it uses.

- **Audience:** Symfony and PHP developers who know Twig and maybe Livewire, Hotwire or React.
- **Out of scope:** billing, email delivery, and multi-tenant organizations.

## 2. Repository and dependency

- This is a separate repository (`phemphp/demo`). It gets Phem only through Composer:
  `phem/phem:^0.19` from Packagist.
- The demo uses only the public API of `phem/phem` and `Phem\Ui`, the same as a real app.
- A feature that is not released yet waits for the next phem release. Then run
  `composer update phem/phem`. Each phem release gives the demo a small upgrade, and the demo
  works as a smoke test of that release.
- Since 0.16: `phem:prefetch` (milestones 4 and 7) and `#[Id]` are available.
- Since 0.17: a stream pushes a toast to the other browsers (`$streams->toPage(...)->toast(...)`).
- Since 0.18: `data-phem-guard-unsaved`. Since 0.19: `phem:bind` on a Slider and a multiple
  Combobox, and the events of a modal page send `X-Phem-Modal`.
- Waits for the next release (0.20): the `gap` marker of `phem-sortable` and the drag from a
  link (the board drags a whole card), and the open and close animation of the modal. With 0.19,
  a card does not drag. Also for 0.20: a `Phem\Feed` deletes an item that Doctrine already
  removed (the comment feed), the `live` prop of `Select` (the label filter), and the toast
  viewport in the top layer (a toast shows above the task modal). Run `composer update phem/phem`
  after the release.

### Work against a local phem checkout (optional, never committed)

Add a path repository to `composer.json`, then require the dev version:

```json
"repositories": [{ "type": "path", "url": "../phem", "options": { "symlink": true } }]
```

```bash
composer require phem/phem:@dev
```

An unreleased version has no prebuilt `phemc` binary. Build it from source:

```bash
cargo build --release --manifest-path ../phem/compiler/Cargo.toml -p phemc-cli
```

Remove the path repository before you commit. CI installs `phem/phem` from Packagist only.

## 3. Stack

| Part | Choice |
|---|---|
| Framework | Symfony 8.2 `--webapp`, PHP 8.4 or later |
| UI | `phem/phem` (core and `Phem\Ui`), Tailwind CSS v4 (`symfonycasts/tailwind-bundle`), AssetMapper |
| Server | FrankenPHP with the built-in Mercure hub and Souin (HTTP cache) |
| Database | PostgreSQL (SQLite for tests), Doctrine, Foundry fixtures |
| Security | Symfony Security (form login, `scheb/2fa-totp` for the OTP step), RateLimiter |
| Tests | PHPUnit, Phem component tests, Playwright for the real-time and drag-and-drop flows |
| Dev | Docker only, with a dev image and no prod image: `etc/docker/compose.yaml` runs FrankenPHP with Mercure, the phemc and Tailwind watchers, and Postgres. `make up`, `make seed`, `make check`, `make test` |

## 4. Domain model

```
User ──< Membership >── Project ──< Column ──< Task >── Label (many-to-many)
                                                │
                                                ├──< Comment (author: User)
                                                ├──< Attachment
                                                └──< Activity (feed: "Ana moved X to Done")
```

| Entity | Fields |
|---|---|
| `User` | email, name, avatarUrl (nullable, for the Avatar fallback), totpSecret, theme |
| `Project` | key (`PHEM`), name, description, `isPublic` (for the cached public page) |
| `Membership` | user, project, role (`viewer`, `member`, `admin`: a backed enum) |
| `Column` | project, name, position |
| `Task` | number, title, description, column, position, assignee, labels, priority (1–5), estimate (points), dueAt, archivedAt |
| `Comment` | task, author, body, createdAt |
| `Activity` | project, task, actor, type (enum), payload (JSON), createdAt |
| `Attachment` | task, filename, mimeType, size |

Use a `TaskVoter` for `VIEW`, `EDIT` and `DELETE`, based on the role in `Membership`. Do not
keep permissions in `#[State]`: the user can replay an older state.

## 5. Pages and routes

| Route | Page | Phem features | UI components |
|---|---|---|---|
| `/` | `HomePage` | `#[Cache]`, early hints | Button, NavigationMenu |
| `/login`, `/login/2fa` | `LoginPage`, `TwoFactorPage` | form validation, history cleared at logout | Field, Input, OTPField |
| `/projects` | `ProjectsPage` | `<Suspense>` for the stats | Avatar, Meter, Tooltip |
| `/p/{key}` | `BoardPage` | `#[Broadcast(on: …)]`, sortable, optimistic updates, view transitions, `#[Url]` filters, keyboard shortcuts | ScrollArea, Toolbar, ToggleGroup, ContextMenu, Menu, Popover, Toast |
| `/p/{key}/t/{number}` | `TaskPage` (also opened with `phem:modal`) | page in a modal, Symfony Form, validation while typing, uploads, unsaved-changes warning, Feed of comments | Dialog, Drawer (mobile), Tabs, Combobox, Select, Slider, NumberField, Checkbox, AlertDialog |
| `/p/{key}/activity` | `ActivityPage` | Feed, load more on scroll, scroll position kept | ScrollArea, PreviewCard |
| `/p/{key}/insights` | `InsightsPage` | `<Suspense>`, a fallback when a part fails, polling | Meter, Progress, Accordion |
| `/p/{key}/settings` | `SettingsPage` | `#[IsGranted]` on handlers, transactions | Fieldset, RadioGroup, Switch, NumberField, AlertDialog |
| `/public/{key}` | `PublicProjectPage` | `#[Cache(on: …)]`, purge on change | Collapsible, Accordion |
| `/me` | `ProfilePage` | theme and palette controllers | Switch, RadioGroup, Avatar |
| `/offline` | the PWA offline page | PWA | — |

## 6. Source layout

```
src/
  Entity/ Repository/ Security/TaskVoter.php Form/TaskType.php
  Ui/
    Layout/      Document.phem, AppShell.phem (Menubar, NavigationMenu, theme Switch),
                 CommandShortcuts.phem, DocLink.phem ("How this works" Popover)
    Home/        HomePage.phem
    Auth/        LoginPage.phem, TwoFactorPage.phem
    Projects/    ProjectsPage.phem, ProjectCard.phem, ProjectStats.phem
    Board/       BoardPage.phem, Board.phem, BoardColumn.phem, TaskCard.phem,
                 TaskCardMenu.phem, BoardFilters.phem, QuickAdd.phem
    Task/        TaskPage.phem, TaskForm.phem, AssigneePicker.phem, LabelPicker.phem,
                 CommentFeed.phem, CommentForm.phem, Attachments.phem
    Activity/    ActivityPage.phem, ActivityFeed.phem, ActivityItem.phem
    Insights/    InsightsPage.phem, Velocity.phem, ColumnMeters.phem
    Settings/    SettingsPage.phem, ColumnEditor.phem, DangerZone.phem
    Public/      PublicProjectPage.phem
```

## 7. Key components (sketches)

Check each file with `vendor/bin/phemc check` while you build it. Read the docs with
`vendor/bin/phemc docs <key>` and the examples with `vendor/bin/phemc examples <name>`.

**Board with real-time refresh:**

```php
<?phem
namespace App\Ui\Board;

use App\Entity\{Project, Task};
use Phem\Attribute\{Broadcast, Page, Path};
use Phem\Node;

use function App\Ui\Layout\AppShell;

#[Page('/p/{key:project}'), Broadcast(on: [Task::class])]
final class BoardPage
{
    #[Path] public Project $project;

    public function render(): Node
    {
        return (
            <AppShell title={{ project.name }}>
                <BoardFilters />
                <Board project={{ project }} />
            </AppShell>
        );
    }
}
```

**Filters in the URL:**

```php
#[Component]
final class BoardFilters
{
    #[State, Url(as: 'q')] public string $query = '';
    #[State, Url] public array $labels = [];
    #[State, Url] public string $assignee = 'anyone';
    // ToggleGroup (Mine / Anyone / Unassigned), Popover with Menu checkbox items for labels,
    // Input with phem:bind={{ query }} and phem:debounce={{ 300 }}
}
```

**Task card with a server handler and a toast:**

```php
#[Component]
final class TaskCard
{
    #[Prop] public Task $task;

    public function __construct(private TaskRepository $tasks) {}

    public function complete(Reply $reply): void
    {
        $this->tasks->complete($this->task);
        $reply->toast('Task completed.', title: $this->task->title);
    }

    public function render(): Node
    {
        return (
            <article>
                <a href={{ path(TaskPage, {key: task.project.key, number: task.number}) }} phem:modal>
                    {{ task.title }}
                </a>
                <Button onClick={{ complete }} phem:loading={{ complete }}>Done</Button>
            </article>
        );
    }
}
```

**Moving a card** (`Board::move`, see the phem doc "Sort a List With Drag and Drop"): check the
detail from the browser, check `EDIT` on the task, run `TaskMover::move()` in a
`#[Transactional]` handler, write an `Activity`, and reply with a toast.
`Broadcast(on: Task::class)` refreshes the board in the other browsers.

**Archive with undo:** after an archive, reply with a toast that has an action, which calls
`restore(task)`.

## 8. Config

```yaml
# config/packages/phem.yaml
phem:
    mercure:
        hub_url: '/.well-known/mercure'
    cache:
        souin:
            url: 'http://localhost:2019/souin-api/souin'
    pwa:
        name: 'Phem Tasks'
        short_name: 'Tasks'
        theme_color: '#4f46e5'
        background_color: '#ffffff'
        icons:
            - { src: 'images/icon-192.png', sizes: '192x192' }
            - { src: 'images/icon-512.png', sizes: '512x512' }
```

```css
/* assets/styles/app.css */
@import "tailwindcss";
@import "../../vendor/phem/phem/assets/ui/theme.css";
```

Also add these items:

- `assets/controllers.json`: all the UI controllers of the phem doc "Base UI Components", plus
  `sortable`, `optimistic`, `clipboard`, `count`, `time` and `image-input`.
- Caddyfile: the Mercure block (phem doc "Push Updates to Other Browsers") and Souin (phem doc
  "Cache Pages in an HTTP Cache").
- `config/packages/rate_limiter.yaml`: a limiter for comment and quick-add events (phem doc
  "Secure Events and State").

## 9. Milestones

Each milestone is a usable app, so you can stop or demo after any of them.

1. **Skeleton (½ day):** Symfony `--webapp` and `phem/phem` (done), Tailwind and the UI theme,
   FrankenPHP and Postgres in Docker, `AppShell` with Menubar and the theme Switch, login.
   *Done:* sign in and see an empty projects page.
   *State:* done. The app runs in Docker (see milestone 3). The theme switch is three buttons on `phem-theme`: a `SwitchRoot`
   cannot follow the theme controller yet.
2. **Data and board (1–2 days):** entities, fixtures (3 users, 2 projects, 40 tasks),
   `BoardPage` with columns and cards, ContextMenu and Menu on a card, AlertDialog to archive,
   Toast with undo. *Done:* move a card with the Menu ("Move to…").
   *State:* done. The fixtures are plain Doctrine fixtures (Foundry can come with the tests).
   `Comment`, `Activity` and `Attachment` come with the milestones that show them (4 and 5).
   The board checks `PROJECT_VIEW` with `#[IsGranted(subject: 'project')]` on the page (phem
   0.16.3).
3. **Drag and drop and real time (1 day):** sortable with the keyboard, `#[Broadcast(on:)]`, a
   toast in the other browser, tab sync without a hub, view transitions. *Done:* two browsers
   stay in sync.
   *State:* done. A move, an archive and an undo push a toast to the other browsers on the
   board, such as "Mo moved PHEM-1 to In progress" (phem 0.17). All the services run in
   Docker with one dev image (FrankenPHP with the built-in Mercure hub, the phemc and Tailwind
   watchers, Postgres). The updates are private: `phem.mercure.subscriber_key` signs the
   subscriber cookie. A card has a grip handle: a press drags at once, also on a phone, and
   Space picks it up for the keyboard. A viewer gets no handles and no drop target.
4. **Task modal and forms (1–2 days):** `TaskPage` with `phem:modal`, Tabs, `TaskForm` with
   validation while typing, Combobox with server results for the assignee, multi-select labels,
   Slider, NumberField, uploads with preview, the unsaved-changes warning, a Drawer on mobile.
   *Done:* edit a task on a phone.
   *State:* done. The form is a `#[State]` draft: each field has `phem:bind` (the Slider and the
   labels Combobox too, since phem 0.19), the server checks it while the user types, and
   `#[Validated]` checks it on save. The guard asks while the draft is not saved
   (`data-phem-guard-unsaved`, phem 0.18), also after the server got each change. In the modal,
   the page renders no app shell: the events of a modal page send `X-Phem-Modal` (phem 0.19).
   The Drawer on a phone is the modal dialog as a bottom sheet (CSS): `phem:modal` opens a
   `<dialog>`, not a Base UI Drawer. The files are in `var/attachments`, out of `public/`, and
   `AttachmentController` sends them to the members only (nosniff, a sandbox CSP, and a name that
   ends with the extension of the content).
5. **Feeds and filters (1 day):** comment Feed, activity Feed with load more, `#[Url]` filters,
   `/` to search and `c` to create, Tooltips with the shortcut. *Done:* a filtered board link
   opens the same view.
   *State:* done. The Comments tab of a task is a broadcast `Feed`: a new comment shows in the
   other browsers, and its author deletes it. The Activity page (in the main menu) lists the
   created, edited, moved, archived and restored tasks and the comments, newest first, 20 at a
   time, and loads more at the end of the list (`onVisible`). The board keeps the search, the
   assignee and the label in the URL (`#[State, Url]`), so a shared link opens the same view; a
   stateless `Board` child loads the cards in each render. `/` focuses the search, and `c` opens
   the New task dialog; its button has a Tooltip with the key. A drop between filtered cards
   lands between them in the whole column. The badge of a column counts its shown cards. All the
   selects are the `Select` of `Phem\Ui`.
6. **Insights, settings and security (1 day):** `<Suspense>` and a fallback, polling,
   Meters, `#[IsGranted]` and rate limits, OTP sign-in. *Done:* a viewer cannot move a card, and
   the server refuses a replayed event.
   *State:* done. The Insights page (in the main menu) has a Meter for each column but the
   last one (its share of the open tasks), which polls each 10 seconds (`onPoll`), and the open tasks of each member in an
   Accordion, in a `<Suspense>` with a fallback and an error message. The tests load the
   boundary with an event (`suspense_stream: false` in `when@test`): the kernel client of the
   tests loses a streamed response. The Settings page shows the name, the public Switch and the roles of the members (RadioGroup) to all the members, but only
   an admin can save them: each handler has `#[IsGranted(ProjectVoter::ADMIN)]` and
   `#[Transactional]`. A project keeps at least one admin. The danger zone archives the done
   tasks after an AlertDialog. When an admin makes a member a viewer, the next move of that
   member replays the old state: the server renders the board with the new role, finds no move
   handler, and the page reloads read-only. `symfony/rate-limiter` limits the sign-in (5 tries
   a minute for each email, `#[RateLimit]` on the handler, with its own toast message), the
   codes (5 a minute for each user) and the events of the board and task pages (a burst of
   100, then 10 a second for each session). No key uses the IP, so the app needs no trusted
   proxies. Sam has an authenticator app: after the password, `/login/2fa` asks for the 6-digit
   code (`OTPField`, RFC 6238 in `App\Security\Totp`). The password step lasts 5 minutes and
   5 wrong codes; after that, the login page asks for the password again. A code signs in one
   time only (`User::useTotpStep`). For the demo, the page shows the current code. The demo
   needs the next phem release: a bound date field with a spread `type` (the due date of the
   task modal) needs the fix of the compiler.
7. **Speed and PWA (½ day):** cached public page with purge, early hints, PWA with the offline
   page and the install button. *Done:* the PWA installs, and a second visit to the public page
   is a cache hit.
   *State:* done. The image builds FrankenPHP with `cache-handler` (Souin) next to Mercure. The
   home page and `/public/{key}` (`PublicProjectPage`: the columns in an Accordion, and a
   Collapsible) have `#[Cache(maxAge: 1800)]`; the second visit has
   `Cache-Status: Souin; hit`. The public page has `on: [Project, Column, Task]`: a flush of the
   project purges it through the Souin API, which this module serves on the admin endpoint of
   Caddy (`http://localhost:2019/souin-api/souin`, in `phem.cache.souin.url`), not on the site
   as the phem doc says. A private project has no public page (404). The settings link the
   public page. `framework.trusted_hosts` lets phem learn the early hints; the pages send their
   `Link` header, but the dev server speaks HTTP/1.1, so it sends no `103`. The PWA has the
   name, the icons (`assets/images/`), `start_url: /projects`, the offline page (`/offline`)
   and a copy of the pages that read no session (`cache.pages`, `precache: ['/']`). The install
   button of `AppShell` shows when the browser offers the install. The browser pane of the
   desktop app does not run service workers: check the PWA in Chrome. In dev, the profiler
   adds cookies to the cached pages; flush the dev cache with
   `curl -X PURGE localhost:2019/souin-api/souin/flush` in the php container.
8. **Polish (1 day):** `DocLink` Popovers on each screen, README with GIFs, `CLAUDE.md` for
   coding agents (points to `vendor/bin/phemc docs cheatsheet` and the phem MCP server),
   deployment.

Add `phem:prefetch="mount"` to the task links and to the main
navigation.

## 10. Demo script (5 minutes)

1. Open the public page. Show that it is fast and that it is a cache hit (`Cache-Status` header).
2. Sign in with the OTP. Put two browsers side by side.
3. Drag a card in browser A. It moves in browser B, and B shows a toast.
4. Open a card. Show that the URL changes, then reload, and the page renders in full. Pick an
   assignee with the server Combobox, and see the inline validation errors.
5. Filter the board, copy the URL, and open it in a new tab.
6. Archive a card, then press "Undo" in the toast.
7. Show the source of `TaskCard.phem`: logic and markup in one file, with no JS.
8. Install the PWA, go offline, and see the offline page.

## 11. Tests and CI

- **Component tests:** `TaskCard` (render and complete), `BoardFilters` (`#[Url]` values),
  `Board::move` (bad details are ignored, a viewer is refused).
- **Playwright:** drag-and-drop with the keyboard, two contexts for real time, the modal and the
  URL, the offline page.
- **CI** (GitHub Actions): `vendor/bin/phemc check src`, PHPUnit, Playwright in the FrankenPHP
  image. Install `phem/phem` from Packagist only.
- After each phem release: `composer update phem/phem`, then run the CI.

*State:* started. `make test` runs the e2e tests (`tests/E2e/`) with Playwright PHP and
`playwright-php/playwright-symfony`, in the `e2e` image (the dev image with Node.js and
Chromium). The kernel in the PHPUnit process handles the requests of the browser, so there is
no web server and no Mercure hub: `Phem\Test\BrowserHub` gives the pushes to the pages. The
first tests: sign in, a wrong password, a guest on a private page, the board, the task modal,
an edit that shows up in the browser of another member, and a viewer who sees a task as read
only.

## 12. Open questions

- **Hosting:** for example `demo.phem.dev`, with a reset each night.
- **Sign-in for visitors:** use one-click demo users instead of real sign-up, so the OTP step
  needs a known secret.
- **Scope:** do all 8 milestones, or stop after milestone 5 for a first public version.
