# TODO

## Blocked by a Phem issue

- Test the handlers that save data with `mount()`: a member adds a task, posts a comment and saves a task (`tests/Ui/HandlerAccessTest.php` sends an input that is not valid, so the handlers save nothing). Today the reset of the services before each event clears the entity manager, so the entities of the props are detached and the flush fails. Reported: https://github.com/phemphp/phem/issues/37.
