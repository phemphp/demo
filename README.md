# Tasks, the demo app of Phem

Tasks is a task board for small teams. It is a Symfony app, and its pages are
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

## Take the 5-minute tour

Sign in as Mo in one window, and as Ana in a private window. Open the Phem Demo board in both
windows, side by side. The `?` button of each page links the Phem docs of what the page does.

1. **Real time.** As Mo, drag a card to another column. The board of Ana moves the card, and a
   toast says who moved it.

   ![Mo drags a card, and the board of Ana moves it](docs/real-time.gif)

2. **A change before the server answers.** Press `C`, type a title and press Enter. The card
   shows at once. Open the menu of the card and archive it, then click Undo in the toast.

   ![A new task from the C key, then an archive with undo](docs/quick-add.gif)

3. **A page in a modal.** Click the title of a card. The task opens in a modal, and the URL is
   the URL of the task: a reload shows the same task as a full page.
4. **A form that the server checks while you type.** Clear the title of the task: the error
   shows with no submit. Add an item to the checklist and save the task.

   ![The task form, with an error while the user types and a checklist](docs/task-form.gif)

5. **Comments and files.** In the Comments tab, write a comment as Mo: Ana sees the comment in
   the same task. In the Files tab, pick an image: the form shows the image before the upload.
6. **Filters in the URL.** Press `/` and search, or click Mine. The URL keeps the filters, so a
   shared link opens the same view.
7. **Roles.** As Ana, open the Website board: Ana is a viewer there, and the board is read only.
8. **Activity and insights.** Open Activity and Insights in the menu. Move a card in the other
   window: the activity shows the move at the top, and the meters follow.
9. **A cached public page.** Sign out and open <http://localhost:8000/>: the home page lists the
   public boards. A shared HTTP cache serves them, and a change of the project purges them.
10. **A second step at sign-in.** Sign in as Sam: the page asks for the code of an authenticator
    app, and the demo shows the code.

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
| `etc/docker/` | The Docker images and the services, for dev and for prod |
| `docs/` | The GIFs of this file |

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

## Deploy the app

The prod image has the code, the dependencies and the production build of Phem. It runs
FrankenPHP in worker mode, with the Mercure hub and the HTTP cache. You need a server with
Docker, and a domain name that points to the server. Caddy gets the HTTPS certificate of the
domain name, so the ports 80 and 443 must be open.

1. On the server, write the values in `.env.prod.local`. Git ignores this file.

   ```bash
   SERVER_NAME=tasks.example.com
   TRUSTED_HOSTS='^tasks\.example\.com$'
   APP_SECRET=                  # openssl rand -hex 32
   MERCURE_SUBSCRIBER_JWT_KEY=  # openssl rand -hex 32
   POSTGRES_PASSWORD=           # openssl rand -hex 16
   ```

   Keep the same `APP_SECRET` from one deploy to the next: Phem signs the state of the pages
   with it, and a new secret makes each open page reload.

2. Build the image and start the services:

   ```bash
   docker compose -p phem-demo-prod -f etc/docker/compose.prod.yaml --env-file .env.prod.local up -d --build
   ```

   The first start creates the schema and loads the demo data. Run the same command again to
   deploy a new version.

To get the demo data back, load the fixtures again. This empties the database:

```bash
docker compose -p phem-demo-prod -f etc/docker/compose.prod.yaml --env-file .env.prod.local \
    exec php bin/console doctrine:fixtures:load --no-interaction
```

The app has no migrations. When a new version changes an entity, run
`bin/console doctrine:schema:update --force` in the `php` service before you load the fixtures.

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
