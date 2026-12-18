# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Nathéo is a CMS built on Symfony 8.2 (PHP 8.4.1+) with a Vue 3 / TypeScript admin frontend, built via Vite (`vite-plugin-symfony`, `symfony/ux-vue`). Comments, docblocks and Twig strings are written in French. Content locales: FR/EN/ES.

## Commands

### PHP / Symfony
```bash
composer install                          # install PHP deps
php bin/console natheo:install             # full dev install: DB create + schema + fixtures
php bin/phpunit --display-deprecations     # run all tests
php bin/phpunit --filter=testLoadMedias --display-deprecation   # run a single test
php bin/console --env=test natheo:install-bdd-test               # (re)build the test DB
php bin/console messenger:consume async -vv                      # process async messenger queue
php bin/console translation:extract --force --format=yaml fr     # extract/update translations (also en, es)
```
Test env setup: copy `.env.test` to `.env.test.local` and set `DATABASE_URL`/`NATHEO_DBNAME` before running `natheo:install-bdd-test`.

### Frontend
```bash
yarn install
yarn dev                # vite dev server with HMR
yarn build              # vue-tsc type-check + vite build
yarn type-check         # vue-tsc --noEmit only
yarn test               # Vitest (specs in tests/js/, mirroring assets/)
yarn type-check:tests   # vue-tsc on the Vitest specs (tests/js/tsconfig.json)
yarn test:e2e           # Playwright (tests/e2e/): rebuilds and fills the test DB, needs `yarn build`
```
The local site (`http://dev.natheo:8888`) serves `public/build`: run `yarn build` before checking a change in the browser, even with Vite running.

## Detailed documentation

Read the matching file of `.claude/docs/` before working on its subject:

| File | Subject |
|---|---|
| `api-v2.md` | API Platform: layout, resources, mappers, providers/processors, parameters and filters, errors, security, admin operations, tests, database queries |
| `admin-app.md` | Vue back-office: page, session, entry, modules, texts, rights, screens, back-office themes; design system `@ui` |
| `admin-modules.md` | Module classes and menu entries (rights, activation, badges); system and user options; console commands (`NatheoCommand`, `maintenance` log); conventions of a migrated module (API, collections, screens described by data, preview, tests) |
| `text-editor.md` | `UiTextEditor`, Natheo-Editor modules, Markdown fidelity, videos, renderings |
| `media.md` | Media library: storage, upload, rights, usages, picker, screen |
| `pages.md` | Pages module: content, writes, editor, blocks, validation |
| `front-themes.md` | Public site: shared base, composables, adding a theme |
| `overwrite.md` | Project customization in `src/Overwrite/` and `assets/overwrite/` |
| `installation.md` | Web installation: installed flag, API steps and token, page, state of the messenger worker |
| `twig-legacy.md` | Remaining Twig pages (public site, previews): Vue islands, CSRF of admin controllers |
| `translations.md` | Translation domains and key conventions, multilingual entities |
| `database.md` | Migrations on MySQL / MariaDB and PostgreSQL |
| `fixtures.md` | Demo fixtures in `src/DataFixtures/data/` |
| `tests.md` | PHPUnit, Vitest and Playwright layout |

## Architecture

- **Backend layering**: thin controllers, logic in services extending `AppAdminService` (admin), `AppApiService` (API) or `AppFrontService` (front). Sub-dependencies come through the `#[AutowireLocator(self::HANDLERS)]` lazy locator: check `HANDLERS` on the base class before adding a collaborator; controllers (`AppAdminController`…) use the same pattern for their cross-cutting deps. `src/` mirrors the domain across `Controller/`, `Service/`, `Repository/`, `Entity/`, `Enum/` (`Admin/Content/<Domain>/…`, `Admin/System/…`, `Admin/Tools/…`, plus `Api/` and `Front/`). `Translation/<Layer>/<Section>/<Domain>Translate.php` builds the translation arrays given to Twig/Vue.
- **Where non-service code goes** (`src/Utils/` and `assets/utils/` were removed, never recreate them): constants as backed enums in `src/Enum/`; `src/Factory/`, `src/Populate/`, `src/Formatter/` `<Layer>/<Domain>/` and route requirements in `src/Routing/Requirement/` (excluded from autowiring); traits in `src/Entity/Trait/`, `src/Repository/Trait/`, `src/Enum/Trait/`; front runtime helpers in `assets/vue/Composables/` (`Admin/`, `Front/`, `Global/`).
- **Back-office**: every screen is in one Vue application with Vue Router (`assets/admin_app.ts`, `admin-app.md`); the old Twig back-office is removed and only previews (`admin_menu_preview`, `admin_tag_preview`) stay Twig. Modules and themes import the design system from `@ui` only; inside `Components/Admin/` a file is imported with `@admin/<path>` so its override is seen.
- **Public site**: several themes on one shared base; only the base calls the API (`front-themes.md`).
- **TypeScript types**: `assets/ts/` holds type definitions only, one domain per folder, named `<ComponentOrDomainName>.type.ts` after the component or domain it types, imported with `@/ts/...`. Files mixing logic and types keep plain `.ts` names; ambient declarations stay `.d.ts`.

## Cross-cutting rules

- **API**: the v1 (`/api/v1`) is deprecated and gets no new feature; new work goes to API v2 (`/api/v2`, API Platform, code in `src/Api/V2/`, logic in `src/Service/Api/`), never copying v1 names or formats. DTO resources (never entities), explicit operations with `name`, `security`, OpenAPI summary and `errors:`; camelCase, ISO 8601, enum slugs from `EnumSlugTrait`; admin operations under `/admin/` with their module. Details in `api-v2.md`.
- **Queries**: select only the columns the caller reads, related entities as scalars, no to-many join in a paginated summary (`setUseOutputWalkers(false)`). Dates are `Types::DATETIME_IMMUTABLE` / `\DateTimeImmutable`.
- **Migrations**: every migration exists twice with the same version, in `migrations/<version>/Mysql/` and `migrations/<version>/Postgresql/`, in portable or per-platform SQL; run them up and down on both platforms (`database.md`).
- **Translations**: keys `<domain>.<screen>.<element>` (lowercase, English level names, a key is never the prefix of another), explicit domain on every `trans()`, one key per domain for common labels, every key translated in fr/en/es, new compliant domains added to `DOMAINS` of `TranslationKeyConventionTest`. Vue code writes each key as a literal string (`VueExtractor`). Details in `translations.md`.
- **Back-office design system**: colors from the tokens of `assets/styles/admin_app/tokens.css` (no hexadecimal value in a component), texts from the `admin_ui` / `admin_app` domains, never hard-coded; a new component goes into `@ui` and the design-system catalogue.
- **Tests**: tests mirror `src/` (`tests/`) and `assets/` (`tests/js/`); every API operation has its PHPUnit test with a JSON schema check; a module journey has its Playwright test in each back-office theme (`tests.md`).
- **Security**: content rights through `ContentVoter`, checked on the entity in the service or processor; user-entered values escaped before `v-html`; Twig AJAX writes check a CSRF token (`twig-legacy.md`).

## Code style

Inline (`//`) comments must stay short and concise: 2 lines maximum, and only when they explain the *why*, not narrate the *what* — if a comment only restates what the code already says, remove it. Prefer a clearer name or a shorter comment over a long explanation. Neither rule applies to method-level PHPDoc blocks (`@param`, `@return`, `@throws`), which stay descriptive as elsewhere in the codebase.

Every comment (inline, PHPDoc, Twig, Vue, SCSS) is short, concise and only talks about the element it is attached to (function, constant, block): no instruction for future changes, no context about other code, and never a reference to an issue, an Epic, a PR or a work batch (`#437`, « lot 2 », « Epic »…). The history belongs in git and on GitHub.

## GitHub workflow

Full rules in `CONTRIBUTING.md` (read it before creating an issue, a branch or a PR), enforced by `.github/workflows/`.
- One issue → one branch → one PR with `Closes #<n>`. Never commit on `master`. Branches `bug/B-<n>-<slug>`, `feature/N-<n>-<slug>`, `audit/A-<n>-<slug>`, `epic/E-<n>-<slug>`, `maintenance/<slug>`; PR titles `Bug/B-<n> Titre`, `Feature/N-<n> Titre`…
- An Epic has its own branch: its child issues branch from it and their PRs target it (`gh pr create --base epic/E-<n>-<slug>`); only the Epic branch is merged into `master`.
- Every PR with a visible effect (users, integrators, hosts) adds a French line to `[Non publié]` of `CHANGELOG.md` (Keep a Changelog rubrics plus **Rupture**, issue link at the end); CI, tooling, refactoring and tests add nothing.
- `gh issue create` does not apply the YAML forms: write the body with the `### <Field>` headings of the matching form in `.github/ISSUE_TEMPLATE/` and use the `[BUG] ` / `[AUDIT] ` / `[FEATURE] ` / `[CLEAN CODE] ` / `[EPIC] ` title prefix; add `--label Epic` for an Epic. Attach child issues as sub-issues (`gh api -X POST repos/<owner>/<repo>/issues/<epic>/sub_issues -F sub_issue_id=<child issue id>`, the `id` field, not the number).
- Security vulnerabilities never go into public issues: follow `SECURITY.md`.
