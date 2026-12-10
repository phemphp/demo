# Tasks Manager, the demo app of Phem

Tasks Manager is a task board for small teams. It is a Symfony app, and its pages are
[Phem](https://phem.dev/) components: `.phem` files with PHP and markup, with no hand-written
JavaScript. The app shows drag and drop, real-time updates, forms, a cached public page and a
PWA.

## Start the app

You need Docker and `make`. PHP, Composer and Node.js run in the containers.

```bash
make install
```

`make install` builds the image, installs the dependencies, starts the services, creates the
schema and loads the demo data. Open <http://localhost:8000>. To use another port, run
`HTTP_PORT=8080 make install`.

After the first time, start the services with `make up`. `make install` and `make seed` empty
the database: run `make seed` to get the demo data back.

## Sign in

The sign-in page has a button for each demo user. The password of each user is `phem-demo`.

| User | Email | Phem Demo (`PHEM`) | Website (`WEB`) |
| --- | --- | --- | --- |
| Ana Novak | `ana@example.com` | admin | viewer |
| Mo Haddad | `mo@example.com` | member | member |
| Sam Rivera | `sam@example.com` | member | admin |

Sam also enters a code of an authenticator app. In the demo, the page shows the code.

To see the real-time updates, sign in as a second user in another browser or in a private
window.

## Commands

| Command | What it does |
| --- | --- |
| `make install` | Start the services, create the schema and load the demo data |
| `make up` | Start the services |
| `make down` | Stop the services |
| `make logs` | Follow the logs of the services |
| `make sh` | Open a shell in the app container |
| `make console c="debug:router"` | Run a Symfony console command |
| `make composer c="require foo/bar"` | Run Composer |
| `make seed` | Create the schema and load the demo data |
| `make check` | Check the `.phem` files |
| `make test` | Run the tests |

Run PHP, Composer and the console in the containers, not on the host.

## Find the code

| Path | Content |
| --- | --- |
| `src/Ui/` | The pages and the components (`.phem` files), one folder for each area |
| `src/Board/` | The services that change and read the boards |
| `src/Entity/`, `src/Repository/` | The Doctrine entities and their repositories |
| `src/Security/` | The voters, the sign-in limiter and the sign-out notice |
| `src/DataFixtures/AppFixtures.php` | The demo data |
| `assets/styles/app.css` | The design system, on Tailwind CSS v4 |
| `config/packages/phem.yaml` | The Phem configuration |
| `tests/E2e/` | The tests in a real browser |
| `tests/Ui/` | The tests of the components, with no browser |
| `etc/docker/` | The Docker image and the services |

## Change a page

1. Edit a `.phem` file in `src/Ui/`. The `phemc` watcher compiles the file, and the `tailwind`
   watcher builds the CSS. Then load the page again.
2. Run `make check`. It reports the errors of the `.phem` files.
3. Run `make test` before you commit.

Read the Phem docs of the installed version in the app container (`make sh`):

```bash
vendor/bin/phemc search "dialog with a form"   # find a doc, a component or an example
vendor/bin/phemc docs cheatsheet               # the syntax on one page
vendor/bin/phemc components Dialog             # the props and the parts of a component
```

## Run the tests

```bash
make test                        # all the tests
make test ARGS="--filter Board"  # the tests whose name has "Board"
```

The tests run in their own container and in their own database. The e2e tests run in Chromium
with Playwright. When an e2e test fails, `var/e2e-failures/` gets a screenshot and the HTML of
each page.

## When something does not work

- Read `var/log/dev.log` and the profiler (<http://localhost:8000/_profiler>).
- The home page and the public boards stay in the HTTP cache for 30 minutes. To see a change of
  their code at once, flush the cache:
  `docker compose exec php curl -X PURGE localhost:2019/souin-api/souin/flush`.
- A service worker needs a real browser such as Chrome. Use one to check the PWA.

## More

- `AGENTS.md` has the rules of the project for the code, the tests and the writing.
- `PLAN.md` lists the work that remains.
- The Phem docs are on <https://phem.dev/>.
