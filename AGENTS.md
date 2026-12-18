# AGENTS.md

This is a Symfony application. `composer.json` gives the versions of Symfony and
PHP. `symfony.lock` lists the recipes that ran. Check both before you assume
that a package is installed.

## Installing packages

Before writing infrastructure code or adding a third-party library, check
whether a Symfony component does the job: Lock, Cache, HttpClient, Mailer,
Messenger, Scheduler, RateLimiter, Workflow... Usually there is one, and
`composer require` installs it.

## Configuration

- Since Symfony 8.2, each component is configured at its own root key:
  `messenger:`, `cache:`, `mailer:`, `validation:`... not under `framework:` as
  in older versions.
- `config/reference.php` describes every option of the installed bundles, and
  `config/schema.json` is their JSON schema, which editors use and `lint:yaml`
  checks when `opis/json-schema` is installed. Both are regenerated when the
  container is rebuilt in debug mode. Read them instead of guessing an option.
- Prefer attributes to configuration files: `#[Route]`, `#[IsGranted]`,
  `#[AsCommand]`, `#[AsEventListener]`, `#[AsMessageHandler]`, `#[Autowire]`,
  `#[Target]`... Services are autowired and autoconfigured, so a service
  definition in YAML is the last resort.
- Map request data with `#[MapRequestPayload]` and `#[MapQueryString]` on the
  arguments of an action. These attributes deserialize and validate the data,
  unlike `json_decode()`.
- `.env` is committed and contains default values only. Secrets go in
  `.env.local`, which is ignored by git, or in the vault
  (`bin/console secrets:set`).

## Running the app

- Everything runs in the `php` container (`etc/docker/compose.yaml`): the app
  in FrankenPHP with the Mercure hub (http://localhost:8000). `make up` starts
  the container, and `make logs` follows the logs.
- The entrypoint of the `php` container
  (`etc/docker/frankenphp/dev-entrypoint.sh`) also starts the Tailwind watcher
  and `phemc watch`, which compiles the `.phem` files again when you save them.
- The database is a SQLite file: `var/data_dev.db`, and `var/data_test.db` for
  the tests. `make seed` creates the schema and loads the demo data.
- After a change of a `.php` file, a compiled `.phem` file or the CSS,
  FrankenPHP updates the open pages (`hot_reload` in
  `etc/docker/frankenphp/Caddyfile`).
- Run PHP, Composer and the console in the `php` container, never on the host:
  `make console c="debug:router"`, `make composer c="require foo/bar"`, or
  `docker compose exec php <command>`. The compose files are not in the project
  root: `.env` sets `COMPOSE_FILE` and `COMPOSE_PROJECT_NAME`, so run
  `docker compose` from the project root.
- FrankenPHP runs the app in worker mode: the kernel and the services stay in
  memory between requests. The workers start again when a file changes in
  `src/`, `config/`, `vendor/` or `var/phem/` (the `watch` lines of
  `etc/docker/frankenphp/Caddyfile`). A service that keeps the data of a request
  must implement `ResetInterface`.
- There's no need to clear the cache in dev: the kernel rebuilds what changed.
- When something fails, read `var/log/dev.log` and the profiler (`/_profiler`
  lists the last requests) before changing code.
- Makers (`bin/console make:*`) ask for missing arguments, and a
  non-interactive shell then waits forever. Pass all the arguments, with
  `--no-interaction`.

## Phem

The pages and the components are `.phem` files in `src/Ui/`: PHP with markup literals, which
`phemc` compiles to PHP and Twig. `phemc` has the docs of the installed version of Phem and the
components of the installed packages. Read them before you write `.phem` code, because the
syntax and the components change between versions:

- `vendor/bin/phemc docs cheatsheet`: the syntax and the rules that are easy to break, on one
  page. `vendor/bin/phemc docs --toc` lists the keys of the other docs;
- `vendor/bin/phemc search "<task>"`: the docs, the components and the examples for a task.
  Read the best results with `phemc docs <key>`, `phemc components <name>` or
  `phemc examples <key>`;
- `vendor/bin/phemc components <name>`: the props and the parts of a component. Start from the
  closest example, and use only these props and parts;
- `vendor/bin/phemc check <file>`: the errors of a `.phem` file. Run it after each change and
  correct all the errors. `make check` checks all the files.

Run `phemc` in the `php` container, as the other commands:
`docker compose exec php vendor/bin/phemc docs cheatsheet`.

`phemc mcp` is an MCP server that gives the same texts as tools: `phem_search`, `phem_doc`,
`phem_components`, `phem_component`, `phem_examples` and `phem_check`. Its command is
`docker compose exec -T php vendor/bin/phemc mcp`, from the project root, with the services
started. `phemc docs mcp-server` shows the config file of each agent.

## Tests

`symfony/test-pack` provides PHPUnit: run `make test`. Extend
`WebTestCase` to test HTTP requests and `KernelTestCase` to test services. These
helpers replace a lot of setup code:

- `$client->loginUser($user)` instead of submitting a login form;
- `MessengerAssertionsTrait`: a message sent to an async transport isn't handled
  during a test. Call `consumeQueuedMessages()` and check what the handler did,
  such as the email it sent, or the handler stays untested;
- `#[UseRecord]` to record HTTP exchanges once and replay them, instead of
  calling real APIs;
- `ClockSensitiveTrait::mockTime()` to control the time.

The e2e tests are in `tests/E2e/`: they run in Chromium with Playwright PHP and
its Symfony bundle, in the `e2e` container and the `var/data_test.db` database,
with the data of `AppFixtures` (`bin/e2e`). Extend `E2eTestCase`:

- `visit($path, as: $email)` signs the user in and opens the page;
  `visitInNewBrowser()` opens a second browser, as another user;
- there is no Mercure hub: after a step that pushes, call `deliver($page, ...)`
  to give the pushes to the pages (`Phem\Test\BrowserHub`);
- the kernel does not get the requests of a service worker: `visitOnServer($path)`
  opens the page on a server of the app, for a test that needs the worker;
- wait with `expect()`, never with a fixed sleep. A failed test saves a
  screenshot and the HTML of each page in `var/e2e-failures/`.

The component tests are in `tests/Ui/`: they render a component or a page with
no browser (`Phem\Test\InteractsWithPhem`), in the same run and the same
database as the e2e tests:

- `mount(QuickAdd::class, $props, user: $user)` renders one component as the
  user, and `visit($path, user: $user)` loads a page through the kernel;
- under `mount()`, a handler that saves data fails, because the entities of the
  props are detached after the first event. Test such a handler with `visit()`;
- restore the data that a test changes: the other tests need the data of
  `AppFixtures`.

## Writing

These rules apply to comments, commit messages, docs and anything written for
the team:

- Write plain, factual English, because many readers aren't native speakers.
  Write one idea per sentence and use verbs in their everyday sense. Repeat the
  noun instead of using a pronoun that makes the reader look back.
- State facts, not how good they are. Avoid words like "robust", "seamless",
  "powerful" or "simply", exclamation marks and emoji.
- Start with what changes for the reader, then explain why. Don't repeat what
  the code or the diff already shows.
- Use commas, colons and parentheses, not em-dashes.
- A commit message says what changed in one line, plus a sentence or two when
  the reason isn't obvious.

## Code

- Write a comment only for what the code can't say, such as a reason, a
  reference to a spec or a non-obvious constraint. Don't narrate the code.
- Don't write a comment above a class, an interface, a trait, an enum or a
  component function. A docblock there holds type tags only, such as `@extends`
  or `@param`.
- Don't set an option to its default value. `config/reference.php` shows the
  defaults.
- Fix a bug by writing a test that reproduces it first.
- Keep the diff to what the task needs: no unrelated renames, reformatting or
  refactoring.

## Git

- Commit on `main`. Never create a branch for a change: this is a demo app.

## When a package gets in the way

These rules apply to bugs, missing features, slow code paths and APIs that make
the app write boilerplate, in Symfony or in any other package:

- Before you write a workaround, check that the problem is real. Reproduce it in
  a few lines, compare the installed version with the latest release, and
  search the issues and pull requests of the project.
- For a performance issue, measure it first, with the profiler or a benchmark,
  and keep the numbers.
- Keep the workaround small. Link the workaround to the upstream issue or pull
  request in a comment, so that it can be removed after the fix is released.
- Offer to report it upstream. Draft the issue with the reproduction or the
  numbers, or a pull request with a test when the fix is clear. Ask before
  posting anything, since it is published under the name of the person you
  work for.
- Report security issues privately, as the security policy of the project says,
  never in a public issue. For Symfony, see
  https://symfony.com/doc/current/contributing/code/security.html.

## Look it up

Symfony's APIs change between versions, and what you remember may be outdated.
The application can tell what exists:

- `bin/console debug:autowiring <keyword>`: the services you can type-hint;
- `bin/console debug:autoconfiguration <keyword>`: the attributes and interfaces
  that make a class a command, a listener, a voter, a message handler...;
- `bin/console debug:config <root key>`: the configuration as resolved;
- `bin/console debug:router`, `debug:container --env-vars`, `debug:messenger`,
  `debug:event-dispatcher`...;
- `bin/console lint:container`, `lint:yaml config/`, `lint:twig templates/`: to
  catch errors before running;
- `vendor/symfony/<package>/CHANGELOG.md`: what each version added, deprecated
  or removed. Read the sections of the recent versions before you use a
  component;
- the source and the docblocks in `vendor/`;
- https://symfony.com/doc/current/, switched to the version of `composer.json`
  when it differs.
