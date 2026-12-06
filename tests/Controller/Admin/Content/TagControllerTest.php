<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Test TagController
 */

namespace App\Tests\Controller\Admin\Content;

use App\Enum\Admin\System\Options\OptionSystem;
use App\Enum\Front\Template;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\AppWebTestCase;

class TagControllerTest extends AppWebTestCase
{
    /**
     * Test méthode preview() : aperçu au rendu du thème actif dans chaque langue, sans les scripts du site
     * @return void
     */
    public function testPreview(): void
    {
        $this->checkNoAccess('admin_tag_preview', ['locale' => 'fr']);
        $optionSystemService = $this->container->get(OptionSystemService::class);
        $optionSystemService->saveValueByKee(
            OptionSystem::OS_FRONT_SCRIPT_TOP->value,
            '<script>window.scriptSite = true;</script>',
        );

        $this->client->loginUser($this->createUserContributeur(), 'admin');
        foreach ($this->locales as $locale) {
            $this->client->request('GET', $this->router->generate('admin_tag_preview', ['locale' => $locale]));
            $this->assertResponseIsSuccessful();
            $this->assertResponseHeaderSame('X-Robots-Tag', 'noindex');
            $content = (string) $this->client->getResponse()->getContent();
            $this->assertStringNotContainsString('scriptSite', $content);
            $this->assertSelectorExists('html[lang="' . $locale . '"][data-front-theme="natheo_horizon"]');
            $this->assertStringContainsString('Front/NatheoHorizon/TagPreview', $content);
        }

        $optionSystemService->saveValueByKee(OptionSystem::OS_THEME_FRONT_SITE->value, Template::NATHEO_STORM->value);
        $this->client->request('GET', $this->router->generate('admin_tag_preview', ['locale' => 'fr']));
        $this->assertStringContainsString(
            'Front/StormFront/TagPreview',
            (string) $this->client->getResponse()->getContent(),
        );
    }
}
