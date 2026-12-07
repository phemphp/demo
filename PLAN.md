# Plan: what remains for the Tasks Manager demo

Milestones 1 to 7 are done: the sign-in with the OTP step, the board with drag and drop and
real time, the task modal, the comments, the activity, the filters, the insights, the settings,
the cached public page and the PWA. The git history has the full plan and the state of each
milestone. This file lists only the work that remains.

The app runs on `phem/phem:^0.21`. A minor version of phem can break the public API. After
each phem release, require the new version, read the **Breaking** entries of
`vendor/phem/phem/CHANGELOG.md`, then run `make check` and `make test`.

## 1. Pages and features

| Item | What remains |
| --- | --- |
| Prefetch | Add `phem:prefetch="mount"` to the task links and to the main navigation. |
| Optimistic updates | The `optimistic` controller is enabled in `assets/controllers.json`, but no screen uses it. The plan had it on the board. |
| `DocLink` | A "How this works" Popover on each screen, which links to the Phem doc of the features of the screen. Now only the Help menu links to the docs. |

No screen shows these components of the first plan yet: NavigationMenu, Toolbar, ScrollArea,
PreviewCard (the activity page), Checkbox, Popover (`DocLink`), and ToggleGroup in the app (only
the home page has one). The task modal on a phone is the `<dialog>` of `phem:modal` as a bottom
sheet, not a Base UI Drawer.

## 2. Polish (milestone 8)

- **README:** add the 5-minute demo script and GIFs. The README has the steps to start the
  app, the demo users, the commands and the layout of the code.
- **`AGENTS.md`:** add the Phem pointers for coding agents: `vendor/bin/phemc docs cheatsheet`,
  `vendor/bin/phemc check` and the phem MCP server.
- **Deployment:** there is only a dev image. Add a prod image and the deployment.

## 3. Tests

`make test` runs the e2e tests (`tests/E2e/`) and the unit test of `Totp`. The CI
(`.github/workflows/ci.yaml`) runs `phemc check` and these tests on each pull request and on each
push to `main`. These parts remain:

- **Component tests:** `TaskCard` (render and archive), the `#[Url]` filters of `BoardPage`,
  and `Board::move` (bad details are ignored, a viewer is refused).
- **E2e tests:** drag and drop with the keyboard, and the offline page when the browser is
  offline (`PwaTest` loads `/offline` online).

## 4. Open questions

- **Hosting:** for example `demo.phem.dev`, with a reset of the data each night.
