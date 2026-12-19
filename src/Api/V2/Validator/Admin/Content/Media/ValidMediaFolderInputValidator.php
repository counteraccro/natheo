<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide ValidMediaFolderInput, messages du domaine media rattachés au champ en erreur
 */

namespace App\Api\V2\Validator\Admin\Content\Media;

use App\Api\V2\Input\Admin\Content\Media\CreateMediaFolderInput;
use App\Api\V2\Input\Admin\Content\Media\UpdateMediaFolderInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaFolderService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidMediaFolderInputValidator extends AbstractTranslatedInputValidator
{
    public function __construct(
        private readonly ApiAdminMediaFolderService $folderService,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidMediaFolderInput)) {
            throw new UnexpectedTypeException($constraint, ValidMediaFolderInput::class);
        }
        if ($value instanceof CreateMediaFolderInput) {
            $nameValid = $this->validateName($value->name);
            $parentValid = $this->validateParent($value->parent, null);
            if ($nameValid && $parentValid) {
                $this->validateUnique($value->name, $value->parent?->id, null, 'name');
            }
            return;
        }
        if (!($value instanceof UpdateMediaFolderInput)) {
            return;
        }

        $folder = $this->getEditedFolder();
        if ($folder === null) {
            return;
        }
        $nameValid = $value->name === null || $this->validateName($value->name);
        $parentValid = !$value->isParentSent() || $this->validateParent($value->getParent(), $folder);
        // Un dossier restauré par la même écriture est contrôlé à la place qu'il retrouve
        $restored = $folder->isTrashed() && $value->trashed === false;
        if (
            ($value->name !== null || $value->isParentSent()) &&
            $nameValid &&
            $parentValid &&
            (!$folder->isTrashed() || $restored)
        ) {
            $this->validateUnique(
                $value->name ?? (string) $folder->getName(),
                $value->isParentSent() ? $value->getParent()?->id : $this->restoredParentId($folder),
                $folder->getId(),
                $value->name !== null ? 'name' : 'parent',
            );
        }
    }

    /**
     * Nom non vide, sans barre oblique (chemin de l'archive ZIP), sous la longueur maximale
     * @param string $name
     * @return bool
     */
    private function validateName(string $name): bool
    {
        $name = trim($name);
        if ($name === '') {
            $this->addViolation(t('media.error.folder.name_blank', domain: 'media'), 'name');
            return false;
        }
        if (mb_strlen($name) > ApiAdminMediaFolderService::NAME_MAX_LENGTH) {
            $this->addViolation(
                t('media.error.folder.name_length', ['{max}' => ApiAdminMediaFolderService::NAME_MAX_LENGTH], 'media'),
                'name',
            );
            return false;
        }
        if (preg_match('#[/\\\\]#', $name) === 1) {
            $this->addViolation(t('media.error.folder.name_slash', domain: 'media'), 'name');
            return false;
        }
        return true;
    }

    /**
     * Parent hors corbeille, ni le dossier modifié ni l'un de ses descendants
     * @param AdminMediaFolder|null $parent
     * @param MediaFolder|null $folder dossier modifié, null à la création
     * @return bool
     */
    private function validateParent(?AdminMediaFolder $parent, ?MediaFolder $folder): bool
    {
        if ($parent === null) {
            return true;
        }
        if ($parent->trashed) {
            $this->addViolation(t('media.error.folder_trashed', domain: 'media'), 'parent');
            return false;
        }
        $parentEntity = $folder === null ? null : $this->folderService->find($parent->id);
        if ($parentEntity !== null && $this->folderService->isInSubtree($folder, $parentEntity)) {
            $this->addViolation(t('media.error.folder.parent_descendant', domain: 'media'), 'parent');
            return false;
        }
        return true;
    }

    /**
     * @param string $name
     * @param int|null $parentId
     * @param int|null $excludedId
     * @param string $path
     * @return void
     */
    private function validateUnique(string $name, ?int $parentId, ?int $excludedId, string $path): void
    {
        if ($this->folderService->isNameTaken($name, $parentId, $excludedId)) {
            $this->addViolation(t('media.error.folder.name_taken', ['{name}' => trim($name)], 'media'), $path);
        }
    }

    /**
     * Parent du dossier une fois restauré : la racine quand son parent est encore à la corbeille
     * @param MediaFolder $folder
     * @return int|null
     */
    private function restoredParentId(MediaFolder $folder): ?int
    {
        $parent = $folder->getParent();
        return $parent === null || $parent->isTrashed() ? null : $parent->getId();
    }

    /**
     * Dossier modifié, lu par le provider avant la désérialisation de l'entrée
     * @return MediaFolder|null
     */
    private function getEditedFolder(): ?MediaFolder
    {
        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        return $previous instanceof AdminMediaFolder ? $this->folderService->find($previous->id) : null;
    }
}
