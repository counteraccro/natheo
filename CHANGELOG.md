# Journal des modifications

Les changements notables de Nathéo CMS sont consignés dans ce fichier.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), avec une rubrique **Rupture** en plus pour les changements incompatibles, et le projet suit le [versionnage sémantique](https://semver.org/lang/fr/).

## [Non publié]

### Rupture

- Authentification des utilisateurs par l'API en sessions : les anciens tokens utilisateur sont invalidés par la migration, le token renvoyé par `POST /api/v1/authentication/user` est valable 15 minutes ([#505](https://github.com/counteraccro/natheo/issues/505))
- Option système de durée des sessions API (`OS_API_TIME_VALIDATE_USER_TOKEN`) limitée à 1, 7 ou 30 jours, ramenée à 1 jour par la migration ([#505](https://github.com/counteraccro/natheo/issues/505))
- Les médias de démonstration ne sont plus versionnés dans `public/assets/natheotheque`, dossier désormais ignoré par git : une mise à jour par `git pull` supprime les 14 fichiers de l'ancienne démo (`workspace.jpg`, `medias/paysage/…`, `documentations/…`). Si votre médiathèque les utilise, copiez-les hors du dépôt avant la mise à jour puis remettez-les en place ; les fichiers que vous avez ajoutés vous-même ne sont pas touchés ([#521](https://github.com/counteraccro/natheo/issues/521))
- Le thème Natheo-Horizon est réécrit : ses anciens composants (`Front/NatheoHorizon/Structure`, `Main`, `Nav`, `Footer`), `FrontApi.ts`, `UtilsFront.ts` et les constantes de `Composables/Front/Const/` sont supprimés, le conteneur `div.container` de `front_base.html.twig` est retiré et l'entrée Vite `front_natheo_horizon` pointe sur `assets/front_natheo_horizon.ts` au lieu de `assets/app_front.ts`. Une surcharge de ces fichiers est à refaire à partir du thème Natheo-Base ([#464](https://github.com/counteraccro/natheo/issues/464))
- Tokens d'API : chaque token a un type, public ou back-office. Les tokens existants deviennent publics et gardent l'accès aux opérations publiques de l'API v2 et à l'API v1. Un token back-office n'a pas de rôle propre. Il sert à connecter un utilisateur (`POST /api/v2/user_sessions`), et les opérations d'administration s'exécutent ensuite avec les droits de cet utilisateur ([#548](https://github.com/counteraccro/natheo/issues/548))
- La sidebar n'est plus stockée en base : l'écran « Sidebar » et la table `sidebar_element` sont supprimés. Une entrée ajoutée en base pour une page personnalisée est à déclarer dans un module (`#[AsAdminModule]`), les entrées désactivées réapparaissent (un module se désactive désormais depuis l'écran « Modules ») et les libellés de la sidebar modifiés dans l'écran des traductions reprennent leur texte d'origine ([#550](https://github.com/counteraccro/natheo/issues/550))
- Icônes et logo des thèmes : `Components/Front/Global/FrontIcon.vue` est remplacé par `Components/Global/Ui/UiIcon.vue` (mêmes noms d'icônes, prop `name`), `BrandLogo.vue` passe de `Components/Front/Global/` à `Components/Global/Ui/` et le composant Twig `<twig:Front:BrandLogo>` devient `<twig:BrandLogo>`. Un thème personnalisé qui les importe change ses imports ([#517](https://github.com/counteraccro/natheo/issues/517))
- Surcharge : la redirection de routes de `config/cms/overwrite.yaml` (`OverwriteListener`) est supprimée, avec `DemoOverwriteController`, `templates/overwrite/` et la page d'origine de l'exemple (`admin_dashboard_page_demo`). Une entrée de l'ancien format bloque la construction du cache. Un écran remplacé par un contrôleur de `src/Overwrite/Controller/` est à refaire sous la nouvelle forme, avec un provider ou un processor pour l'API et un écran dans `assets/overwrite/` ([#552](https://github.com/counteraccro/natheo/issues/552))
- Tags : l'écran Twig et ses routes `admin_tag_index`, `admin_tag_add`, `admin_tag_update`, `admin_tag_save`, `admin_tag_load_grid_data`, `admin_tag_update_disabled`, `admin_tag_ajax_delete` et `admin_tag_stats` sont supprimés, ainsi que `TagForm.vue` et `TagTranslate`. Seules restent l'autocomplétion et la création à la volée de l'éditeur de pages (`admin_tag_search`, `admin_tag_tag_by_name`). Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/tags` ou par l'API `/api/v2/admin/tags` ([#563](https://github.com/counteraccro/natheo/issues/563))
- FAQ : l'écran Twig et ses routes `admin_faq_*` sont supprimés, ainsi que `FaqController`, `FaqService`, `FaqTranslate`, `FaqPopulate`, l'éditeur Vue `EditFaq.vue` et la table `faq_statistique` (compteurs recalculés à la lecture). Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/faqs` ou par l'API `/api/v2/admin/faqs` ([#570](https://github.com/counteraccro/natheo/issues/570))
- Commentaires : l'écran Twig et ses routes `admin_comment_*` sont supprimés, ainsi que `CommentController`, `CommentService`, `CommentTranslate`, `CommentPopulate` et les écrans Vue `CommentEdit.vue` et `CommentModeration.vue`. Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/comments` ou par l'API `/api/v2/admin/comments` ([#573](https://github.com/counteraccro/natheo/issues/573))
- Médiathèque : nouveau modèle, sans reprise d'une médiathèque créée avec la 2.0. Les fichiers sont rangés à plat (`<année>/<mois>/<nom>-<aléa>.<ext>`), les dossiers n'existent plus que dans la base et chaque média a un titre et un texte alternatif par langue à la place de sa description. Les migrations vident les tables `media` et `media_folder` : les fichiers d'une 2.0 restent sur le disque mais n'apparaissent plus dans la médiathèque, et les adresses déjà collées dans les textes continuent de fonctionner tant que les fichiers sont là. L'option système `OS_MEDIA_CREATE_PHYSICAL_FOLDER` est supprimée ([#575](https://github.com/counteraccro/natheo/issues/575))
- Médiathèque : l'écran Twig et ses routes `admin_media_index`, `admin_media_save_folder`, `admin_media_upload`, `admin_media_save_media_edit`, `admin_media_liste_move`, `admin_media_move`, `admin_media_update_trash`, `admin_media_nb_trash`, `admin_media_list_trash` et `admin_media_remove` sont supprimés, ainsi que `Mediatheque.vue`, `FileUpload.vue` et les composants de `Components/Mediatheque/`. `admin_media_load_medias` reste, en lecture seule, pour les écrans Pages et Emails. Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/media` ou par l'API `/api/v2/admin/medias` ([#575](https://github.com/counteraccro/natheo/issues/575))
- Les extensions PHP `gd` et `zip` sont requises (miniatures, photos sans métadonnées, téléchargement groupé) ([#575](https://github.com/counteraccro/natheo/issues/575))
- Menus : l'écran Twig et ses routes `admin_menu_index`, `admin_menu_add`, `admin_menu_update`, `admin_menu_load_grid_data`, `admin_menu_update_disabled`, `admin_menu_delete_ajax`, `admin_menu_switch_default`, `admin_menu_load_menu`, `admin_menu_save_menu` et `admin_menu_list_parent_menu_element` sont supprimés, ainsi que l'écran Vue `Menu.vue`, les composants de `Components/Menu/`, `MenuTranslate`, `MenuPopulate` et `MenuConvertToArray`. Seul l'aperçu `admin_menu_preview` reste. Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/menus` ou par l'API `/api/v2/admin/menus` ([#581](https://github.com/counteraccro/natheo/issues/581))
- Menus : la colonne et la ligne d'un élément sont remplacées par un rang unique parmi les éléments de même parent, calculé par la migration depuis l'ordre actuel. L'API v1 renvoie toujours `columnPosition` (désormais toujours 1) et `rowPosition` (le rang). Pour un élément sans lien, l'API v1 renvoie `url` à `null` au lieu de `#` : un client qui attend une chaîne doit accepter `null` ([#581](https://github.com/counteraccro/natheo/issues/581))
- Les dates des entités sont des `\DateTimeImmutable` : leurs setters refusent un `\DateTime` et leurs getters renvoient une date immuable, dont `modify()`, `add()` ou `setTime()` renvoient une copie au lieu de changer la date. Un code de `src/Overwrite/` qui écrit `new \DateTime()` dans une entité ou modifie une date lue est à adapter ([#583](https://github.com/counteraccro/natheo/issues/583))
- MySQL 8.4 minimum au lieu de 8.2, version que demandera Doctrine DBAL 5 : une installation sous MySQL 8.2 ou 8.3 passe en 8.4 avant la mise à jour et indique `serverVersion=8.4.0` dans `DATABASE_URL` ([#583](https://github.com/counteraccro/natheo/issues/583))
- Pages : l'écran Twig et ses routes `admin_page_*` sont supprimés, ainsi que `PageController`, `PageTranslate`, `PagePopulate`, `PageHistory`, `PageValidationService`, `PageFactory`, l'écran Vue `Page.vue` et les composants de `Components/Page/`. Le lien interne de l'ancien éditeur Markdown passe par `admin_markdown_internal_links`. Les routes `admin_tag_search` et `admin_tag_tag_by_name` sont supprimées avec `TagService`. Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/pages` ou par l'API `/api/v2/admin/pages` ([#585](https://github.com/counteraccro/natheo/issues/585))
- Pages : les sauvegardes automatiques sont gardées en base (50 par page) au lieu du dossier `var/pageHistory`, dont les fichiers ne sont pas repris. Ce dossier peut être supprimé à la main après la mise à jour. Les brouillons en cours sont convertis par la migration ([#585](https://github.com/counteraccro/natheo/issues/585))
- Tableau de bord, recherche globale et notifications : les écrans Twig et leurs routes (`admin_dashboard_index`, `admin_search_index`, `admin_notification_index` et leurs appels AJAX) sont supprimés, ainsi que `DashboardController`, `GlobalSearchController`, `NotificationController`, `DashboardService`, `GlobalSearchService`, `StatisticsService`, leurs classes de traduction, leurs templates et leurs écrans Vue (`Dashboard.vue`, `GlobalSearch.vue`, `NotificationList.vue`, `NotificationBadge.vue`). Le back-office s'ouvre sur `/admin/<langue>/dashboard`, la recherche passe par `/admin/<langue>/search?q=<terme>` et les notifications par `/admin/<langue>/notifications`. Une surcharge ou un lien vers ces routes passe par ces écrans ou par l'API `/api/v2/admin/` ([#589](https://github.com/counteraccro/natheo/issues/589))
- Utilisateurs, Mon compte, Mes options et tokens d'API : les écrans Twig et leurs routes `admin_user_*` et `admin_api_token_*` sont supprimés, ainsi que `ApiTokenController`, `ApiTokenTranslate`, les formulaires `UserType`, `UserAddType` et `MyAccountType`, les écrans Vue `ApiToken.vue`, `MyAccountDangerZone.vue` et `MyAccountMoreOptions.vue`, `Role::choices()` et `ApiTokenRole::choices()`, ainsi que l'option utilisateur `OptionUser::OU_THEME_SITE` et la globale Twig `ou_theme_site`, qui ne servaient plus. Seule reste la connexion en tant qu'un autre utilisateur (`admin_user_switch`, désormais `/admin/<langue>/user/switch/<id>`). Une surcharge ou un lien vers ces routes passe par les écrans `/admin/<langue>/users`, `/admin/<langue>/account`, `/admin/<langue>/account/options` et `/admin/<langue>/api-tokens`, ou par l'API `/api/v2/admin/`. Le cas `Role::CONTRIBUTEUR` devient `Role::CONTRIBUTOR`, avec la même valeur `ROLE_CONTRIBUTEUR`, et une surcharge qui le cite doit prendre le nouveau nom ([#591](https://github.com/counteraccro/natheo/issues/591))
- Options système et utilisateur : les clés passent en anglais sans préfixe et la migration les renomme en base. Les enums `OptionSystem` et `OptionUser` sont remplacés par `SystemOption` et `UserOption`, les services `OptionSystemService`, `OptionUserService` et `OptionConfigService` par `SystemOptions` et `UserOptions`, et les fichiers `config/cms/options_system.yaml` et `config/cms/options_user.yaml` par des fournisseurs PHP (`#[AsOptionProvider]`). Dans Twig, `system_option('site_name')` remplace `get_option_system_value_by_key()` et les globales `os_*`, et `get_option_user_value_by_key()` est supprimée. L'écran Twig des options système et ses routes `admin_option-system_change`, `admin_option-system_ajax_update` et `admin_option-system_ajax_consent_reset` sont supprimés au profit de l'écran `/admin/<langue>/system-options`. L'API v2 publique sert les options du site sous `/api/v2/site_options` au lieu de `/api/v2/option_systems`, avec les nouvelles clés et des booléens. Les identifiants de `/api/v2/admin/user_options/{id}` suivent la même table. L'API v1 garde les anciennes clés. Une surcharge qui cite une ancienne clé prend la nouvelle ([#594](https://github.com/counteraccro/natheo/issues/594))

  | Ancienne clé | Nouvelle clé |
  |---|---|
  | `OS_SITE_NAME`, `OS_OPEN_SITE`, `OS_ADRESSE_SITE`, `OS_THEME_FRONT_SITE`, `OS_DEFAULT_LANGUAGE` | `site_name`, `site_open`, `site_address`, `site_theme`, `default_language` |
  | `OS_FRONT_FOOTER_TEXTE`, `OS_FRONT_FOOTER_SOCIAL_<RÉSEAU>_URL` | `footer_text`, `social_<réseau>_url` |
  | `OS_FRONT_SCRIPT_TOP`, `OS_FRONT_SCRIPT_START_BODY`, `OS_FRONT_SCRIPT_END_BODY` | `script_head`, `script_body_start`, `script_body_end` |
  | `OS_FRONT_CONSENT_ENABLED`, `OS_FRONT_CONSENT_RESET_AT`, `OS_FRONT_CONSENT_TEXT`, `OS_FRONT_CONSENT_ACCEPT_LABEL`, `OS_FRONT_CONSENT_REFUSE_LABEL` | `consent_enabled`, `consent_reset_at`, `consent_text`, `consent_accept_label`, `consent_refuse_label` |
  | `OS_FRONT_ROBOT_NO_INDEX`, `OS_FRONT_ROBOT_NO_FOLLOW` | `robots_noindex`, `robots_nofollow` |
  | `OS_ALLOW_DELETE_DATA`, `OS_REPLACE_DELETE_USER` | `data_deletion`, `user_deletion_anonymize` |
  | `OS_CONFIRM_LEAVE_FORM`, `OS_PAGE_VALIDATION`, `OS_NB_ELEMENT`, `OS_LOG_DOCTRINE` | `confirm_leave_form`, `page_validation`, `items_per_page`, `log_database_changes` |
  | `OS_MAIL_NOTIFICATION`, `OS_MAIL_RESET_PASSWORD_TIME`, `OS_MAIL_FROM`, `OS_MAIL_REPLY_TO`, `OS_MAIL_SIGNATURE` | `mail_enabled`, `password_reset_lifetime`, `mail_from`, `mail_reply_to`, `mail_signature` |
  | `OS_NOTIFICATION`, `OS_PURGE_NOTIFICATION` | `notifications_enabled`, `notification_purge_days` |
  | `OS_MEDIA_PATH`, `OS_MEDIA_URL`, `OS_MEDIA_VIDEO_MAX_SIZE` | `media_path`, `media_url`, `media_video_max_size` |
  | `OS_OPEN_API`, `OS_API_TIME_VALIDATE_USER_TOKEN`, `OS_FRONT_API_TOKEN` | `api_open`, `user_session_lifetime`, `front_api_token` |
  | `OS_OPEN_COMMENT`, `OS_NEW_COMMENT_WAIT_VALIDATION` | `comments_open`, `comment_moderation` |
  | `OS_THEME_SITE` | supprimée avec l'ancien back-office |
  | `OU_DEFAULT_LANGUAGE`, `OU_NB_ELEMENT`, `OU_ADMIN_THEME`, `OU_DEFAULT_PERSONAL_DATA_RENDER` | `language`, `items_per_page`, `admin_theme`, `name_display` (valeur `anonyme` devenue `anonymous`) |

- Emails : l'écran Twig et ses routes `admin_mail_*` sont supprimés, ainsi que `MailController`, `MailTranslate`, l'écran Vue `Mail.vue` et les méthodes `getMailFormat()`, `getAllPaginate()`, `getAllFormatToGrid()` et `sendDemoMail()` de `MailService`. Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/mails` ou par l'API `/api/v2/admin/mails` ([#593](https://github.com/counteraccro/natheo/issues/593))
- Connexion, mot de passe oublié et choix du mot de passe par lien : les templates `security/admin/` et `admin/auth_base.html.twig`, `UserTranslate` et l'écran Vue `ChangePassword.vue` sont supprimés, ainsi que la route AJAX `auth_change_password_update_user`. La route `auth_reset_password_user` ne répond plus qu'en `GET` : la demande de lien passe par `POST /api/v2/password_reset_requests` et le nouveau mot de passe par `POST /api/v2/password_resets` ([#593](https://github.com/counteraccro/natheo/issues/593))
- Traductions : l'écran Twig et ses routes `admin_translation_index`, `admin_translation_list_languages`, `admin_translation_files_translate`, `admin_translation_file_translate` et `admin_translation_save_translate` sont supprimés, ainsi que `TranslationController`, `TranslateService`, `TranslationTranslate`, l'écran Vue `Translate.vue` et le domaine de traduction `translate`. L'écran n'écrit plus dans les fichiers de `translations/` : les textes modifiés avec l'ancien écran restent dans ces fichiers et sont remplacés à la prochaine mise à jour, à ressaisir dans le nouvel écran. Une surcharge ou un lien vers ces routes passe par l'écran `/admin/<langue>/translations` ou par l'API `/api/v2/admin/translation_domains` ([#597](https://github.com/counteraccro/natheo/issues/597))

### Ajouté

- Brouillon d'une page publiée : modifications enregistrées sans toucher la version en ligne, prévisualisées puis publiées ([#460](https://github.com/counteraccro/natheo/issues/460))
- Option système « Validation des pages » : les contributeurs soumettent leurs pages, un administrateur les valide ou les refuse ([#461](https://github.com/counteraccro/natheo/issues/461))
- Bloc « Pages à valider » sur le tableau de bord ([#489](https://github.com/counteraccro/natheo/issues/489))
- API v2 avec API Platform sous `/api/v2` : JSON-LD / Hydra ou JSON, erreurs `application/problem+json`, documentation Swagger sur `/api/v2/docs` quand l'API est ouverte ([#469](https://github.com/counteraccro/natheo/issues/469))
- Ressources de l'API v2 : pages, contenus et menus ([#470](https://github.com/counteraccro/natheo/issues/470)), commentaires ([#471](https://github.com/counteraccro/natheo/issues/471)), options système et sitemap ([#472](https://github.com/counteraccro/natheo/issues/472))
- Sessions API des utilisateurs : connexion, access token de 15 minutes dans `Authorization: Bearer`, renouvellement par refresh token, liste des sessions, déconnexion et `/me` ([#505](https://github.com/counteraccro/natheo/issues/505))
- Site public : socle commun aux thèmes sur l'API v2 et thème Natheo-Base (HTML sémantique sans design), sélectionnable dans les options système, avec prévisualisation des brouillons et lien « Modifier cette page » ([#463](https://github.com/counteraccro/natheo/issues/463))
- API v2 : la ressource `Page` donne ses traductions (`translations` : langue, slug et titre) ([#524](https://github.com/counteraccro/natheo/issues/524))
- Natheo-Horizon : sous-menus de l'en-tête ouverts au survol de la souris, sous-niveaux du menu déroulant en cascade, menus de l'en-tête et menu mobile sur autant de niveaux que nécessaire ; la démo montre un menu sur trois niveaux ([#531](https://github.com/counteraccro/natheo/issues/531))
- Site public : les scripts des options système (balise HEAD, début et fin de la balise BODY) sont injectés dans la page, et un bandeau de consentement activable les bloque tant que le visiteur ne les a pas acceptés. Le choix est gardé six mois et se modifie depuis le pied de page ; un bouton des options le redemande à tous les visiteurs, après un changement de politique par exemple. Nouvel onglet « Options multilingues » pour les textes du site, saisis langue par langue avec un sélecteur, où le texte du pied de page est déplacé ([#527](https://github.com/counteraccro/natheo/issues/527))
- Nouveau thème StormFront pour le site public, choisi dans les options système : un lecteur à trois volets (barre latérale à la place de l'en-tête, fil des pages de la catégorie, page ouverte sans recharger le site), gris tempête, polices Geist et Geist Mono, mode sombre et aperçu des menus dans l'éditeur. Le socle commun des thèmes sait lire les pages d'une catégorie et ouvrir une page sans rechargement (adresse, titre, métas et retour arrière du navigateur) ([#465](https://github.com/counteraccro/natheo/issues/465))
- API v2 : opérations d'administration sous `/api/v2/admin/`, réservées à une session utilisateur ouverte par un token back-office, avec les droits de l'utilisateur, filtres de recherche, de tri et de statut, droits par élément, contrôle de concurrence (`ETag` / `If-Match`, réponse 412) et journal des actions. Ces opérations peuvent encore changer avant la version 2.2 ([#548](https://github.com/counteraccro/natheo/issues/548))
- Documentation de l'API v2 avec les opérations d'administration, ouverte aux administrateurs depuis la sidebar. La documentation publique `/api/v2/docs` ne les affiche pas ([#548](https://github.com/counteraccro/natheo/issues/548), [#550](https://github.com/counteraccro/natheo/issues/550))
- Back-office : chaque module qui a plusieurs pages devient un sous-menu avec sa liste, sa création et ses autres pages (« Gestion des pages », « Nouvelle page »…). Sous « Tokens API », les entrées « Front » et « Back-office » listent les tokens d'un seul type, et le dossier « Commentaires » affiche le nombre de commentaires en attente de modération ([#550](https://github.com/counteraccro/natheo/issues/550))
- API v2 : `GET /api/v2/admin/modules` et `GET /api/v2/admin/menu_items` donnent les modules et les entrées du menu visibles par l'utilisateur de la session ([#550](https://github.com/counteraccro/natheo/issues/550))
- Design system du nouveau back-office pour les modules et les bundles : jetons des quatre thèmes en clair et en sombre, police Figtree, composants Vue importés depuis `@ui` (boutons, champs, formulaires avec les erreurs de validation de l'API et leur récapitulatif, modales, menus, onglets, alertes, notifications, grille de données avec recherche en deux temps et sélection multiple) et composants du layout ; catalogue sur `/admin/{locale}/design-system` en environnement dev ([#517](https://github.com/counteraccro/natheo/issues/517))
- Nouveau back-office : une application Vue sert les écrans des modules migrés sous `/admin/<langue>/`, avec la sidebar du registre des modules et le thème Natheo-Studio. Les textes de l'interface sont servis par `GET /api/v2/admin/translations` (liste des domaines) et `GET /api/v2/admin/translations/{domain}`, revalidés par `ETag` ([#551](https://github.com/counteraccro/natheo/issues/551))
- Surcharge de l'API et du nouveau back-office : `config/cms/overwrite.yaml` donne à une opération de l'API v2, désignée par son nom, un autre provider ou processor, sans changer son adresse ni ses droits. Un fichier de `assets/overwrite/vue/Components/Admin/` remplace l'écran ou le composant du même chemin, et un `module.ts` de ce dossier ajoute un écran. L'écran « Exemple de surcharge » du menu Outils est un tutoriel qui montre les deux avec le code de l'exemple ([#552](https://github.com/counteraccro/natheo/issues/552))
- API v2 : champ `extra` de `GET /api/v2/info`, rempli par une surcharge du provider et `null` sans surcharge ([#552](https://github.com/counteraccro/natheo/issues/552))
- API v2 : opérations d'administration des tags (`GET`, `POST`, `PATCH` et `DELETE` sur `/api/v2/admin/tags`), réponse 409 pour la suppression d'un tag utilisé par une page, filtre `author=me` sur les collections d'administration ([#563](https://github.com/counteraccro/natheo/issues/563))
- Requête SQL des listes du nouveau back-office : le super administrateur l'affiche avec les filtres, le tri et la page en cours, l'exécute telle quelle sous MySQL comme sous PostgreSQL et l'enregistre dans le gestionnaire SQL (`sql=true` sur les collections d'administration, `POST /api/v2/admin/sql_queries`) ([#563](https://github.com/counteraccro/natheo/issues/563))
- Back-office : chaque utilisateur choisit sa disposition depuis le menu « Apparence » (rubrique « Disposition ») ou ses options. Second thème Natheo-Atelier : navigation en haut par sections et onglets de modules, palette de commandes (`Ctrl K` / `⌘ K`), liste et élément ouverts côte à côte. API v2 : options de l'utilisateur de la session (`GET` et `PATCH /api/v2/admin/user_options/{id}`) ([#557](https://github.com/counteraccro/natheo/issues/557))
- Back-office : écran « Modules » (menu Système, super administrateur) pour désactiver un module du back-office ou une seule de ses opérations d'API. Un module désactivé disparaît du menu, ses pages et ses opérations répondent 404 ; une opération désactivée retire l'action qui l'utilise des écrans, du menu et de la documentation de l'API. Désactiver la dernière opération active d'un module désactive le module, réactiver une opération réactive son module. Le tableau de bord, « Mon compte », les utilisateurs, les options système et l'écran « Modules » restent verrouillés, le site public n'est pas concerné. API v2 : `GET /api/v2/admin/module_activations`, `GET` et `PATCH /api/v2/admin/module_activations/{id}`, `GET` et `PATCH /api/v2/admin/operation_activations/{id}` ([#549](https://github.com/counteraccro/natheo/issues/549))
- Nouveau back-office : Natheo-Editor, éditeur de texte des contenus en Markdown. Barre d'outils fixe dans Natheo-Studio, barre compacte, menu « / » et barre flottante sur la sélection dans Natheo-Atelier, mode Markdown, texte affiché au choix avec le style du thème du site, mots-clés des e-mails. Un texte non modifié est enregistré tel quel. Un projet ajoute ou remplace des modules de l'éditeur, ou installe son propre éditeur, depuis `assets/overwrite/`, et l'écran « Exemple de surcharge » le montre avec un module « Note » ([#481](https://github.com/counteraccro/natheo/issues/481))
- API v2 : opérations d'administration des FAQ (`/api/v2/admin/faqs`), de leurs catégories (`/api/v2/admin/faq_categories`) et de leurs questions (`/api/v2/admin/faq_questions`). L'arbre est lu avec la FAQ, chaque catégorie ou question s'écrit seule avec sa propre version ; une position renumérote les autres éléments, une question change de catégorie dans sa FAQ, une FAQ affichée par une page ne peut pas être supprimée (409) ([#570](https://github.com/counteraccro/natheo/issues/570))
- API v2 : opérations d'administration des commentaires (`GET` et `PATCH` sur `/api/v2/admin/comments`), filtres par statut de modération (`moderation`), par page (`pageId`) et « Modérés par moi », nombre de commentaires par statut (`GET /api/v2/admin/comment_status_counts`) ([#573](https://github.com/counteraccro/natheo/issues/573))
- Nouveau back-office : une liste garde sa recherche, ses filtres, sa page et son tri dans son adresse. Ouvrir, créer ou consulter un élément puis revenir à la liste la retrouve telle qu'on l'a laissée, l'entrée de menu filtrée (« À modérer ») reste active sur l'élément ouvert, et l'adresse peut être rechargée ou partagée ([#573](https://github.com/counteraccro/natheo/issues/573))
- API v2 : opérations d'administration de la médiathèque. Médias (`/api/v2/admin/medias`, envoi en `multipart/form-data`, fichier identique refusé en 409 avec l'adresse du média déjà présent dans `instance`), dossiers (`/api/v2/admin/media_folders`), pages et FAQ qui utilisent un média, couverture d'une vidéo (`POST /api/v2/admin/media_posters`), archive ZIP d'une sélection (`POST /api/v2/admin/media_archives`) et totaux de la médiathèque (`GET /api/v2/admin/media_library`) ([#575](https://github.com/counteraccro/natheo/issues/575))
- Médiathèque : vidéos MP4 et WebM. Le navigateur lit leur durée, leurs dimensions et une image de couverture à l'envoi, la couverture se remplace depuis le panneau du média et le poids maximal se règle dans les options système (`OS_MEDIA_VIDEO_MAX_SIZE`, 200 Mo par défaut) ([#575](https://github.com/counteraccro/natheo/issues/575))
- Natheo-Editor : les fenêtres « Image » et « Lien » choisissent une image ou un document dans la médiathèque, où l'on peut aussi envoyer des fichiers. Une image prend une taille (petite, moyenne, grande, pleine largeur) et un alignement par ses poignées ou sa barre d'outils, écrits en classes (`{.image-medium .image-right}`) et rendus par chaque thème du site avec `assets/styles/front/image-layout.css` ([#575](https://github.com/counteraccro/natheo/issues/575))
- Vidéos dans les textes : une vidéo de la médiathèque ou un lien YouTube ou Dailymotion s'insère par la fenêtre « Vidéo » de Natheo-Editor. Elle s'écrit comme une image (`![titre](adresse)`) et Nathéo la reconnaît à son adresse. Le site affiche la vidéo de la médiathèque dans un lecteur avec sa couverture. Le lecteur de YouTube ou de Dailymotion se charge au clic, si bien qu'aucune requête ne part chez l'hébergeur avant, et sans JavaScript la vidéo reste un lien vers sa page. Dans un e-mail, la vidéo devient un lien. Chaque thème du site lui donne ses couleurs (`assets/styles/front/video.css`), et la page Médiathèque de la démo montre le logo de Nathéo animé et un court métrage hébergé sur YouTube ([#576](https://github.com/counteraccro/natheo/issues/576))
- API v2 : opérations d'administration des menus (`/api/v2/admin/menus`) et de leurs éléments (`/api/v2/admin/menu_elements`), pages proposées aux menus (`GET /api/v2/admin/pages`) et nombre de menus par défaut actifs par position (`GET /api/v2/admin/menu_default_counts`). L'arbre est lu avec le menu, chaque élément s'écrit seul avec sa propre version, un changement de parent renumérote les deux niveaux et un élément ne peut pas être rangé sous lui-même. Le menu par défaut ne peut être ni désactivé ni supprimé, et un menu affiché par une page ne peut pas être supprimé (409) ([#581](https://github.com/counteraccro/natheo/issues/581))
- Menus : les pages qui affichent un menu se rattachent et se détachent depuis l'édition du menu, enregistrées avec lui. Une page qui affichait un autre menu de la même position le quitte, et l'écran l'annonce. Un contributeur ne change pas les menus d'une page archivée, en attente de validation ou en ligne quand la validation des pages est active ([#286](https://github.com/counteraccro/natheo/issues/286), [#581](https://github.com/counteraccro/natheo/issues/581))
- Menus du haut de page : chaque élément de premier niveau qui a des sous-éléments choisit la mise en page de son sous-menu (menu déroulant ou grand menu de 1 à 4 colonnes), à défaut celle du menu. Les thèmes Natheo-Base, Natheo-Horizon et StormFront la suivent, et l'API v2 la donne dans `layout` de chaque élément ([#581](https://github.com/counteraccro/natheo/issues/581))
- API v2 : opérations d'administration des pages (`/api/v2/admin/pages`), du brouillon d'une page en ligne (`/api/v2/admin/page_drafts`), de la publication (`POST /api/v2/admin/page_publications`), de la validation (`POST /api/v2/admin/page_validations` : soumettre, retirer, valider, refuser) et des sauvegardes automatiques (`/api/v2/admin/page_revisions`). Une page publiée se modifie par son brouillon (409 sinon), une page vers laquelle mène un élément de menu ne peut pas être supprimée (409), l'unicité de l'adresse se vérifie par le filtre `slug` de la collection ([#585](https://github.com/counteraccro/natheo/issues/585))
- Natheo-Editor : un lien peut mener à une page du site, choisie par la recherche de son titre, et l'infobulle d'un lien vers une page affiche son titre ([#585](https://github.com/counteraccro/natheo/issues/585))
- API v2 : statistiques du site (`GET /api/v2/admin/site_statistics`), aide à la configuration (`/api/v2/admin/setup_guide`), recherche globale (`GET /api/v2/admin/search_results`, filtres `q` et `type`) et notifications de l'utilisateur connecté (`/api/v2/admin/notifications`, `POST /api/v2/admin/notification_readings` pour tout marquer comme lu, sans inscription au journal des actions) ([#589](https://github.com/counteraccro/natheo/issues/589))
- Commande `natheo:notification:purge` : supprime les notifications lues plus anciennes que la durée de l'option système, à lancer par une tâche planifiée de l'hébergement ([#589](https://github.com/counteraccro/natheo/issues/589))
- API v2 : opérations d'administration des utilisateurs (`/api/v2/admin/users`, envoi d'un lien de réinitialisation du mot de passe par `POST /api/v2/admin/user_password_resets`), du compte de l'utilisateur connecté (`/api/v2/admin/account`, `account_avatar`, `account_password`) et des tokens d'API (`/api/v2/admin/api_tokens`, nouvelle valeur par `POST /api/v2/admin/api_token_regenerations`). Les options de l'utilisateur (`/api/v2/admin/user_options`) indiquent leur catégorie (`category`) ([#591](https://github.com/counteraccro/natheo/issues/591))
- API v2 : opérations d'administration des options système (`GET /api/v2/admin/system_options`, `GET` et `PATCH /api/v2/admin/system_options/{id}`), qui donnent le type, le libellé, l'aide, les choix et les textes par langue de chaque option, et nouvelle demande de consentement à tous les visiteurs par `POST /api/v2/admin/consent_resets` ([#594](https://github.com/counteraccro/natheo/issues/594))
- API v2 : opérations d'administration des emails (`GET /api/v2/admin/mails`, `GET` et `PATCH /api/v2/admin/mails/{id}`, envoi d'un test par `POST /api/v2/admin/mail_tests`, aperçu par `POST /api/v2/admin/mail_previews`) et opérations sans token du mot de passe oublié (`POST /api/v2/password_reset_requests`, `POST /api/v2/password_resets`), servies même quand l'API est fermée ([#593](https://github.com/counteraccro/natheo/issues/593))
- API v2 : opérations d'administration des traductions (`GET /api/v2/admin/translation_domains`, `GET` et `PATCH /api/v2/admin/translation_sets/{domain}/{locale}`, clés par `GET .../messages`, retour à la valeur livrée par `DELETE .../overrides/{key}`) ([#597](https://github.com/counteraccro/natheo/issues/597))

### Modifié

- Site public : l'utilisateur connecté passe par une session API (access token de 60 minutes, renouvelé automatiquement), révoquée à la déconnexion ([#505](https://github.com/counteraccro/natheo/issues/505), [#510](https://github.com/counteraccro/natheo/issues/510))
- Passage à Symfony 8.2 : PHP 8.4.1 minimum ([#577](https://github.com/counteraccro/natheo/issues/577))
- Nouveau thème Natheo-Horizon, thème par défaut du site public, réécrit sur l'API v2 : nouvelle identité (logo en grille de blocs, violet, police Schibsted Grotesk), vrai mode sombre, accessibilité WCAG 2.2 AA, temps de lecture et barre de progression ; le site public n'appelle plus l'API v1 ([#464](https://github.com/counteraccro/natheo/issues/464))
- Natheo-Horizon : une page dont tous les blocs sont pleine largeur, sans listing, s'affiche dans une colonne de lecture centrée ([#525](https://github.com/counteraccro/natheo/issues/525))
- Options système : le texte du pied de page du site public se saisit dans chaque langue et s'affiche dans la langue de la page. La valeur est désormais stockée en JSON (`{"fr": "…", "en": "…"}`) dans `option_system.value`, la migration place le texte actuel sous la langue par défaut ; l'API v1 renvoie toujours une chaîne, celle de la langue par défaut ([#526](https://github.com/counteraccro/natheo/issues/526))
- Données de démonstration installées par `natheo:install` : le site vitrine de Nathéo, avec un vrai contenu en français, anglais et espagnol, toutes les dispositions de page, les onze types de menus, des commentaires dans chaque statut et des captures du CMS en images d'en-tête ([#521](https://github.com/counteraccro/natheo/issues/521))
- Le favicon reprend le logo en grille de blocs sur le site public, l'administration et l'installation ([#521](https://github.com/counteraccro/natheo/issues/521))
- Menus : l'aperçu de l'éditeur affiche le menu avec le thème du site public (en-tête, menu de côté ou pied de page), suit les modifications avant l'enregistrement, en largeur ordinateur ou mobile et en mode clair ou sombre. Un thème fournit son aperçu avec `menu_preview.html.twig`, à défaut celui de Natheo-Base est utilisé ([#533](https://github.com/counteraccro/natheo/issues/533))
- Site public : la version affichée en bas de page est celle du thème actif (paramètre `app.<thème>.version`), et non plus toujours celle de Natheo-Horizon ([#465](https://github.com/counteraccro/natheo/issues/465))
- Back-office : la sidebar est construite depuis les modules déclarés dans le code, sur autant de niveaux que nécessaire, et le bouton « Nouveau » de l'en-tête depuis leurs entrées de création ([#550](https://github.com/counteraccro/natheo/issues/550))
- Options système, tokens API, documentation de l'API, emails, traductions et aide de première connexion du tableau de bord sont ouverts aux administrateurs, et plus seulement au super administrateur ([#550](https://github.com/counteraccro/natheo/issues/550))
- Logo Nathéo sur les pages de connexion, de mot de passe et d'installation ([#517](https://github.com/counteraccro/natheo/issues/517))
- Back-office : une adresse inconnue sous `/admin/<langue>/` affiche la page « Page introuvable » du nouveau back-office, avec son menu, au lieu de la page d'erreur 404. En environnement dev, le catalogue du design system s'ouvre dans la nouvelle application ([#551](https://github.com/counteraccro/natheo/issues/551))
- Tags : la liste et le formulaire passent dans le nouveau back-office (`/admin/<langue>/tags`). Recherche, tri, filtres par statut et « Mes éléments », actions groupées, libellé recopié dans les autres langues à la création, couleurs proposées et aperçu du tag avec le thème actif du site, dans chaque langue et en mode sombre. Les tags désactivés sont signalés par un badge et la colonne « Pages » indique leur utilisation ([#563](https://github.com/counteraccro/natheo/issues/563))
- FAQ : la liste et le formulaire passent dans le nouveau back-office (`/admin/<langue>/faqs`). Les catégories et les questions se modifient dans l'arbre du formulaire : déplacement par glisser-déposer ou par le menu de la ligne (« Monter », « Descendre », « Déplacer vers »), activation et suppression enregistrées aussitôt, titre et réponse modifiés dans la ligne ouverte avec Natheo-Editor. Désactiver une catégorie désactive ses questions ; la liste indique le nombre de catégories, de questions et de pages ([#570](https://github.com/counteraccro/natheo/issues/570))
- Commentaires : la liste et la modération passent dans le nouveau back-office (`/admin/<langue>/comments`). Bandeau du nombre de commentaires par statut avec l'état des options de commentaires, entrée de menu « À modérer », filtre par page, modération groupée avec une raison commune, statut et texte modifiés depuis le formulaire, sans écraser la modification d'une autre personne (réponse 412). Le tableau de bord et les notifications de nouveau commentaire mènent au nouvel écran ([#573](https://github.com/counteraccro/natheo/issues/573))
- Médiathèque : l'écran passe dans le nouveau back-office (`/admin/<langue>/media`). Colonne des dossiers avec la corbeille, planche ou liste, recherche dans toute la médiathèque, filtres par type et « Sans texte alternatif », panneau d'un média (aperçu, adresse, titre et texte alternatif par langue, pages et FAQ qui l'utilisent), envoi de plusieurs fichiers avec leur progression, déplacement et mise à la corbeille par glisser-déposer ou sur une sélection, téléchargement en ZIP. Renommer ou déplacer un dossier ne change plus l'adresse de ses fichiers, et les photos envoyées perdent leur position GPS et sont redressées. `OS_MEDIA_URL` est vide par défaut (adresses sans nom de domaine) ([#575](https://github.com/counteraccro/natheo/issues/575))
- Menus : la liste et le formulaire passent dans le nouveau back-office (`/admin/<langue>/menus`). La liste filtre par position, définit le menu par défaut d'une position et signale les positions sans menu par défaut ou avec plusieurs. Le formulaire choisit la position et la mise en page sur des vignettes. Les éléments se modifient dans l'arbre du formulaire, et chaque changement est enregistré aussitôt. Un élément mène à une page, cherchée par son titre, ou à un lien externe. Il peut aussi n'avoir aucun lien et servir de titre à ses sous-éléments : les anciens liens « # » sont convertis par la migration. Un élément se déplace par glisser-déposer ou au clavier depuis le menu de sa ligne. L'aperçu au rendu du thème du site suit l'arbre, à côté de lui dans Natheo-Studio et dans un panneau dans Natheo-Atelier. La recherche globale mène à ce formulaire ([#581](https://github.com/counteraccro/natheo/issues/581))
- Pages : la liste et l'éditeur passent dans le nouveau back-office (`/admin/<langue>/pages`). La liste filtre par statut de publication et par validation, définit la landing page, archive et supprime. L'éditeur montre le parcours de publication, choisit la mise en page sur des vignettes avec le plan de la page et ses blocs (texte, FAQ, liste de pages), vérifie l'adresse pendant la saisie, sauvegarde automatiquement deux secondes après chaque modification et propose de restaurer une sauvegarde plus récente. L'entrée « À valider » du menu apparaît avec la validation des pages et compte, pour un administrateur, les pages en attente. Le tableau de bord, les notifications, la recherche globale et le lien « Modifier cette page » du site mènent à cet éditeur ([#585](https://github.com/counteraccro/natheo/issues/585))
- Le tableau de bord, la recherche globale et les notifications passent dans le nouveau back-office. Chaque module ajoute ses blocs au tableau de bord (pages à valider, plus lues et dernières pages, derniers commentaires). La recherche porte aussi sur les commentaires et les médias, classe les résultats par type et surligne le terme cherché. Les notifications sont classées par jour, se marquent lues ou non lues et se suppriment par lot, et leur nombre de non lues s'affiche sur la cloche des deux thèmes ([#589](https://github.com/counteraccro/natheo/issues/589))
- Utilisateurs, Mon compte, Mes options et tokens d'API passent dans le nouveau back-office. La liste des utilisateurs filtre par rôle et par statut, la fiche envoie un lien de réinitialisation du mot de passe et ouvre la session de l'utilisateur. Mon compte regroupe le profil, l'avatar, le mot de passe, l'aide masquée et la fermeture du compte, et chaque option de Mes options est enregistrée dès qu'elle est choisie. Les tokens publics et back-office ont chacun leur liste, et la valeur d'un token créé ou régénéré s'affiche une seule fois dans un dialogue ([#591](https://github.com/counteraccro/natheo/issues/591))
- Options système dans le nouveau back-office, rangées par catégorie. Un interrupteur ou une liste est enregistré dès le choix, les autres champs d'une catégorie par son bouton « Enregistrer ». Une valeur changée par un autre compte pendant la saisie est signalée sur son champ, avec le choix de garder sa valeur ou de reprendre celle enregistrée. Un administrateur voit les options de son rôle et des modules actifs. « Mes options » utilise les mêmes champs ([#594](https://github.com/counteraccro/natheo/issues/594))
- Une option absente de la base prend la valeur par défaut de sa définition, et la base garde seulement les valeurs qui en diffèrent. L'installation et la création d'un utilisateur n'écrivent plus de lignes d'options ([#594](https://github.com/counteraccro/natheo/issues/594))
- Emails dans le nouveau back-office : liste avec les destinataires de chaque email, objet et texte des trois langues modifiés dans le même formulaire, menu « Mot-clé » de l'éditeur, aperçu dans le gabarit de l'email et envoi d'un test depuis la liste ou le formulaire. Les textes des emails sont réécrits ([#593](https://github.com/counteraccro/natheo/issues/593))
- Pages de connexion, de mot de passe oublié et de choix du mot de passe refaites avec le design du nouveau back-office, en clair ou en sombre selon le système, avec un bouton pour afficher le mot de passe saisi ([#593](https://github.com/counteraccro/natheo/issues/593))
- Option « API ouverte » fermée : seuls les tokens publics sont refusés, le back-office n'est plus bloqué ([#593](https://github.com/counteraccro/natheo/issues/593))
- Traductions dans le nouveau back-office : avancement de chaque domaine par langue, clés filtrées par état (à traduire, modifiées, orphelines) et par recherche, valeur française affichée sous chaque champ avec les paramètres à garder. Les textes modifiés sont gardés en base, appliqués sans recharger la page et conservés après une mise à jour du CMS. Chaque clé peut revenir à sa valeur livrée ([#597](https://github.com/counteraccro/natheo/issues/597))

### Déprécié

- API v1, supprimée en 3.0 : ses réponses portent les en-têtes `Deprecation`, `Sunset` et `Link` vers le guide de migration ([#474](https://github.com/counteraccro/natheo/issues/474))

### Corrigé

- Installation : les dossiers inscriptibles absents d'un clone neuf sont créés ([#501](https://github.com/counteraccro/natheo/issues/501))
- Options système : Natheo-Storm, qui provoquait une erreur 500 une fois choisi, est retiré de la liste des thèmes du site public ([#528](https://github.com/counteraccro/natheo/issues/528))
- Site public : le sélecteur de langue mène à la page affichée dans la langue choisie, et à l'accueil quand elle n'y est pas traduite ([#524](https://github.com/counteraccro/natheo/issues/524))
- Éditeur de page : la barre de statut indique « Aucune modification » à l'ouverture au lieu de « Modifications non sauvegardées », dans la langue de l'interface ([#523](https://github.com/counteraccro/natheo/issues/523))
- Back-office : la confirmation avant de quitter une page ne s'affiche plus après une recherche, un filtre, un lien ouvert dans un nouvel onglet ou sur les pages de connexion ; elle couvre désormais le retour du navigateur, le rechargement, la fermeture de l'onglet et les modifications sans saisie (glisser-déposer) ([#542](https://github.com/counteraccro/natheo/issues/542))
- Recherche globale : un contributeur ne trouve plus les comptes du back-office, réservés au super administrateur. Chaque onglet suit le module de ses éléments ([#550](https://github.com/counteraccro/natheo/issues/550))
- Tags : l'unicité d'un libellé et la recherche ne tiennent plus compte de la casse, avec le même résultat sous MySQL et PostgreSQL ; un libellé saisi dans l'éditeur de pages avec une autre casse reprend le tag existant au lieu d'en créer un second ([#563](https://github.com/counteraccro/natheo/issues/563))
- FAQ : deux personnes qui modifient la même FAQ ne s'écrasent plus (réponse 412), et quitter une catégorie ou une question modifiée demande confirmation ([#570](https://github.com/counteraccro/natheo/issues/570))
- FAQ : les titres et réponses vides sont refusés, un contributeur sans droit de désactivation ne peut plus désactiver une catégorie ou une question, et chaque écriture est inscrite au journal des actions ([#570](https://github.com/counteraccro/natheo/issues/570))
- Commentaires : la modération suit la même règle dans le back-office et dans l'API publique (`PATCH /api/v2/comments/{id}`, API v1). Le modérateur et la raison sont enregistrés pour un commentaire modéré et effacés quand il est validé ou remis en attente ([#573](https://github.com/counteraccro/natheo/issues/573))
- Médiathèque : le site ne sert plus les fichiers mis à la corbeille, la suppression définitive efface aussi la miniature, un média utilisé par une page ou une FAQ ne peut plus être supprimé (409) et supprimer un utilisateur garde ses médias. Les images WebP ont une miniature et la recherche fonctionne ([#575](https://github.com/counteraccro/natheo/issues/575))
- Utilisateurs : supprimer un compte ne supprime plus ses pages (landing page comprise), FAQ, menus, révisions et requêtes SQL, qui restent avec l'auteur « Utilisateur supprimé » ; la suppression d'un utilisateur ayant modéré un commentaire n'échoue plus ([#586](https://github.com/counteraccro/natheo/issues/586))
- Le nombre d'éléments par page et la langue choisis dans « Mes options » sont repris après un rechargement de la page ([#594](https://github.com/counteraccro/natheo/issues/594))
- La taille maximale des vidéos vaut 200 Mo sur une installation 2.0 mise à jour, au lieu de 0 qui refusait toute vidéo ([#594](https://github.com/counteraccro/natheo/issues/594))
- L'installation hors mode debug ne charge plus les valeurs de démonstration des options (adresse locale, scripts, liens des réseaux de l'auteur, bandeau de consentement) ([#594](https://github.com/counteraccro/natheo/issues/594))
- Utilisateurs : les emails de désactivation et de réactivation du compte partent quand un administrateur change l'état d'un compte ([#593](https://github.com/counteraccro/natheo/issues/593))

### Sécurité

- Sessions API d'un utilisateur révoquées au changement de mot de passe et à la désactivation du compte ([#505](https://github.com/counteraccro/natheo/issues/505))
- Médiathèque : seul un administrateur modifie, déplace, met à la corbeille ou supprime les médias et dossiers d'un autre utilisateur, et les écritures passent par l'API d'administration ([#575](https://github.com/counteraccro/natheo/issues/575))
- Les scripts du site public, les options de l'API, la suppression des données et le journal des modifications de la base sont réservés au super administrateur, et un administrateur ne les voit plus dans les options système ([#594](https://github.com/counteraccro/natheo/issues/594))
- Choix du mot de passe par lien : les tentatives sont limitées par adresse IP, les sessions ouvertes de l'utilisateur sont fermées à l'enregistrement et la page d'un lien expiré n'envoie plus son adresse aux autres sites ([#593](https://github.com/counteraccro/natheo/issues/593))
- Connexion au back-office limitée à 5 tentatives par quart d'heure pour un même identifiant ([#593](https://github.com/counteraccro/natheo/issues/593))

## [2.0.1] - 2026-11-07

### Corrigé

- Liens du README vers la documentation d'installation, de configuration de la base de données et d'installation en production

## [2.0.0] - 2026-11-07

### Rupture

- Nouveau schéma de base de données : pas de migration automatique depuis la V1, une nouvelle installation est nécessaire
- PHP 8.4 minimum, MySQL 8.2, MariaDB 10.11 ou PostgreSQL 15.2

### Ajouté

- Support de PostgreSQL à côté de MySQL / MariaDB, avec des migrations Doctrine dédiées à chaque plateforme
- Mise à jour du schéma par migrations Doctrine à partir de cette version
- Interface entièrement traduite en anglais et en espagnol, clés de traduction contrôlées par les tests

### Modifié

- Interface d'administration harmonisée sur tous les écrans : en-têtes de page, boutons, onglets, barre latérale et messages
- Code réorganisé par rôle (services, enums, factories…), dossiers `Utils` supprimés

### Supprimé

- Bootstrap, remplacé par Tailwind CSS

### Sécurité

- Audit de tous les modules (contenus, système, outils, API, site public) : échappement des grilles, protection CSRF des actions AJAX, droits par contenu ([GHSA-m6wx-pj44-98rm](https://github.com/counteraccro/natheo/security/advisories/GHSA-m6wx-pj44-98rm), [GHSA-6qw2-2pv6-qjx7](https://github.com/counteraccro/natheo/security/advisories/GHSA-6qw2-2pv6-qjx7))

## [2.0.0-beta.2] - 2026-10-13

### Corrigé

- Corrections issues de l'audit des modules : médiathèque, pages, recherche globale, options avancées, base de données, utilisateurs, options système, barre latérale, traductions, emails, logs, tokens d'API, éditeur, API et site public

### Modifié

- Passage à Symfony 8.1.8

## [2.0.0-beta.1] - 2026-09-06

### Ajouté

- Nouveau back-office en Tailwind CSS 4 (Flowbite), avec mode sombre et thèmes de couleur
- Composants Vue 3 de l'administration écrits en TypeScript
- Tableau de bord avec statistiques et blocs configurables
- Nouvel assistant d'installation et commandes console (`natheo:install`, `natheo:translations:update`)

### Modifié

- Refonte de tous les écrans de l'administration : authentification, tags, options système, recherche globale, utilisateurs, notifications, tokens d'API, traductions, logs, options avancées, SQL, base de données, emails, FAQ, médiathèque, commentaires, menus et pages
- Passage à Symfony 8.1 et Vite 8, typage strict sur tout le projet

### Corrigé

- Compatibilité MariaDB et affichage selon les rôles (boutons de l'en-tête, blocs du tableau de bord)

### Sécurité

- Suppression sécurisée de la base, corrections de path traversal et d'injection SQL sur le tri

## [1.0.0] - 2025-10-07

### Modifié

- Passage de Webpack Encore à Vite, code formaté avec Prettier
- Passage à Symfony 7.3.4

### Corrigé

- Modale de l'éditeur avec plusieurs éditeurs sur une page, test d'envoi d'email

## [1.0.0-beta.2] - 2025-09-10

### Ajouté

- Thème public Natheo-Horizon : structure, en-tête, menus horizontal et vertical, pied de page, fil d'Ariane, SEO, sitemap, contenu des pages, compte utilisateur et commentaires
- Nouvelles options système

### Corrigé

- API : le menu par défaut était renvoyé même lorsqu'il ne devait pas l'être

## [1.0.0-beta.1] - 2025-06-18

Première version publique (republiée en `1.0.0-beta.1.0.1` pour corriger le numéro de version affiché).

### Ajouté

- Gestion des pages (contenus, prévisualisation), des menus, des FAQ, des tags, des commentaires et de la médiathèque
- Administration : utilisateurs, options système et avancées, traductions, logs, emails, gestionnaire SQL et de base de données
- API v1 (pages, menus, commentaires, options système) avec tokens d'API
- Installation du CMS, compatibilité MySQL, surcharge des contrôleurs
- Tests unitaires

[Non publié]: https://github.com/counteraccro/natheo/compare/v2.0.1...HEAD
[2.0.1]: https://github.com/counteraccro/natheo/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/counteraccro/natheo/compare/v2.0.0-beta.2...v2.0.0
[2.0.0-beta.2]: https://github.com/counteraccro/natheo/compare/v2.0.0-beta.1...v2.0.0-beta.2
[2.0.0-beta.1]: https://github.com/counteraccro/natheo/compare/v1.0.0...v2.0.0-beta.1
[1.0.0]: https://github.com/counteraccro/natheo/compare/v1.0.0-beta.2...v1.0.0
[1.0.0-beta.2]: https://github.com/counteraccro/natheo/compare/v1.0.0-beta.1...v1.0.0-beta.2
[1.0.0-beta.1]: https://github.com/counteraccro/natheo/releases/tag/v1.0.0-beta.1
