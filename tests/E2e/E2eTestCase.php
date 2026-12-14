<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Board\TaskMover;
use App\Entity\Column;
use App\Repository\{ProjectRepository, TaskRepository, UserRepository};
use Phem\DependencyInjection\TestPublisherPass;
use Phem\Stream\MemoryPublisher;
use Phem\Test\BrowserHub;
use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;
use Playwright\Symfony\Client\PlaywrightKernelClient;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Process\Process;

/**
 * A test in a real browser. visit() opens a page in the first browser, and visitInNewBrowser()
 * opens a page in another browser (its own cookies), as another user. bin/e2e loads the data of
 * AppFixtures before the run.
 *
 * There is no Mercure hub: BrowserHub keeps the pushes of the app, and deliver() gives them to
 * the pages after a step that can push.
 *
 * The kernel of the test gets the requests of a page, not the requests of a service worker:
 * visitOnServer() opens a page on a server of the app, for a test that needs the worker.
 *
 * When a test fails, each page goes to var/e2e-failures/: a screenshot and the HTML of the DOM.
 */
abstract class E2eTestCase extends PlaywrightTestCase
{
    /**
     * Chromium gives no bytes of a file to an intercepted request, so the kernel gets each file of
     * an upload empty: the page sends the form as bytes.
     *
     * @see https://github.com/playwright-php/playwright-symfony/issues/70
     */
    private const string UPLOAD_SCRIPT = <<<'JS'
        (() => {
            const send = XMLHttpRequest.prototype.send
            XMLHttpRequest.prototype.send = function (body) {
                if (!(body instanceof FormData)) return send.call(this, body)

                const form = new Response(body)
                this.setRequestHeader('Content-Type', form.headers.get('Content-Type'))
                form.arrayBuffer().then((bytes) => send.call(this, bytes))
            }
        })()
        JS;

    /** @var list<PageInterface> */
    private array $pages = [];
    /** @var \WeakMap<PlaywrightKernelClient, true> the clients with the fake EventSource of the hub */
    private \WeakMap $hubbed;
    private ?BrowserHub $hub = null;
    private ?Process $server = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hubbed = new \WeakMap();
    }

    /** Opens the page in the first browser, signed in as the user of the email when one is given. */
    protected function visit(string $path, ?string $as = null): PageInterface
    {
        return $this->open(static::getPlaywrightClient(), $path, $as);
    }

    /** Opens the page in a new browser, with its own cookies. */
    protected function visitInNewBrowser(string $path, ?string $as = null): PageInterface
    {
        return $this->open(static::createPlaywrightClient(), $path, $as);
    }

    /**
     * Opens the page in a new browser that sends its requests to a server of the app, with no
     * sign-in. The server runs in the test environment, at the address that the other tests give
     * to the kernel, and it stops at the end of the test.
     */
    protected function visitOnServer(string $path): PageInterface
    {
        $client = static::createPlaywrightClient();
        $client->setInterceptedHosts([]);
        $this->server ??= $this->serve($client->getBaseUrl());

        return $this->pages[] = $client->visit($path);
    }

    /** Gives the pushes of the app to the pages, and waits until each page rendered them. */
    protected function deliver(PageInterface ...$pages): void
    {
        foreach ($pages as $page) {
            $page->evaluate($this->hub()->deliverScript());
            $page->waitForSelector('[data-controller~="phem"]:not([data-phem-push-pending])');
        }
    }

    /**
     * Keeps the events of the page in the browser until releaseEvents(): the page looks as it
     * does while the server is slow to answer.
     */
    protected function holdEvents(PageInterface $page): void
    {
        $page->evaluate(<<<'JS'
            () => {
                const send = window.fetch
                const held = []
                window.fetch = (url, options) => 'POST' === options?.method ? new Promise((resolve) => held.push(resolve)).then(() => send(url, options)) : send(url, options)
                window.releaseEvents = () => {
                    window.fetch = send
                    held.forEach((resolve) => resolve())
                }
            }
            JS);
    }

    protected function releaseEvents(PageInterface $page): void
    {
        $page->evaluate('() => window.releaseEvents()');
    }

    /** The dialog of a page that a phem:modal link opened, such as a task over the board. */
    protected function modal(PageInterface $page): LocatorInterface
    {
        return $page->locator('dialog[data-phem-modal-route]');
    }

    /** Presses a shortcut key the way a user does, with the focus on the page. */
    protected function shortcut(PageInterface $page, string $key): void
    {
        $page->locator('body')->press($key);
    }

    /**
     * Moves a task to the end of a column on the server, as the user of the email: a change of
     * another member that the page does not know about.
     */
    protected function move(string $key, string $column, string $by): void
    {
        [$project, $number] = explode('-', $key);

        $container = static::getContainer();
        $project = $container->get(ProjectRepository::class)->findOneBy(['key' => $project]);
        $task = $container->get(TaskRepository::class)->getByNumber($project, (int) $number);
        $to = array_values(array_filter($project->getColumns(), static fn (Column $c): bool => $column === $c->getName()))[0];

        $container->get(TaskMover::class)->moveToEnd($task, $to, $container->get(UserRepository::class)->findOneByEmail($by));
    }

    /** A request without the browser: its headers are the headers that the HTTP cache reads. */
    protected function get(string $path): Response
    {
        return static::getContainer()->get('kernel')->handle(Request::create($path));
    }

    /** The text of an element, with each run of white space as one space. */
    protected function text(LocatorInterface $locator): string
    {
        return $locator->evaluate('(el) => el.textContent.replace(/\\s+/g, " ").trim()');
    }

    protected function tearDown(): void
    {
        // Before the parent closes the pages.
        if ($this->status()->isFailure() || $this->status()->isError()) {
            $this->savePages();
        }

        $this->pages = [];
        $this->hub = null;

        parent::tearDown();

        // After the parent closes the pages: a page with a service worker still uses the server.
        $this->server?->stop();
        $this->server = null;
    }

    private function open(PlaywrightKernelClient $client, string $path, ?string $as): PageInterface
    {
        if (null !== $as) {
            $user = static::getContainer()->get(UserRepository::class)->findOneByEmail($as)
                ?? throw new \LogicException(\sprintf('The user "%s" is not in AppFixtures.', $as));
            $client->loginUser($user);
        }

        if (!isset($this->hubbed[$client])) {
            $client->context()?->addInitScript(BrowserHub::initScript());
            $client->context()?->addInitScript(self::UPLOAD_SCRIPT);
            $this->hubbed[$client] = true;
        }

        // The hub keeps the pushes from the first page on.
        $this->hub();
        $page = $client->visit($path);

        if (!\in_array($page, $this->pages, true)) {
            $this->pages[] = $page;
        }

        return $page;
    }

    private function serve(string $baseUrl): Process
    {
        ['host' => $host, 'port' => $port] = parse_url($baseUrl);

        $server = new Process(['frankenphp', 'php-server', '--listen', $host.':'.$port, '--root', 'public'], \dirname(__DIR__, 2), ['APP_ENV' => 'test']);
        $server->start();

        while (false === $socket = @fsockopen($host, $port)) {
            if (!$server->isRunning()) {
                throw new \RuntimeException('The server of the app did not start: '.$server->getErrorOutput());
            }

            usleep(50_000);
        }
        fclose($socket);

        return $server;
    }

    private function hub(): BrowserHub
    {
        if (null === $this->hub) {
            // In the tests (framework.test), phem sends the pushes to memory.
            $publisher = static::getContainer()->get(TestPublisherPass::ID);
            \assert($publisher instanceof MemoryPublisher);
            $this->hub = new BrowserHub($publisher);
        }

        return $this->hub;
    }

    private function savePages(): void
    {
        $dir = \dirname(__DIR__, 2).'/var/e2e-failures';
        if (!is_dir($dir)) {
            mkdir($dir, 0o777, true);
        }

        foreach ($this->pages as $i => $page) {
            $name = \sprintf('%s/%s-%s-%d', $dir, (new \ReflectionClass($this))->getShortName(), $this->name(), $i);

            // Each file on its own: the HTML can help when the screenshot fails.
            try {
                file_put_contents($name.'.html', $page->content());
            } catch (\Throwable) {
                // The page is closed: nothing to save.
            }

            try {
                $page->screenshot($name.'.png', ['fullPage' => true]);
            } catch (\Throwable) {
                // The page is closed, or it is too large for a screenshot.
            }
        }
    }
}
