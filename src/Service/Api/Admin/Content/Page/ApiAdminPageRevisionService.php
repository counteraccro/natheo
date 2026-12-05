<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sauvegardes automatiques des pages dans l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Api\V2\Exception\ConflictException;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\Content\Page\PageRevisionRepository;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminPageRevisionService extends AppApiService
{
    /**
     * Nombre de révisions gardées par page, ou par utilisateur pour une page pas encore créée
     * @var int
     */
    public const int MAX_REVISIONS = 50;

    /**
     * @param int $id
     * @return PageRevision|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?PageRevision
    {
        /** @var PageRevision|null $revision */
        $revision = $this->getRepository(PageRevision::class)->find($id);
        return $revision;
    }

    /**
     * Révisions de $page, ou de la page pas encore créée de $user, les plus récentes en premier
     * @param Page|null $page
     * @param User $user
     * @return list<array{id: int, createdAt: \DateTimeImmutable, authorId: ?int, authorLogin: ?string}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getSummaries(?Page $page, User $user): array
    {
        return $this->getRevisionRepository()->findSummaries($page, $user);
    }

    /**
     * Enregistre une révision puis supprime les plus anciennes au-delà de MAX_REVISIONS
     * @param Page|null $page
     * @param User $user
     * @param array<string, mixed> $content contenu au format de PageContentWriter
     * @return PageRevision
     * @throws ConflictException pour une page archivée ou en attente de validation pour un contributeur
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(?Page $page, User $user, array $content): PageRevision
    {
        if ($page !== null) {
            $error = match (true) {
                $page->getStatus() === PageStatus::ARCHIVED->value => 'page.error.archived',
                $page->getValidationStatus() === PageValidationStatus::PENDING->value &&
                    !$this->getSecurity()->isGranted(Role::ADMIN->value)
                    => 'page.error.validation_pending',
                default => null,
            };
            if ($error !== null) {
                throw new ConflictException($this->getTranslator()->trans($error, domain: 'page'));
            }
        }
        $revision = (new PageRevision())->setPage($page)->setUser($user)->setData($content);
        $this->save($revision);
        $this->getRevisionRepository()->prune($page, $user, self::MAX_REVISIONS);
        return $revision;
    }

    /**
     * Copie de travail sur laquelle lire le contenu d'une révision : copie de sa page, ou page neuve, à libérer
     * avec PageDraftService::releaseWorkingCopy()
     * @param PageRevision $revision
     * @param Page $base page de la révision, ou page neuve pour une page pas encore créée
     * @return Page
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createCopy(PageRevision $revision, Page $base): Page
    {
        if ($base->getId() !== null) {
            return $this->getPageDraftService()->createDraftCopy($base, $revision->getData());
        }
        $this->getPageContentWriter()->apply($base, $revision->getData());
        return $base;
    }

    /**
     * @param Page $copy
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function release(Page $copy): void
    {
        $this->getPageDraftService()->releaseWorkingCopy($copy);
    }

    /**
     * @return PageRevisionRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getRevisionRepository(): PageRevisionRepository
    {
        /** @var PageRevisionRepository $repository */
        $repository = $this->getRepository(PageRevision::class);
        return $repository;
    }
}
