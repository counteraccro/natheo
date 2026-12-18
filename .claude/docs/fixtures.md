# Jeu de démo

### Demo fixtures
`natheo:install` and `doctrine:fixtures:load` load the demo site from `src/DataFixtures/data/` (the test DB uses the helpers of `tests/Helper/Fixtures/` instead). The fixtures bundle is enabled in every environment, but `FixturesLoadGuardListener` refuses `doctrine:fixtures:load` outside dev and test, since it empties the database. Content files under `content/` follow these rules:
- **One YAML file per entity**, its root key being the reference used everywhere else: `page/<section>/<ref>.yaml`, `menu/<ref>.yaml`, `faq/<ref>.yaml`; tags, comments and medias stay in one file each. Enums are written by case name (`render: TWO_BLOCK_BOTTOM`, `status: PUBLISH`).
- **Pages**: `page/_defaults.yaml` holds the metas shared by every page, merged with the page's `metas`. `date` takes a relative (`'-6 days'`) or absolute date, applied last by `PageDateFixtures`; `menus` lists the page's menus, `headerImg` a media reference, `stats` the visitor and read counts.
- **Blocks**: `{ block: 1, type: TEXT }` reads its text in `<page>/<block>.<locale>.md` next to the YAML (`<block>-<order>` beyond the first order, or the name given by `file`), one file per locale of `translations`. `FAQ` blocks take `faq: <ref>`, `LISTING` blocks `listing: <PageCategory case>`.
- **Medias**: a video of `media_fixtures_data.yaml` gives `width`, `height`, `duration` and `cover` (image of `public/assets/fixtures/`), since the server never reads a video file.
- **Images in texts**: `{{media:<ref>}}` is replaced by the media's web path without host (`/assets/<media_path>/…`), so the demo works on any host; an unknown reference stops the loading.
- **Menus**: elements are a tree (`children`) pointing to `page: <ref>` or an external `url`, positions follow the YAML order; `label` overrides the page title per locale.
- **Users**: `user` names an account of `system/user_demo_fixtures_data.yaml` (`R-Admin`, `R-Contributeur`…). When the demo accounts are not loaded (web installation), the founder of the site replaces them; any other unknown name stops the loading.
- **Installation data**: the emails and the two default API tokens are in `config/cms/install/`, created by `InstallationDataService`, which the fixtures and the web installation both call.
