<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de modification d'un dossier de la médiathèque, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Validator\Admin\Content\Media\ValidMediaFolderInput;

#[ValidMediaFolderInput]
final class UpdateMediaFolderInput
{
    public ?string $name = null;

    /**
     * true met le dossier à la corbeille avec son contenu, false le restaure
     */
    public ?bool $trashed = null;

    private ?AdminMediaFolder $parent = null;

    private bool $parentSent = false;

    /**
     * Dossier parent par son IRI, null pour la racine
     * @return AdminMediaFolder|null
     */
    public function getParent(): ?AdminMediaFolder
    {
        return $this->parent;
    }

    /**
     * @param AdminMediaFolder|null $parent
     * @return void
     */
    public function setParent(?AdminMediaFolder $parent): void
    {
        $this->parent = $parent;
        $this->parentSent = true;
    }

    /**
     * Vrai quand parent est envoyé, même à null
     * @return bool
     */
    public function isParentSent(): bool
    {
        return $this->parentSent;
    }
}
