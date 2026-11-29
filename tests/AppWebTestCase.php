<?php

declare(strict_types=1);
namespace App\Tests;

use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\Helper\Fixtures\FixturesTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Routing\Router;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppWebTestCase extends WebTestCase
{
    use FixturesTrait;

    /**
     * @var Container
     */
    protected Container $container;

    /**
     * @var KernelBrowser
     */
    protected KernelBrowser $client;

    /**
     * @var mixed|object|Container|null
     */
    protected Router $router;

    /**
     * @var mixed|object|Container|null
     */
    protected TranslatorInterface $translator;

    protected array $locales = ['fr', 'es', 'en'];

    public function setUp(): void
    {
        $this->client = static::createClient(['configure_container' => $this->useContainer(...)]);
        $this->useContainer(static::getContainer());

        $this->client->request('GET', '/', parameters: ['_locale' => 'fr']);
        $session = $this->client->getRequest()->getSession();
        $session->set('_locale', 'fr');

        $this->generateDefaultOptionSystem();
        // La base est remise à zéro après chaque test, le cache des modules désactivés non
        $this->container->get(CacheInterface::class)->delete(ModuleActivationService::CACHE_KEY);
    }

    /**
     * Reprend les services du conteneur courant, celui d'avant un redémarrage du kernel étant vidé à son arrêt
     * @param Container $container
     * @return void
     */
    private function useContainer(Container $container): void
    {
        $this->container = $container;
        $this->router = $container->get('router');
        $this->translator = $container->get(TranslatorInterface::class);
        $this->em = $container->get('doctrine')->getManager();
    }

    /**
     * Retourne le dernier mail envoyé, les assertions du mailer voyant ceux de toutes les requêtes du test
     * @return RawMessage|null
     */
    protected function getLastMailerMessage(): ?RawMessage
    {
        $messages = self::getMailerMessages();
        return $messages === [] ? null : end($messages);
    }

    /**
     * Génère l'URL d'une route dont un paramètre contient des segments « . » ou « .. », que le générateur d'URL refuse.
     * Ces segments sont encodés (%2E), comme le faisait le générateur avant Symfony 8.2
     * @param string $route
     * @param string $name Nom du paramètre contenant les segments
     * @param string $value Valeur du paramètre
     * @param array $params Autres paramètres de la route
     * @return string
     */
    protected function generateUrlWithDotSegments(string $route, string $name, string $value, array $params = []): string
    {
        $placeholder = 'dot-segments-placeholder';
        $segments = array_map(
            fn(string $segment) => in_array($segment, ['.', '..'], true) ? str_replace('.', '%2E', $segment) : $segment,
            explode('/', $value),
        );

        return str_replace(
            $placeholder,
            implode('/', $segments),
            $this->router->generate($route, [$name => $placeholder] + $params),
        );
    }

    /**
     * Vérifie si le user n'a pas accès à la route définie. Si le user est null, utilise le user avec le role ROLE_USER
     * @param string $route
     * @param array $params
     * @param string $methode
     * @param null $user
     * @param string $firewall
     * @return void
     */
    public function checkNoAccess(
        string $route,
        array $params = [],
        string $methode = 'GET',
        $user = null,
        string $firewall = 'admin',
    ): void {
        if ($user === null) {
            $user = $this->createUser();
        }
        $this->generateDefaultOptionUser($user);

        $this->client->loginUser($user, $firewall);
        $this->client->request($methode, $this->router->generate($route, $params));

        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * Supprime me cache en fonction d'une clée
     * @param string $key
     * @return void
     */
    public function clearCacheByKey(string $key): void
    {
        $cache = $this->getContainer()->get(CacheInterface::class);
        $cache->delete($key);
    }

    /**
     * Vérifie que le <head> de la page courante restaure le thème (theme_init.html.twig) avant les feuilles de style
     * @return void
     */
    public function assertThemeInitBeforeStylesheets(): void
    {
        $head = $this->client->getCrawler()->filter('head');
        $this->assertCount(1, $head->filter('script#theme-init'));

        $html = $head->html();
        $stylesheet = strpos($html, 'rel="stylesheet"');
        if ($stylesheet !== false) {
            $this->assertLessThan($stylesheet, strpos($html, 'id="theme-init"'));
        }
    }
}
