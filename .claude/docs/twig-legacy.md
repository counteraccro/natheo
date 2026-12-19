# Pages Twig restantes (site public, aperçus)

### Frontend: how Vue mounts into Twig
The public site templates (themes, menu and tag previews) are server-rendered Twig; Vue "islands" are mounted into them via the `vue_component()` Twig function from `symfony/ux-vue`. The first argument is a path under `assets/vue/controllers/`, the second the props. Non-mounting reusable pieces live in `assets/vue/Components/...` instead of `assets/vue/controllers/...`; reusable runtime logic without a template (helpers, composables) lives in `assets/vue/Composables/...`.

Reusable Stimulus glue lives in `assets/controllers/` (currently just `vue_controller.js`, wired through `@symfony/stimulus-bundle`).

The back-office is not mounted this way: it is a single Vue application with Vue Router (see `.claude/docs/admin-app.md`). The authentication and installation pages have their own Vue entry (`installation.md`).

### Admin controller conventions
- **AJAX write actions** (save, delete, disable, switch): check a CSRF token with `AppAdminController::checkCsrf()` (header `X-CSRF-TOKEN`, sent from Vue with `withCsrf()` from `assets/vue/Composables/Admin/csrf.ts`).
- **Content rights** (Page, FAQ, Menu, Tag): check `ContentVoter::EDIT` / `DISABLE` / `DELETE` with `AppAdminController::checkContentAccess()`, which returns the translated `<domain>.error.forbidden` JSON error.

### Error pages
`templates/bundles/TwigBundle/Exception/` holds the pages served without debug: `error404`, `error500` and `error` (other codes) extend `layout.html.twig`. They must render while the database is down: no system option, no site theme, no compiled asset, styles in the page. Their locale comes from `error_page_locale()` (`RequestLocale`: route, address, browser), since an unknown address has no route. API errors do not use them.
