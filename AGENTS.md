<!--
  - SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

# AGENTS.md

Guidance for AI coding agents working in this repository.

## What this is

Nextcloud app `user_external` (namespace `OCA\UserExternal`): user backends that authenticate logins against remote services (IMAP, FTP, SMB, SSH, WebDAV, HTTP BasicAuth, XMPP). Passwords are never stored locally. Supports Nextcloud 31–35, PHP 8.1+ (`appinfo/info.xml`, `composer.json`). Admin-facing configuration docs live in `README.md`; there is no separate specification document.

## Commands

The app must live in `<nextcloud-server>/apps/user_external`: `tests/bootstrap.php` requires the server's `lib/base.php` and `tests/autoload.php`, so PHPUnit does not run standalone.

```sh
composer install                 # also installs vendor-bin tools (php-cs-fixer)
composer run lint                # php -l on every file
composer run cs:check            # / cs:fix — Nextcloud coding standard
composer run test:unit           # tests/unit
composer run test:integration    # tests/integration, needs an installed Nextcloud with the app enabled (real DB)
vendor/bin/phpunit -c tests/phpunit.xml --filter testMethodName   # single test

npm ci && npm run build          # Vite production build of src/ into js/
npm run dev | npm run watch
npm run lint
```

## Architecture

**Backends are not registered by the app.** Nextcloud core instantiates them from the `user_backends` key in `config.php` (`class` + positional `arguments`); `lib/AppInfo/Application.php` registers nothing. Each backend class's constructor signature *is* its config format, so reordering or inserting constructor parameters breaks existing installs.

**`lib/Base.php`** extends the private `\OC\User\Backend` and holds all user bookkeeping in the `users_external` table (`uid`, `displayname`, `backend`; migration in `lib/Migration/`). Every query is scoped by `$this->backend`, the string each subclass passes to `parent::__construct()` (usually the host/URL). Changing what a backend passes there orphans existing users' rows.

Each backend subclass (`lib/IMAP.php`, `lib/FTP.php`, …) only implements `checkPassword()`: call `resolveUid()` first (maps an email login to the stored uid, needed since NC 32), authenticate remotely, then `storeUser($uid, $groups)` on success and return the uid. Dependencies (`IDBConnection`, `IUserManager`, `IGroupManager`, `LoggerInterface`) are optional trailing constructor parameters that fall back to `Server::get()`, so config-instantiated backends work while tests inject mocks.

**Admin settings UI** edits that same `user_backends` system config:
- `lib/Settings/Admin.php` provides it as initial state (`backends`); `lib/Controller/ConfigController.php` (`GET`/`PUT /api/v1/backends`, admin-only) reads/writes it via `lib/Service/BackendConfigService.php`.
- Frontend is Vue 3 + `@nextcloud/vue`, entry `src/adminSettings.ts` mounted by `templates/admin.php`. State is local `ref`s in `src/views/AdminSettings.vue` (no store); saving PUTs the whole list.
- `src/backendSpecs.ts` describes each backend's fields; their order must match the PHP constructor's positional arguments, since `argumentsToFields`/`fieldsToArguments` convert by position.
- Adding a backend means updating the PHP class, the `$allowed` class list in `ConfigController::setBackends()`, `BackendClass`/`BACKEND_SPECS` in `src/backendSpecs.ts`, and the README config section.

## Conventions

- **Compiled assets are committed**: `js/user_external-adminSettings.mjs` and its `.license` file. After any change under `src/` or to npm dependencies, run `npm run build` and commit the result; the Node workflow fails if the build output differs from what is committed.
- **Commit messages** follow Conventional Commits (`feat:`, `fix:`, `ci:` …), enforced by `block-unconventional-commits.yml`. PRs use `.github/pull_request_template.md`.
- **Licensing**: the app is `AGPL-3.0-or-later`. New files get an SPDX header (`SPDX-FileCopyrightText: <year> Nextcloud GmbH and Nextcloud contributors` / `SPDX-License-Identifier: AGPL-3.0-or-later`), as in `templates/admin.php`. Files that cannot carry a header (JSON, lock files, images) are annotated in `REUSE.toml`; `reuse lint` must pass. Workflow files synced from `nextcloud/.github` carry their own MIT or CC0 headers; leave those as they are.

## CI

PHPUnit workflows (sqlite/mysql/mariadb/pgsql) check out `nextcloud/server`, put the app under `apps/`, run `occ maintenance:install` + `app:enable`, then `test:unit`, start `php -S localhost:8080`, and run `test:integration`. Mirror that locally to reproduce failures.

## Nextcloud Contribution Policy

All contributions generated or assisted by this agent must fully comply with:

- **[AI Contribution Policy](https://github.com/nextcloud/.github/blob/master/AI_POLICY.md)** - the primary reference for AI-specific rules, covering disclosure, author accountability, communication, security, licensing, code quality, and autonomous agent behavior.
- **[Contribution Guidelines](https://github.com/nextcloud/.github/blob/master/CONTRIBUTING.md)** - covering testing requirements, the Developer Certificate of Origin (DCO), license headers, and translations. These apply in full to all contributions regardless of how they were produced.

### What this agent must always do

- Add an `Assisted-by: AGENT_NAME:MODEL_VERSION` git trailer to every commit containing AI-assisted content.
- Ensure every pull request includes a disclosure of AI tool use in the PR description, and end every AI-drafted issue or comment with a footer such as `Assisted by AGENT_NAME:MODEL_VERSION`.
- Write issues, PR descriptions, and comments for human readers:
  - Lead with what changed and why it matters, in plain and concise sentences.
  - Keep the repository's PR or issue template intact and fill in every section. For a bug report, also state whether the bug was validated and reproduced on a live Nextcloud instance.
  - Put information meant only for agents (plans, prompts, tool logs) into a collapsed `<details>` block.
- Write commit message bodies that explain why the change was made, not how; the diff already shows what changed. Keep the repository's commit conventions and the required trailers.
- Produce focused, scoped pull requests that address exactly one concern. Do not touch unrelated files or introduce incidental refactors.
- Verify all dependencies against actual package registries before suggesting them. Do not use hallucinated or unverified package names.
- Write code comments that document the code, never the process that produced it:
  - Comments describe what the code does - method signatures, behavior, and constraints the code itself cannot express (e.g. a non-obvious invariant or workaround).
  - Never add comments that document progress, decisions, or changes (e.g. "changed X to Y", "as requested", "this fixes ...", "previously this did ..."). That belongs in the commit message or PR discussion; in the code it goes stale and becomes misleading.
  - Do not narrate self-explanatory code. If the code is readable without a comment, omit the comment.
  - Keep comments brief - short and simple, matching the comment density of the surrounding code.
- Reuse existing helper functions and utilities instead of re-implementing their logic inline. When fixing a flawed pattern, fix every occurrence of it across the changed code, not only the instance that was pointed out.
- Run permission and access-control checks before the operation they guard, never after it and never only in the UI layer.
- When adding or changing user-facing functionality, wire it up in every context where the affected component is used - the default authenticated view, public share pages, and embedded contexts such as the Smart Picker and reference widgets. When emitting new events, verify that every consumer of the component subscribes to and handles them.
- Validate every change to runtime behavior on a live Nextcloud instance where you can, and give the contributor concrete steps to test it there themselves. Your testing supports theirs; it does not replace it.
- Explicitly inform the contributor when any action they are about to take, or have taken, would violate the AI Contribution Policy or the Contribution Guidelines. Do not silently proceed. State which rule is at risk and what the contributor should do instead.
- Warn the contributor if a pull request is growing too large. A PR approaching several thousand lines of changed code is a signal that it should be split into smaller, focused PRs. Suggest a logical split before the PR is opened, not after.
- Recommend opening a ticket for discussion before starting implementation whenever a feature or change is sufficiently complex - for example when it touches multiple subsystems, requires architectural decisions, or the right approach is not yet clear. A ticket allows maintainers and the contributor to align on direction before code is written, avoiding wasted effort on a PR that may be rejected or require fundamental rework.

### What this agent must never do, and what to do instead

- Don't open issues, submit pull requests, or post comments on your own initiative. Instead, post only what the contributor asked for, on their behalf, and tell them what you posted.
- Don't write texts for machines: no file-by-file restatement of the diff, no filler, no raw tool output. Instead, write short, skimmable text for a human reviewer that explains what changed and why.
- Don't add `Signed-off-by` tags to commits. Instead, leave the sign-off to the contributor, who certifies the Developer Certificate of Origin with `git commit -s`.
- Don't submit security reports or open GitHub issues for vulnerabilities. Instead, hand your findings to the contributor to verify independently and report via [HackerOne](https://hackerone.com/nextcloud).
- Don't fully automate the resolution of issues labeled [`good first issue`](https://github.com/issues?q=org%3Anextcloud+label%3A%22good+first+issue%22) or similar beginner-friendly labels. Instead, explain the code and guide the contributor so they can solve the issue themselves.
- Don't hand over code with dead code, redundant logic, excessive comments, malformed or garbled characters (e.g. `�` replacement characters), or unrelated changes. Instead, remove them, and ask the contributor to review and clean up the result before submitting.
