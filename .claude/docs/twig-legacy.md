# Pages Twig restantes (installation, aperçus)

### Frontend: how Vue mounts into Twig
The installation pages and the public site templates (themes, menu and tag previews) are server-rendered Twig; Vue "islands" are mounted into them via the `vue_component()` Twig function from `symfony/ux-vue`:
```twig
<div {{ vue_component('Installation/InstallationStepOne', { 'urls': urls, 'translate': translate, 'datas': datas }) }}></div>
```
The first argument is a path under `assets/vue/controllers/` (e.g. resolves to `assets/vue/controllers/Installation/InstallationStepOne.vue`), and the object is the props passed in. Controllers commonly build three prop groups for a component: `urls` (generated routes), `translate` (from an `AppTranslate` subclass) and `datas`/`datas` (server-side state). Non-mounting reusable pieces live in `assets/vue/Components/...` instead of `assets/vue/controllers/...`; reusable runtime logic without a template (helpers, composables) lives in `assets/vue/Composables/...`.

Reusable Stimulus glue lives in `assets/controllers/` (currently just `vue_controller.js`, wired through `@symfony/stimulus-bundle`).

The new back-office is not mounted this way: it is a single Vue application with Vue Router (see `.claude/docs/admin-app.md`).

### Installation styling (theme colors)
This section covers the installation pages (`assets/styles/app_install.scss`); the Vue back-office has its own tokens (see `.claude/docs/admin-app.md`). The theme (color theme + dark mode) is driven by CSS variables in `assets/styles/admin/variables.scss`, exposed to Tailwind in `assets/styles/admin/theme.scss` (`@theme inline`). Use the theme utilities — `text-primary`, `text-fg` / `text-fg-muted` / `text-fg-subtle`, `border-line`, `bg-card` / `bg-surface` / `bg-surface-hover`, `bg-btn-danger`, `text-alert-danger-text`… — instead of `style="color: var(--…)"` or arbitrary values like `text-[var(--…)]`. Keep an inline style only when a custom class on the same element sets the same property: custom SCSS classes (`.card-icon`, `.btn-*`…) are unlayered and win over Tailwind utilities.

### Installation buttons
Buttons use the classes of `assets/styles/admin/global/button.scss` (`btn` + a size + a variant), without extra padding or font-size utilities.
- **Form footer**: right-aligned, « Retour » (`btn-outline-dark`, a link or `history.back()`) then the main action (`btn-primary`) at the far right; « Supprimer » (`btn-danger`) on the left when present (`justify-between`). Never `flex-row-reverse`.
- **Confirmation modals**: « Annuler » (`btn-outline-dark`) then « Confirmer » at the right, in `btn-danger` when the action is destructive (delete, purge, reset), `btn-primary` otherwise. Grid confirmations take the color of the action (`'color' => 'danger'` → `btn-danger`).
- **Size**: `btn-sm` by default, `btn-xs` for compact toolbars and grid actions; `btn-md` only for buttons placed next to a form input (grid search bar). Custom SCSS classes are unlayered, so Tailwind padding/flex utilities on a `.btn` have no effect: don't add them.
- **Colors**: `btn-primary` for the main action, `btn-outline-dark` for secondary actions, `btn-success` only for a positive action that does not save (preview, run, send a test), `btn-ghost-*` for icon-only action buttons in grids and lists. No `btn-secondary`.
- **Icons**: every text button of an action has an icon, `icon` in `btn-sm` buttons, `icon-sm` in `btn-xs` and icon-only (`btn-icon`) buttons.

### Admin controller conventions
- **AJAX write actions** (save, delete, disable, switch): check a CSRF token with `AppAdminController::checkCsrf()` (header `X-CSRF-TOKEN`, sent from Vue with `withCsrf()` from `assets/vue/Composables/Admin/csrf.ts`).
- **Content rights** (Page, FAQ, Menu, Tag): check `ContentVoter::EDIT` / `DISABLE` / `DELETE` with `AppAdminController::checkContentAccess()`, which returns the translated `<domain>.error.forbidden` JSON error.
