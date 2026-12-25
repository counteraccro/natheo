<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Test CarouselController
 */

namespace App\Tests\Controller\Admin\Content;

use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Front\Template;
use App\Tests\AppWebTestCase;

class CarouselControllerTest extends AppWebTestCase
{
    /**
     * Test méthode preview() : aperçu au rendu du thème actif dans chaque langue, sans les scripts du site
     * @return void
     */
    public function testPreview(): void
    {
        $this->checkNoAccess('admin_carousel_preview', ['locale' => 'fr']);
        $this->setSystemOption(SystemOption::SCRIPT_HEAD, '<script>window.scriptSite = true;</script>');

        $this->client->loginUser($this->createUserContributeur(), 'admin');
        foreach ($this->locales as $locale) {
            $this->client->request('GET', $this->router->generate('admin_carousel_preview', ['locale' => $locale]));
            $this->assertResponseIsSuccessful();
            $this->assertResponseHeaderSame('X-Robots-Tag', 'noindex');
            $content = (string) $this->client->getResponse()->getContent();
            $this->assertStringNotContainsString('scriptSite', $content);
            $this->assertSelectorExists('html[lang="' . $locale . '"][data-front-theme="natheo_horizon"]');
            $this->assertStringContainsString('Front/NatheoHorizon/CarouselPreview', $content);
        }

        $this->setSystemOption(SystemOption::SITE_THEME, Template::NATHEO_STORM->value);
        $this->client->request('GET', $this->router->generate('admin_carousel_preview', ['locale' => 'fr']));
        $this->assertStringContainsString(
            'Front/StormFront/CarouselPreview',
            (string) $this->client->getResponse()->getContent(),
        );
    }
}
