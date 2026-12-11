<?php

declare(strict_types=1);
/**
 * Test de MediaStorageConfigResolver
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Service\Global\Media;

use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Global\Media\MediaStorageConfigResolver;
use App\Tests\AppWebTestCase;

class MediaStorageConfigResolverTest extends AppWebTestCase
{
    /**
     * Les dossiers de test sont utilisés quel que soit media_path, media_url préfixe les URL
     * @return void
     */
    public function testResolveInTestEnvironment(): void
    {
        $this->setSystemOption(SystemOption::MEDIA_PATH, 'medias');
        $this->setSystemOption(SystemOption::MEDIA_URL, 'https://site.fr/');
        $projectDir = $this->container->getParameter('kernel.project_dir');

        $config = (new MediaStorageConfigResolver(
            $this->container->get(SystemOptions::class),
            $projectDir,
            'test',
        ))->resolve();

        $this->assertSame($projectDir . '/public/assets/natheotheque-test', $config->storageRoot);
        $this->assertSame($projectDir . '/var/media-trash-test', $config->trashRoot);
        $this->assertSame('https://site.fr/assets/natheotheque-test/2026/11/a.png', $config->url('2026/11/a.png'));
    }

    /**
     * Hors test, media_path donne le dossier, sans remonter au-dessus du dossier public
     * @return void
     */
    public function testResolveFolderFromOption(): void
    {
        $this->setSystemOption(SystemOption::MEDIA_PATH, '../../medias/');
        $this->setSystemOption(SystemOption::MEDIA_URL, '');

        $config = (new MediaStorageConfigResolver(
            $this->container->get(SystemOptions::class),
            '/projet',
            'prod',
        ))->resolve();

        $this->assertSame('/projet/public/assets/medias', $config->storageRoot);
        $this->assertSame('/projet/var/media-trash', $config->trashRoot);
        $this->assertSame('/assets/medias/2026/11/a.png', $config->url('2026/11/a.png'));
    }
}
