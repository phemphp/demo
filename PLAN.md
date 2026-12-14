# Plan: what remains for the Tasks demo

Milestones 1 to 8 are done: the sign-in with the OTP step, the board with drag and drop and
real time, the task modal, the comments, the activity, the filters, the insights, the settings,
the cached public page, the PWA and the prod image. The git history has the full plan and the
state of each milestone. This file lists only the work that remains.

The app runs on `phem/phem:^0.25`. A minor version of phem can break the public API. After
each phem release, require the new version, read the **Breaking** entries of
`vendor/phem/phem/CHANGELOG.md`, then run `make check` and `make test`.

## 1. Pages and features

- **Prefetch of the task links:** the main navigation has `phem:prefetch="mount"`. The task links
  do not: with phem 0.25, a `phem:modal` link does not show a prefetched page, because the modal
  fetches the page again with `X-Phem-Modal`. Add it to the task links when phem uses the
  prefetched page for a modal.
- **ScrollArea:** no screen shows the ScrollArea component of the first plan yet.
- **Drawer:** the task modal on a phone is the `<dialog>` of `phem:modal` as a bottom sheet, not
  a Base UI Drawer.

## 2. Open questions

- **Hosting:** for example `demo.phem.dev`, with a reset of the data each night. The prod image
  and `etc/docker/compose.prod.yaml` are ready. The server and the job of the reset remain.
