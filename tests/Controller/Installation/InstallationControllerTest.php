<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Page d'installation et redirections avant et après l'installation
 */

namespace App\Tests\Controller\Installation;

use App\Tests\AppWebTestCase;
use App\Tests\Helper\Installation\NotInstalledTrait;

class InstallationControllerTest extends AppWebTestCase
{
    use NotInstalledTrait;

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->stopNotInstalled();
    }

    /**
     * Site installé : page et API d'installation absentes
     * @return void
     */
    public function testInstalled(): void
    {
        $this->client->request('GET', '/fr/installation');
        $this->assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/api/v2/installation');
        $this->assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/api/v2/installation/steps/finish');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Site non installé : pages redirigées dans la langue de l'adresse ou du navigateur, API indisponible
     * @return void
     */
    public function testRedirections(): void
    {
        $this->restartNotInstalled();

        $this->client->request('GET', '/', server: ['HTTP_ACCEPT_LANGUAGE' => 'es-ES,es;q=0.9']);
        $this->assertResponseRedirects('/es/installation');
        $this->client->request('GET', '/', server: ['HTTP_ACCEPT_LANGUAGE' => 'de']);
        $this->assertResponseRedirects('/fr/installation');
        $this->client->request('GET', '/en/admin/login', server: ['HTTP_ACCEPT_LANGUAGE' => 'es']);
        $this->assertResponseRedirects('/en/installation');

        foreach (['/api/v2/info', '/api/v1/page/find'] as $path) {
            $this->client->request('GET', $path);
            $this->assertResponseStatusCodeSame(503, $path);
        }
    }

    /**
     * Textes des trois langues, commandes à programmer et adresses de connexion
     * @return void
     */
    public function testPage(): void
    {
        $this->restartNotInstalled();
        $crawler = $this->client->request('GET', '/en/installation');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('html[lang="en"]');
        $this->assertStringContainsString(
            "'nonce-",
            (string) $this->client->getResponse()->headers->get('Content-Security-Policy'),
        );

        $bootstrap = json_decode($crawler->filter('#install-bootstrap')->text(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('en', $bootstrap['locale']);
        $this->assertSame('/api/v2', $bootstrap['api']);
        $this->assertSame(['mysql' => 'MySQL / MariaDB', 'postgresql' => 'PostgreSQL'], $bootstrap['databaseServers']);
        $this->assertEqualsCanonicalizing($this->locales, array_keys($bootstrap['languages']));
        foreach ($bootstrap['languages'] as $locale => $language) {
            $this->assertArrayHasKey('installation.checks.title', $language['messages']['installation']);
            $this->assertNotEmpty($language['messages']['admin_ui']);
            $this->assertSame('/' . $locale . '/installation', $language['urls']['page']);
            $this->assertSame('/' . $locale . '/admin/login', $language['urls']['login']);
            $this->assertContains(
                'php bin/console messenger:consume async',
                array_column($language['commands'], 'line'),
            );
            $this->assertSame([], array_diff(array_column($language['commands'], 'usage'), ['worker', 'schedule']));
        }
        $this->assertSame('Français', $bootstrap['languages']['fr']['name']);
    }

    /**
     * La page ne lit pas une session ouverte avant la suppression de la base
     * @return void
     */
    public function testPageIgnoresSession(): void
    {
        $this->restartNotInstalled();
        $this->client->request('GET', '/fr/installation');
        $this->assertResponseIsSuccessful();
        $context = static::getContainer()
            ->get('security.firewall.map')
            ->getFirewallConfig($this->client->getRequest());
        $this->assertSame('installation', $context?->getName());
        $this->assertFalse($context->isSecurityEnabled());
    }

    /**
     * @return void
     */
    private function restartNotInstalled(): void
    {
        static::ensureKernelShutdown();
        $this->startNotInstalled();
        $this->client = static::createClient();
    }
}
