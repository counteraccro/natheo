<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors des dossiers de la médiathèque : droits de ContentVoter sur le dossier et sur son contenu,
 * nom du dossier dans le journal
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaFolderProvider;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaFolderService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminProcessor<T1, T2>
 */
abstract class AbstractAdminMediaFolderProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminMediaFolderService $folderService,
        protected readonly AdminMediaFolderProvider $folderProvider,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        protected readonly CurrentUserResolver $userResolver,
        protected readonly TranslatorInterface $translator,
    ) {}

    /**
     * @param string $attribute droit de ContentVoter
     * @param MediaFolder $folder
     * @return void
     * @throws ForbiddenException
     */
    protected function denyUnlessGranted(string $attribute, MediaFolder $folder): void
    {
        if (!$this->authorizationChecker->isGranted($attribute, $folder)) {
            throw new ForbiddenException($this->translator->trans('media.error.folder.forbidden', domain: 'media'));
        }
    }

    /**
     * Droit sur le dossier, puis sur chaque dossier et média de son sous-arbre : un admin les a tous, un autre
     * utilisateur ceux dont il est le propriétaire, comme ContentVoter
     * @param string $attribute droit de ContentVoter
     * @param MediaFolder $folder
     * @return void
     * @throws ForbiddenException avec le nombre d'éléments refusés
     */
    protected function denyUnlessGrantedOnSubtree(string $attribute, MediaFolder $folder): void
    {
        $this->denyUnlessGranted($attribute, $folder);
        if ($this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            return;
        }
        $count = $this->folderService->countNotOwnedInSubtree($folder, (int) $this->userResolver->getUser()?->getId());
        if ($count > 0) {
            throw new ForbiddenException(
                $this->translator->trans('media.error.folder.forbidden_content', ['count' => $count], 'media'),
            );
        }
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminMediaFolder ? $resource->name : null;
    }
}
