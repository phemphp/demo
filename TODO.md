# TODO

- possible bug: check http://localhost:8000/projects and mouse hover the menu item, you will see that there is a focus (keyboard) effect visible even when I navigate with the mouse only. This also happen with toggle components. Fix that so only the keyboard arrows and tab can show that. Asses whether it's a Phem issue or here. Try on phem.dev/ui to confirm.

- Remove migrations from this repo and use doctrine:schema:* commands to get the DB ready. Create a make command so it's easier for people to get the demo app ready. Just one command is enough.

## Blocked by a Phem issue

- Get the user as an argument of `mount()`, with `#[CurrentUser] User $user`, and remove the `App\Security\CurrentUser` service (`ProjectsPage`, `Board`, `CommentFeed`, `TwoFactorPage`). https://github.com/phemphp/phem/issues/16
- Remove the read of the `X-Phem-Modal` header in `TaskPage::mount()`. https://github.com/phemphp/phem/issues/17
- Map the detail of `Board::drop()` and `Board::undo()` to an object, in place of the checks of each value of `$e->detail`. https://github.com/phemphp/phem/issues/18
- Use `#[MapUploadedFile]` in `TaskPage::upload()` and remove `AttachmentStore::uploaded()`. https://github.com/phemphp/phem/issues/19
- Test the `#[IsGranted]` of each handler with `mount()`: a viewer cannot add a task, post a comment, save a task or add a file. Today `mount()` cannot sign a user in. https://github.com/phemphp/phem/issues/24

## Not started

- `App\Board\ActivityLog` imports `App\Ui\Activity\ActivityFeed` and `Phem\Stream\Streams`. Split the record of an activity and the push to the feed, so that `src/Board/` does not depend on `src/Ui/`.
- The validation rules are in two places: the constraints of the components, and the checks in the handlers and the services (for example `ProjectCreator::hasKey()` in `NewProject::create()`). Keep each rule in one place, with `UniqueEntity` for the key of a project.
- Some handlers use `#[Transactional]`, and other handlers call services that flush on their own. Use one way for all the handlers.
