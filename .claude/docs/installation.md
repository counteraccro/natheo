# Installation

### Installed flag
`NATHEO_INSTALLED` (parameter `app.installed`) says whether the site is installed: `0` in `.env`, `1` in `.env.test`, written to `.env.local` by the last step of the web installation and by `natheo:install`. `InstallationListener` (before the firewall, no database read) redirects every page to `/{locale}/installation` and answers 503 under `/api/` while it is `0`; once it is `1`, the page and the operations are 404, except `GET /installation/worker`. The advanced option « Repartir de zéro » drops the database then writes `0`.

### API
Resource `App\Api\V2\Resource\Installation\Installation`, logic in `src/Service/Api/Installation/`, anonymous operations:
- `GET /installation`: server checks (`InstallationRequirements`) and state. `undeclared` means the configured database already has a founder without the flag, and the installation is refused.
- `POST /installation/{database,site,account}_check`: validate a form, write nothing. The database check opens a temporary connection (`DatabaseInspector`) and is rate limited by IP.
- `POST /installation/steps/{configuration,schema,data,demo,finish}`: one request per step, in this order (`InstallationStep::requires()`), each can be replayed. `configuration` writes `.env.local` and returns the token that the next steps send in `X-Installation-Token`. `InstallationLock` keeps its hash, the chosen database and the finished steps in `var/installation.lock`; deleting this file by hand drops an abandoned installation.
- A failed step logs its cause and returns a translated message without server details.

`EnvFile` is the only class writing environment files, always `.env.local`. Symfony reads these variables at each request, so no cache is cleared.

### Page
Entry `assets/install.ts`, components in `assets/vue/Components/Install/`, state in `assets/vue/Composables/Install/` (`useInstallation` for the journey, `useInstallContext` for the language and the API client). The bootstrap (`InstallationPageService`) carries the texts of the three languages, so the language changes without losing the form. Texts in the `installation` domain, components from `@ui`.

### Worker state
`WorkerHeartbeatListener` records a sign of life of `messenger:consume async` once a minute in `worker_heartbeat`; `WorkerStatus` turns it into `active`, `stopped` (nothing for 5 minutes) or `never_started`, shown on the last screen and in the Informations screen. The command is recommended, not required.

### Tasks during visits
When the worker is not active, `VisitTasks` (`src/Service/Global/BackgroundTask/`) processes the `async` queue after a visit: 10 tasks or 20 seconds at most, one run every 30 seconds (sooner when the request has just queued a task), and the purges once a day. Parameter `app.visit_tasks.enabled`, `false` in tests.
- `VisitTasksListener` runs it on `kernel.terminate` when the server can close the response first (`ResponseCloser`, PHP-FPM and LiteSpeed). Elsewhere (PHP-CGI, Apache module) the response carries `X-Background-Tasks` and `ApiClient` sends `POST /api/v2/background_task_runs`; a front without `ApiClient` must send it itself.
- `VisitTasksState` holds the lock and the state in `var/visit_tasks.json`. A message found there at the next run was cut by the server: it goes to the `failed` queue without a new try.
- `VisitTasksDispatcher` keeps the worker heartbeat out of these runs.

`BackgroundTaskListener` records each queued message and each purge in `background_task`, shown in « Tâches en arrière-plan » (`/admin/{locale}/logs/tasks`). Only the subject of an email is kept, not its recipient; email addresses quoted by an error are masked. A known failure throws `BackgroundTaskException` with a `BackgroundTaskError`, stored by its value and translated when read; other messages are stored as they are.

### Tests
`NotInstalledTrait` starts a PHPUnit test on a site that is not installed, its files in `var/installation_test`. The Playwright journey (`tests/e2e/installation.spec.ts`, project `installation`) runs on a second PHP server with `NATHEO_INSTALLED=0` and simulates the whole API. An unexpected call is aborted.
