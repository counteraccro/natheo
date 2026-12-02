<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test controller menu
 */

namespace App\Tests\Controller\Admin\Content;

use App\Enum\Admin\System\Options\OptionSystem;
use App\Enum\Front\Template;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\AppWebTestCase;

class MenuControllerTest extends AppWebTestCase
{
    /**
     * Test méthode preview() : accès contributeur, thème actif servi sans scripts du site, aperçu propre à StormFront
     * @return void
     */
    public function testPreview(): void
    {
        $this->checkNoAccess('admin_menu_preview', ['locale' => 'fr']);
        $this->container
            ->get(OptionSystemService::class)
            ->saveValueByKee(OptionSystem::OS_FRONT_SCRIPT_TOP->value, '<script>window.scriptSite = true;</script>');

        $this->client->loginUser($this->createUserContributeur(), 'admin');
        foreach ($this->locales as $locale) {
            $crawler = $this->client->request(
                'GET',
                $this->router->generate('admin_menu_preview', ['locale' => $locale]),
            );
            $this->assertResponseIsSuccessful();
            $this->assertResponseHeaderSame('X-Robots-Tag', 'noindex');
            $this->assertStringNotContainsString('scriptSite', (string) $this->client->getResponse()->getContent());
            $this->assertSelectorExists('html[lang="' . $locale . '"][data-front-theme="natheo_horizon"]');
            $this->assertStringContainsString(
                'Front/NatheoHorizon/MenuPreview',
                (string) $this->client->getResponse()->getContent(),
            );

            $props = json_decode(
                (string) $crawler
                    ->filter('[data-symfony--ux-vue--vue-props-value]')
                    ->attr('data-symfony--ux-vue--vue-props-value'),
                true,
            );
            $this->assertSame($locale, $props['datas']['locale']);
            $this->assertNull($props['datas']['user']);
            $this->assertNull($props['datas']['consent']);
            $this->assertArrayHasKey($locale, $props['urls']['home']);
        }

        $this->client->request('GET', '/admin/fr/menu/preview/de');
        $this->assertResponseStatusCodeSame(404);

        $this->container
            ->get(OptionSystemService::class)
            ->saveValueByKee(OptionSystem::OS_THEME_FRONT_SITE->value, Template::NATHEO_STORM->value);
        $this->client->request('GET', $this->router->generate('admin_menu_preview', ['locale' => 'fr']));
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString(
            'Front/StormFront/MenuPreview',
            (string) $this->client->getResponse()->getContent(),
        );
    }
}
