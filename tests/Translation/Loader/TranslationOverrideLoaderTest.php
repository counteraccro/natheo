<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests du chargeur des traductions modifiées depuis le back-office
 */

namespace App\Tests\Translation\Loader;

use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use App\Tests\AppWebTestCase;
use App\Translation\Loader\TranslationOverrideLoader;

class TranslationOverrideLoaderTest extends AppWebTestCase
{
    /**
     * Surcharges de la langue rangées dans le domaine ICU de leur fichier livré, ou dans le domaine simple
     * @return void
     */
    public function testLoad(): void
    {
        $this->createTranslationOverride();
        $this->createTranslationOverride([
            'domain' => 'validators',
            'key' => 'This value is not valid.',
            'value' => 'No',
        ]);
        $this->createTranslationOverride(['locale' => 'es', 'value' => 'Otro']);

        $catalogue = $this->container
            ->get(TranslationOverrideLoader::class)
            ->load(TranslationOverrideLoader::RESOURCE, 'en');

        $this->assertSame(['tag.error.not_found' => 'This tag is gone.'], $catalogue->all('tag+intl-icu'));
        $this->assertSame(['This value is not valid.' => 'No'], $catalogue->all('validators'));
        $this->assertSame([], $catalogue->all('validators+intl-icu'));
    }

    /**
     * Ressource déclarée au traducteur après les fichiers livrés, pour chaque langue du site
     * @return void
     */
    public function testRegisteredAfterFiles(): void
    {
        $this->createTranslationOverride(['value' => 'Gone {x}']);
        $this->container->get(ApiAdminTranslationService::class)->clearTranslationCache();
        self::ensureKernelShutdown();
        $translator = static::createClient()->getContainer()->get('translator');

        $this->assertSame('Gone ok', $translator->trans('tag.error.not_found', ['x' => 'ok'], 'tag', 'en'));
        $this->assertNotSame('This tag is gone.', $translator->trans('tag.error.not_found', [], 'tag', 'fr'));
    }

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        static::getContainer()->get(ApiAdminTranslationService::class)->clearTranslationCache();
        parent::tearDown();
    }
}
