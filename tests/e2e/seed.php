<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.11
 * Données des tests de bout en bout : options du site, emails, tokens par défaut, comptes de accounts.json, compte et
 * lien de password-reset.json, tags, FAQ, commentaires, médias, carrousel, menus, notifications et logs des parcours
 */

use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Global\Notification\Notification as NotificationKey;
use App\Enum\Admin\Global\Notification\NotificationKeyConfig;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\User\UserDataKey;
use App\Kernel;
use App\Service\Admin\System\User\UserDataService;
use App\Service\Api\Installation\InstallationDataService;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;
use App\Tests\Helper\Fixtures\FixturesTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;

// bootEnv() lit APP_ENV : sans lui, les variables de .env.local (base de dev) seraient chargées
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
putenv('APP_ENV=test');
require dirname(__DIR__) . '/bootstrap.php';

$kernel = new Kernel('test', true);
$kernel->boot();

$database = (string) $kernel->getContainer()->get('doctrine')->getConnection()->getDatabase();
if (!str_ends_with($database, '_test')) {
    fwrite(
        STDERR,
        'Base « ' . $database . ' » refusée : les données de bout en bout ne vont que dans une base *_test' . PHP_EOL,
    );
    exit(1);
}

$seeder = new class ($kernel->getContainer()->get('test.service_container')) {
    use FixturesTrait;

    protected array $locales = ['fr', 'en', 'es'];

    public function __construct(protected ContainerInterface $container)
    {
        $this->em = $container->get('doctrine')->getManager();
    }

    /**
     * @param array<string, array{email: string, login: string, password: string, role: string}> $accounts
     * @param array{email: string, login: string, password: string, role: string, key: string} $passwordReset
     * @return void
     */
    public function run(array $accounts, array $passwordReset): void
    {
        $this->generateDefaultOptionSystem();
        $this->generateDefaultMails();
        $this->container->get(InstallationDataService::class)->createApiTokens();

        $users = [];
        foreach ($accounts as $key => $account) {
            $users[$key] = $this->createUser([
                'email' => $account['email'],
                'login' => $account['login'],
                'password' => $account['password'],
                'roles' => [$account['role']],
                'avatar' => null,
            ]);
        }

        $this->createPasswordReset($passwordReset);

        $used = $this->createTagWithLabels($users['contributor'], '#1d6fa5', ['Actualité', 'News', 'Noticias']);
        $this->createPageTag($this->createPage($users['contributor'], ['disabled' => false]), $used);
        $this->createTagWithLabels($users['contributor'], '#2f8a4c', ['Tutoriel', 'Tutorial', 'Tutorial ES']);
        $this->createTagWithLabels($users['admin'], '#9e2e2e', ['Archive', 'Archive EN', 'Archivo'], true);

        $usedFaq = $this->createFaqWithTree($users['contributor'], 'FAQ Produit', [
            'Achat' => ['Délai de livraison ?', 'Retour possible ?'],
            'Paiement' => ['Moyens de paiement ?'],
        ]);
        $this->createPageContent($this->createPage($users['contributor'], ['disabled' => false]), [
            'type' => PageContentType::FAQ->value,
            'typeId' => $usedFaq->getId(),
        ]);
        $this->createFaqWithTree($users['admin'], 'FAQ Interne', ['Équipe' => ['Qui contacter ?']]);
        // Une question par thème du back-office : chaque projet enregistre sa vidéo dans la sienne
        $this->createFaqWithTree($users['admin'], 'FAQ Vidéo', ['Médias' => ['Question vidéo', 'Question vidéo A']]);

        // Une question par thème du back-office, qui reçoit un carrousel
        $this->createFaqWithTree($users['admin'], 'FAQ Illustrée', [
            'Images' => ['Question carrousel', 'Question carrousel A'],
        ]);

        $this->createComments($users['contributor']);
        $this->createMedias($users['admin'], $users['contributor']);
        $this->createMenus($users['admin']);
        // Une page à archiver par thème du back-office
        $this->createTitledPage($users['admin'], 'Archivage Studio', 'archivage-studio');
        $this->createTitledPage($users['admin'], 'Archivage Atelier', 'archivage-atelier');
        $this->createCodePage($users['admin']);
        $this->createNotifications($users['admin']);
        $this->createLogs($used, $users['admin'], $users['contributor']);
        $this->createBackups();
        $this->createEnvDirectory();
    }

    /**
     * Dossier du fichier .env.local de test : sans lui, l'effacement de la base est verrouillé
     * @return void
     */
    private function createEnvDirectory(): void
    {
        (new Filesystem())->mkdir($this->container->getParameter('app.env_directory'));
    }

    /**
     * Une sauvegarde SQL par thème du back-office, que chaque projet télécharge puis supprime
     * @return void
     */
    private function createBackups(): void
    {
        $directory = $this->container->getParameter('app.dump_directory');
        foreach (['e2e_studio', 'e2e_atelier'] as $name) {
            (new Filesystem())->dumpFile($directory . $name . '.sql', "-- Sauvegarde e2e\n");
        }
    }

    /**
     * Un fichier de log par thème du back-office, deux actions dans le journal
     * @param Tag $tag
     * @param User $admin
     * @param User $contributor
     * @return void
     */
    private function createLogs(Tag $tag, User $admin, User $contributor): void
    {
        $lines = '';
        foreach (['INFO' => 'Import e2e terminé', 'ERROR' => 'Import e2e en échec'] as $level => $message) {
            $lines .=
                json_encode(
                    ['message' => $message, 'level_name' => $level, 'datetime' => date('c')],
                    JSON_UNESCAPED_UNICODE,
                ) . "\n";
        }
        foreach (['e2estudio', 'e2eatelier'] as $name) {
            (new Filesystem())->dumpFile($this->container->get('kernel')->getLogDir() . '/' . $name . '.log', $lines);
        }

        $this->createActionLog([
            'user' => $admin,
            'resourceId' => (string) $tag->getId(),
            'label' => 'Journal e2e modifié',
            'changes' => ['color', 'translations.en.label'],
        ]);
        $this->createActionLog([
            'user' => $contributor,
            'action' => 'delete',
            'resourceId' => '999999',
            'label' => 'Journal e2e supprimé',
        ]);
        $this->createBackgroundTask(['label' => 'Email e2e envoyé']);
        $this->createBackgroundTask([
            'type' => BackgroundTaskType::DATABASE_BACKUP,
            'label' => 'e2e-echec.sql',
            'status' => BackgroundTaskStatus::FAILED,
            'source' => BackgroundTaskSource::VISIT,
            'error' => 'Disque plein e2e',
        ]);
    }

    /**
     * Compte qui a demandé un nouveau mot de passe, avec la clé connue de son lien
     * @param array{email: string, login: string, password: string, role: string, key: string} $account
     * @return void
     */
    private function createPasswordReset(array $account): void
    {
        $user = $this->createUser([
            'email' => $account['email'],
            'login' => $account['login'],
            'password' => $account['password'],
            'roles' => [$account['role']],
            'avatar' => null,
        ]);
        $userData = $user->setUserDataValue(
            UserDataKey::RESET_PASSWORD->value,
            UserDataService::hashResetPasswordKey($account['key']),
        );
        $this->em->persist($userData);
        $this->em->flush();
    }

    /**
     * Notifications non lues de l'administrateur, en double (suffixe « Studio » ou « Atelier »), un jeu par projet
     * @param User $admin
     * @return void
     */
    private function createNotifications(User $admin): void
    {
        foreach (['Studio', 'Atelier'] as $suffix) {
            foreach ([NotificationKey::NEW_COMMENT, NotificationKey::SELF_DISABLED] as $key) {
                $config = NotificationKey::getNotification($key->value);
                $parameters =
                    $key === NotificationKey::NEW_COMMENT
                        ? [
                            'author' => 'Elsa ' . $suffix,
                            'status' => 'En attente',
                            'page' => 'Page commentée fr',
                            'id' => '',
                        ]
                        : ['login' => 'compte-' . strtolower($suffix)];
                $this->createNotification($admin, [
                    'title' => $config[NotificationKeyConfig::TITLE->value],
                    'content' => $config[NotificationKeyConfig::CONTENT->value],
                    'level' => $config[NotificationKeyConfig::LEVEL->value],
                    'category' => $config[NotificationKeyConfig::CATEGORY->value],
                    'parameters' => json_encode($parameters),
                    'read' => false,
                ]);
            }
        }
    }

    /**
     * Menus des parcours : menu du haut de page par défaut avec un élément, pages publiées à mettre dans un menu
     * @param User $admin
     * @return void
     */
    private function createMenus(User $admin): void
    {
        $home = $this->createTitledPage($admin, 'Accueil du parcours', 'accueil-parcours');
        $this->createTitledPage($admin, 'Page à rattacher', 'page-a-rattacher');

        $menu = $this->createMenu($admin, [
            'name' => 'Menu principal',
            'type' => MenuType::HEADER_MENU_DEROULANT->value,
            'position' => MenuPosition::POSITION_HEADER->value,
            'defaultMenu' => true,
            'disabled' => false,
        ]);
        $element = $this->createMenuElement($menu, page: $home, customData: ['disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createMenuElementTranslation($element, [
                'locale' => $locale,
                'textLink' => 'Accueil',
                'externalLink' => null,
            ]);
        }
    }

    /**
     * Page publiée au même titre dans chaque langue
     * @param User $user
     * @param string $title
     * @param string $slug
     * @return Page
     */
    private function createTitledPage(User $user, string $title, string $slug): Page
    {
        $page = $this->createPage($user, ['disabled' => false, 'category' => 1]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, [
                'locale' => $locale,
                'titre' => $title,
                'url' => $slug . '-' . $locale,
            ]);
        }
        return $page;
    }

    /**
     * Page dont le texte a un code plus large qu'un écran de mobile : en ligne, dans un tableau et dans un bloc
     * @param User $user
     * @return void
     */
    private function createCodePage(User $user): void
    {
        $code = 'DATABASE_URL=' . str_repeat('abcdefghij', 10);
        $content = $this->createPageContent($this->createTitledPage($user, 'Code long', 'code-long'), [
            'type' => PageContentType::TEXT->value,
        ]);
        foreach ($this->locales as $locale) {
            $this->createPageContentTranslation($content, [
                'locale' => $locale,
                'text' =>
                    "Variable `$code` à renseigner.\n\n| Variable | Rôle |\n|---|---|\n| `$code` | Base de données |" .
                    "\n\n```\n$code\n```",
            ]);
        }
    }

    /**
     * Médias des parcours : un dossier, une image utilisée par une page pour chaque projet, une image de
     * l'administrateur que le contributeur consulte
     * @param User $admin
     * @param User $contributor
     * @return void
     */
    private function createMedias(User $admin, User $contributor): void
    {
        // Adresses sans hôte : les fichiers sont servis par le serveur des tests
        $this->setSystemOption(SystemOption::MEDIA_URL, '');
        $this->clearMediaStorage();
        $folder = $this->createMediaFolder(null, $admin, ['name' => 'Photos']);
        $this->createTitledMedia($folder, $admin, 'Photo partagée', [10, 120, 200]);
        foreach (['Logo utilisé', 'Logo utilisé A'] as $i => $title) {
            $used = $this->createTitledMedia(null, $admin, $title, [200, 40 + $i, 40]);
            $url = $this->container->get(MediaUrlBuilder::class)->url((string) $used->getPath());
            $this->createPage($contributor, ['disabled' => false, 'headerImg' => $url]);
        }
        $this->createVideo($this->createMediaFolder(null, $admin, ['name' => 'Vidéos']), $admin);

        $first = $this->createTitledMedia($folder, $admin, 'Vue du port', [20, 90, 160]);
        $second = $this->createTitledMedia($folder, $admin, 'Vue du phare', [160, 90, 20]);
        $carousel = $this->createCarousel($admin, 'Carrousel Interne', [$first, $second]);
        $this->createCarouselCaption($carousel->getCarouselImages()->first(), 'Le port au matin');
    }

    /**
     * Vidéo de démonstration avec sa couverture, dimensions et durée données comme le ferait le navigateur
     * @param MediaFolder $folder
     * @param User $user
     * @return void
     */
    private function createVideo(MediaFolder $folder, User $user): void
    {
        $source = dirname(__DIR__, 2) . '/public/assets/fixtures/natheo-logo-animation';
        $media = $this->createMedia(
            $folder,
            $user,
            ['width' => 1280, 'height' => 720, 'duration' => 10, 'hasThumbnail' => true],
            (string) file_get_contents($source . '.mp4'),
            'logo-anime.mp4',
        );
        $this->container->get(MediaStorage::class)->storeCover((string) $media->getPath(), $source . '-cover.jpg');
        $media->getMediaTranslations()->first()->setTitle('Logo animé');
        $this->em->flush();
    }

    /**
     * Image d'une couleur unie (le fichier est unique par couleur), titrée en français
     * @param MediaFolder|null $folder
     * @param User $user
     * @param string $title
     * @param int[] $rgb
     * @return Media
     */
    private function createTitledMedia(?MediaFolder $folder, User $user, string $title, array $rgb): Media
    {
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]));
        ob_start();
        imagepng($image);
        $media = $this->createMedia($folder, $user, [], (string) ob_get_clean(), $title . '.png');
        $media->getMediaTranslations()->first()->setTitle($title);
        $this->em->flush();
        return $media;
    }

    /**
     * Page publiée et ses commentaires, chaque auteur en double (suffixe « Studio » ou « Atelier »), un par projet
     * @param User $user
     * @return void
     */
    private function createComments(User $user): void
    {
        $page = $this->createPage($user, ['disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale, 'titre' => 'Page commentée ' . $locale]);
        }
        $comments = [
            'Alice' => CommentStatus::WAIT_VALIDATION,
            'Bruno' => CommentStatus::WAIT_VALIDATION,
            'Chloé' => CommentStatus::VALIDATE,
            'Denis' => CommentStatus::VALIDATE,
        ];
        foreach ($comments as $author => $status) {
            foreach ([$author . ' Studio', $author . ' Atelier'] as $name) {
                $this->createComment($page, null, [
                    'author' => $name,
                    'comment' => 'Commentaire de ' . $name,
                    'status' => $status->value,
                ]);
            }
        }
    }

    /**
     * FAQ active, ses catégories et leurs questions, textes français repris en anglais et en espagnol avec le suffixe
     * de la langue
     * @param User $user
     * @param string $title
     * @param array<string, string[]> $tree titre de catégorie => titres de ses questions
     * @return Faq
     */
    private function createFaqWithTree(User $user, string $title, array $tree): Faq
    {
        $text = fn(string $value, string $locale): string => $locale === 'fr' ? $value : $value . ' ' . $locale;
        $faq = $this->createFaq($user, ['disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createFaqTranslation($faq, ['locale' => $locale, 'title' => $text($title, $locale)]);
        }
        $position = 1;
        foreach ($tree as $categoryTitle => $questions) {
            $category = $this->createFaqCategory($faq, ['renderOrder' => $position++, 'disabled' => false]);
            foreach ($this->locales as $locale) {
                $this->createFaqCategoryTranslation($category, [
                    'locale' => $locale,
                    'title' => $text($categoryTitle, $locale),
                ]);
            }
            foreach (array_values($questions) as $i => $questionTitle) {
                $question = $this->createFaqQuestion($category, ['renderOrder' => $i + 1, 'disabled' => false]);
                foreach ($this->locales as $locale) {
                    $this->createFaqQuestionTranslation($question, [
                        'locale' => $locale,
                        'title' => $text($questionTitle, $locale),
                        'answer' => $text('Réponse à « ' . $questionTitle . ' »', $locale),
                    ]);
                }
            }
        }
        return $faq;
    }

    /**
     * @param User $user
     * @param string $color
     * @param string[] $labels libellés fr, en, es
     * @param bool $disabled
     * @return Tag
     */
    private function createTagWithLabels(User $user, string $color, array $labels, bool $disabled = false): Tag
    {
        $tag = $this->createTag($user, ['color' => $color, 'disabled' => $disabled]);
        foreach ($this->locales as $i => $locale) {
            $this->createTagTranslation($tag, ['locale' => $locale, 'label' => $labels[$i]]);
        }
        return $tag;
    }
};

$seeder->run(
    json_decode((string) file_get_contents(__DIR__ . '/accounts.json'), true, flags: JSON_THROW_ON_ERROR),
    json_decode((string) file_get_contents(__DIR__ . '/password-reset.json'), true, flags: JSON_THROW_ON_ERROR),
);
$kernel->shutdown();
