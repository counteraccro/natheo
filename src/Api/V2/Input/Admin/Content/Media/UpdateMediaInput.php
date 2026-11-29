<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de modification d'un média, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Validator\Admin\Content\Media\ValidMediaInput;

#[ValidMediaInput]
final class UpdateMediaInput
{
    /**
     * Titre et texte alternatif modifiés, une langue absente garde les siens
     * @var MediaTranslationInput[]|null
     */
    public ?array $translations = null;

    /**
     * true met le média à la corbeille, false le restaure
     */
    public ?bool $trashed = null;

    private ?AdminMediaFolder $folder = null;

    private bool $folderSent = false;

    /**
     * Dossier de destination par son IRI, null pour la racine
     * @return AdminMediaFolder|null
     */
    public function getFolder(): ?AdminMediaFolder
    {
        return $this->folder;
    }

    /**
     * @param AdminMediaFolder|null $folder
     * @return void
     */
    public function setFolder(?AdminMediaFolder $folder): void
    {
        $this->folder = $folder;
        $this->folderSent = true;
    }

    /**
     * Vrai quand folder est envoyé, même à null
     * @return bool
     */
    public function isFolderSent(): bool
    {
        return $this->folderSent;
    }
}
