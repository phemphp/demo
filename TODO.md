# TODO

## Blocked by a Phem issue

- Get the user as an argument of `mount()`, with `#[CurrentUser] User $user`, and remove the `App\Security\CurrentUser` service (`ProjectsPage`, `Board`, `CommentFeed`, `TwoFactorPage`). https://github.com/phemphp/phem/issues/16
- Remove the read of the `X-Phem-Modal` header in `TaskPage::mount()`. https://github.com/phemphp/phem/issues/17
- Map the detail of `Board::drop()` and `Board::undo()` to an object, in place of the checks of each value of `$e->detail`. https://github.com/phemphp/phem/issues/18
- Use `#[MapUploadedFile]` in `TaskPage::upload()` and remove `AttachmentStore::uploaded()`. https://github.com/phemphp/phem/issues/19
- Test the `#[IsGranted]` of each handler with `mount()`: a viewer cannot add a task, post a comment, save a task or add a file. Today `mount()` cannot sign a user in. https://github.com/phemphp/phem/issues/24
- The trigger of an app menu shows the focus outline after the pointer leaves the menu, with no click and no key before. Phem gives the focus back to the trigger when a menu that opened on hover closes. https://github.com/phemphp/phem/issues/26
- The switch of the profile page shows the focus outline after a click on the text of its label. Phem gives the focus to the switch with a script. https://github.com/phemphp/phem/issues/27
