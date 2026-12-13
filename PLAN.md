# Plan: what remains for the Tasks demo

Milestones 1 to 8 are done: the sign-in with the OTP step, the board with drag and drop and
real time, the task modal, the comments, the activity, the filters, the insights, the settings,
the cached public page, the PWA, the demo tour of the README and the prod image. The git history
has the full plan and the state of each milestone. This file lists only the work that remains.

The app runs on `phem/phem:^0.25`. A minor version of phem can break the public API. After
each phem release, require the new version, read the **Breaking** entries of
`vendor/phem/phem/CHANGELOG.md`, then run `make check` and `make test`.

## 1. Pages and features

| Item | What remains |
| --- | --- |
| Prefetch of the task links | The main navigation has `phem:prefetch="mount"`. The task links do not: with phem 0.23, a `phem:modal` link does not show a prefetched page, because the modal fetches the page again with `X-Phem-Modal`. Add it to the task links when phem uses the prefetched page for a modal. |

No screen shows the ScrollArea component of the first plan yet. The task modal on a phone is the
`<dialog>` of `phem:modal` as a bottom sheet, not a Base UI Drawer.

## 2. Tests

`make test` runs the e2e tests (`tests/E2e/`), the component tests (`tests/Ui/`) and the unit
tests (`tests/Security/`). The CI (`.github/workflows/ci.yaml`) runs `phemc check` and these
tests on each pull request and on each push to `main`. These parts remain:

- **Component tests:** `TaskCard` (render and archive) and the `#[Url]` filters of `BoardPage`.
- **E2e tests:** drag and drop with the keyboard, and the offline page when the browser is
  offline (`PwaTest` loads `/offline` online).

## 3. Open questions

- **Hosting:** for example `demo.phem.dev`, with a reset of the data each night. The prod image
  and `etc/docker/compose.prod.yaml` are ready (see "Deploy the app" in `README.md`). The server
  and the job of the reset remain.
