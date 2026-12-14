# Tasks, the demo app of Phem

Tasks is a task board for small teams. It is a Symfony app, and its pages are
[Phem](https://phem.dev/) components: `.phem` files with PHP and markup, with no hand-written
JavaScript. The app shows drag and drop, real-time updates, forms, a cached public page and a
PWA.

## Start the app

You need Docker and `make`. PHP and Composer run in the containers.

```bash
make start
```

`make start` builds the image, installs the dependencies, starts the services, creates the
schema and loads the demo data. Open <http://localhost:8000>. To use another port, run
`HTTP_PORT=8080 make start`.

After the first time, start the services with `make up` and stop them with `make down`.
`make start` empties the database and loads the demo data again.

## Sign in

The sign-in page has a button for each demo user. The password of each user is `phem-demo`.
Sam also enters a code of an authenticator app. In the demo, the page shows the code.

To see the real-time updates, sign in as a second user in another browser or in a private
window.
