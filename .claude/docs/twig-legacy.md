# Back-office Twig (écrans non migrés)

### Frontend: how Vue mounts into Twig
Admin pages are server-rendered Twig extending `admin/admin_base.html.twig`; Vue "islands" are mounted into them via the `vue_component()` Twig function from `symfony/ux-vue`:
```twig
<div {{ vue_component('Admin/Dashboard/Dashboard', { 'urls': urls, 'translate': translate, 'datas': datas }) }}></div>
```
The first argument is a path under `assets/vue/controllers/` (e.g. resolves to `assets/vue/controllers/Admin/Dashboard/Dashboard.vue`), and the object is the props passed in. Controllers commonly build three prop groups for a component: `urls` (generated routes), `translate` (from an `AppTranslate` subclass) and `datas`/`datas` (server-side state). Non-mounting reusable pieces live in `assets/vue/Components/...` instead of `assets/vue/controllers/...`; reusable runtime logic without a template (helpers, composables) lives in `assets/vue/Composables/...`.

Reusable Stimulus glue lives in `assets/controllers/` (currently just `vue_controller.js`, wired through `@symfony/stimulus-bundle`).

The new back-office is not mounted this way: it is a single Vue application with Vue Router (see `.claude/docs/admin-app.md`).

### Admin styling (theme colors)
This section covers the current Twig back-office; the new Vue back-office has its own tokens (see `.claude/docs/admin-app.md`). The admin theme (color theme + dark mode) is driven by CSS variables in `assets/styles/admin/variables.scss`, exposed to Tailwind in `assets/styles/admin/theme.scss` (`@theme inline`). Use the theme utilities — `text-primary`, `text-fg` / `text-fg-muted` / `text-fg-subtle`, `border-line`, `bg-card` / `bg-surface` / `bg-surface-hover`, `bg-btn-danger`, `text-alert-danger-text`… — instead of `style="color: var(--…)"` or arbitrary values like `text-[var(--…)]`. Keep an inline style only when a custom class on the same element sets the same property: custom SCSS classes (`.card-icon`, `.btn-*`…) are unlayered and win over Tailwind utilities.

### Admin page header
Every admin page starts with `<twig:Admin:PageHeaderComponent>` (`templates/components/Admin/PageHeaderComponent.html.twig`): props `breadcrumb`, `title`, `description`, blocks `icon` (the page's sidebar icon, without size/color classes), `description` (when it contains HTML) and `actions` (buttons on the right; "New" buttons use the plus icon). Do not hand-write `h1.head-title` or `{{ breadcrumb() }}` in page templates.

Page titles: the `{% block title %}` uses the same expression as the header `title` (`admin_base.html.twig` appends ` – <site name>`). French wording: grid pages « Gestion des X », creation « Nouveau X » / « Nouvelle X », edition « Édition du X #{id} », tool pages a plain noun (« Médiathèque », « Options système »). Breadcrumb labels are translated without parameters, so the edit title key with `#{id}` stays separate from the `_h1` key used in the breadcrumb.

The sidebar (`SidebarExtension::getSidebar()`) has a single active entry, its ancestors open: the entry whose route is the current route (with the same values for its `routeParameters`), otherwise the last breadcrumb route that matches an entry. A page without its own menu entry (edit, detail) must therefore list its grid route in its breadcrumb (e.g. `'menu.index.page_title' => 'admin_menu_index'`). A breadcrumb element is a route name or `[route, parameters]`, for two entries on the same route that differ by their parameters. An entry of the application keeps the query of its `path` (`api-tokens?scope=public`).

### Admin buttons
Buttons use the classes of `assets/styles/admin/global/button.scss` (`btn` + a size + a variant), without extra padding or font-size utilities.
- **Form footer**: right-aligned, « Retour » (`btn-outline-dark`, a link or `history.back()`) then the main action (`btn-primary`) at the far right; « Supprimer » (`btn-danger`) on the left when present (`justify-between`). Never `flex-row-reverse`.
- **Confirmation modals**: « Annuler » (`btn-outline-dark`) then « Confirmer » at the right, in `btn-danger` when the action is destructive (delete, purge, reset), `btn-primary` otherwise. Grid confirmations take the color of the action (`'color' => 'danger'` → `btn-danger`).
- **Size**: `btn-sm` in the admin, `btn-xs` for compact toolbars and grid actions; `btn-md` only on login pages and for buttons placed next to a form input (grid search bar). Custom SCSS classes are unlayered, so Tailwind padding/flex utilities on a `.btn` have no effect: don't add them.
- **Colors**: `btn-primary` for the main action, `btn-outline-dark` for secondary actions, `btn-success` only for a positive action that does not save (preview, run, send a test), `btn-ghost-*` for icon-only action buttons in grids and lists. No `btn-secondary`.
- **Icons**: every text button of an action has an icon, `icon` in `btn-sm` buttons, `icon-sm` in `btn-xs` and icon-only (`btn-icon`) buttons.

### Admin leave confirmation
A form is protected against leaving the page with unsaved changes only when it declares itself to the registry `leaveGuard` (`assets/vue/Composables/Admin/leaveGuard.ts`), read by `Admin/Global/LeaveGuard.vue` (mounted in `admin_base.html.twig`, option `OS_CONFIRM_LEAVE_FORM`) on sidebar/link clicks and on `beforeunload`; in the Vue application by `adminLeave` (router guard, links that reload, `beforeunload`), where `useAdminResource()` tracks its form itself:
- **Vue form**: `leaveGuard.track(KEY, () => this.data)` once the data is loaded (in `$nextTick` when an editor normalizes it on mount), `leaveGuard.commit(KEY)` only after a successful save, `leaveGuard.untrack(KEY)` in `beforeUnmount`. A "not saved" indicator is a computed `leaveGuard.isDirty(KEY)`, never a hand-maintained flag.
- **Symfony form**: `form_start(form, {'attr': {'data-leave-guard': form.vars.submitted and not form.vars.valid ? 'dirty' : ''}})`; `dirty` keeps a form redisplayed after a validation error marked as modified.
- Forms that save on each action (upload, toggles, grids) are not tracked.

### Admin security conventions
- **Grids:** `Grid.vue` renders every cell with `v-html`, so any user-entered value placed in `GridService::KEY_DATA` (titles, labels, colors, text used in confirmation messages) must be escaped server-side with `htmlspecialchars($value, ENT_QUOTES)`. Only HTML built by the service itself (badges, links, icons) stays unescaped. Colors are validated with `/^#[0-9a-fA-F]{6}$/`.
- **AJAX write actions** (save, delete, disable, switch): check a CSRF token with `AppAdminController::checkCsrf()` (header `X-CSRF-TOKEN`, sent from Vue with `withCsrf()` from `assets/vue/Composables/Admin/csrf.ts`; in grids, via the `'csrf'` key of the action).
- **Content rights** (Page, FAQ, Menu, Tag): check `ContentVoter::EDIT` / `DISABLE` / `DELETE` with `AppAdminController::checkContentAccess()`, which returns the translated `<domain>.error.forbidden` JSON error.
