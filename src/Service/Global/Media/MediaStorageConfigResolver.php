<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Emplacements du stockage des médias lus dans les options système
 */

namespace App\Service\Global\Media;

use App\Dto\Media\MediaStorageConfig;
use App\Enum\Admin\Content\Media\MediaFolderPath;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class MediaStorageConfigResolver
{
    private ?MediaStorageConfig $config = null;

    public function __construct(
        private readonly SystemOptions $systemOptions,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {}

    /**
     * Emplacements du stockage, lus une fois par requête ; l'environnement de test a ses propres dossiers
     * @return MediaStorageConfig
     */
    public function resolve(): MediaStorageConfig
    {
        if ($this->config !== null) {
            return $this->config;
        }

        $folder = implode('/', MediaStorageConfig::segments($this->systemOptions->string(SystemOption::MEDIA_PATH)));
        if ($folder === '') {
            $folder = MediaFolderPath::NAME_DEFAULT_FOLDER_MEDIATHEQUE->value;
        }
        $trash = MediaFolderPath::STORAGE_TRASH_ROOT->value;
        if ($this->environment === 'test') {
            $folder = MediaFolderPath::NAME_DEFAULT_FOLDER_MEDIATHEQUE_TEST->value;
            $trash .= '-test';
        }

        return $this->config = new MediaStorageConfig(
            $this->projectDir . '/' . MediaFolderPath::STORAGE_PUBLIC_ROOT->value . '/' . $folder,
            $this->projectDir . '/' . $trash,
            MediaFolderPath::STORAGE_WEB_ROOT->value . '/' . $folder,
            $this->systemOptions->string(SystemOption::MEDIA_URL),
        );
    }
}
