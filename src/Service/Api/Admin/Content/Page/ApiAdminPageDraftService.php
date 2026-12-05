<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Brouillon d'une page publiée dans l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Api\V2\Exception\ConflictException;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\Content\Page\PageTranslationRepository;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminPageDraftService extends AppApiService
{
    /**
     * @param Page $page
     * @return PageDraft|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(Page $page): ?PageDraft
    {
        /** @var PageDraft|null $draft */
        $draft = $this->getRepository(PageDraft::class)->findOneBy(['page' => $page]);
        return $draft;
    }

    /**
     * Copie de travail de la page avec le contenu de son brouillon, à libérer avec release()
     * @param Page $page
     * @param PageDraft $draft
     * @return Page
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createCopy(Page $page, PageDraft $draft): Page
    {
        return $this->getPageDraftService()->createDraftCopy($page, $draft->getData());
    }

    /**
     * Retire la copie de travail des collections des entités enregistrées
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
     * Crée ou remplace le brouillon d'une page publiée
     * @param Page $page
     * @param array<string, mixed> $content contenu complet au format de PageContentWriter
     * @param User|null $user
     * @return array{0: PageDraft, 1: bool} brouillon et vrai s'il vient d'être créé
     * @throws ConflictException quand la page n'accepte pas de brouillon
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function write(Page $page, array $content, ?User $user): array
    {
        $this->checkWritable($page);
        $draft = $this->find($page);
        $created = $draft === null;
        $draft ??= (new PageDraft())->setPage($page);
        $draft->setData($content)->setUser($user)->setUpdateAt(new \DateTimeImmutable());
        $page->setUpdateAt(new \DateTimeImmutable());
        $this->save($draft);
        return [$draft, $created];
    }

    /**
     * Abandonne le brouillon et retire la soumission en cours
     * @param Page $page
     * @param PageDraft $draft
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function discard(Page $page, PageDraft $draft): void
    {
        $this->checkWritable($page);
        $entityManager = $this->getEntityManager();
        $entityManager->remove($draft);
        if ($page->getValidationStatus() === PageValidationStatus::PENDING->value) {
            $page
                ->setValidationStatus(PageValidationStatus::NONE->value)
                ->setValidationUser(null)
                ->setValidationAt(null)
                ->setValidationComment(null);
        }
        $page->setUpdateAt(new \DateTimeImmutable());
        $entityManager->flush();
    }

    /**
     * Publie la page : une page jamais publiée passe en ligne, une page publiée reçoit le contenu de son brouillon,
     * supprimé ensuite
     * @param Page $page
     * @return void
     * @throws ConflictException pour une page archivée, une page publiée sans brouillon ou un slug du brouillon pris
     *   entre-temps par une autre page
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function publish(Page $page): void
    {
        $translator = $this->getTranslator();
        if ($page->getStatus() === PageStatus::ARCHIVED->value) {
            throw new ConflictException($translator->trans('page.error.archived', domain: 'page'));
        }
        $draft = $this->find($page);
        if ($page->getStatus() === PageStatus::PUBLISH->value && $draft === null) {
            throw new ConflictException($translator->trans('page.error.nothing_to_publish', domain: 'page'));
        }
        if ($draft !== null) {
            $this->checkSlugsFree($page, $draft);
        }

        $entityManager = $this->getEntityManager();
        $entityManager->wrapInTransaction(function () use ($entityManager, $page, $draft) {
            if ($draft !== null) {
                $this->getPageContentWriter()->apply($page, $draft->getData());
                $entityManager->remove($draft);
            }
            $page->setStatus(PageStatus::PUBLISH->value)->setUpdateAt(new \DateTimeImmutable());
            $entityManager->flush();
        });
    }

    /**
     * Vrai si la page a quelque chose à publier : jamais publiée, ou publiée avec un brouillon
     * @param Page $page
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function hasChangesToPublish(Page $page): bool
    {
        return match ($page->getStatus()) {
            PageStatus::DRAFT->value => true,
            PageStatus::PUBLISH->value => $this->find($page) !== null,
            default => false,
        };
    }

    /**
     * Le slug d'un brouillon n'étant réservé nulle part, une autre page a pu le prendre avant la publication
     * @param Page $page
     * @param PageDraft $draft
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function checkSlugsFree(Page $page, PageDraft $draft): void
    {
        /** @var PageTranslationRepository $repository */
        $repository = $this->getRepository(PageTranslation::class);
        foreach ($draft->getData()['translations'] ?? [] as $translation) {
            if ($repository->isSlugUsed($translation['slug'], $translation['locale'], $page->getId())) {
                throw new ConflictException(
                    $this->getTranslator()->trans(
                        'page.error.slug_used',
                        ['slug' => $translation['slug'], 'locale' => $translation['locale']],
                        'page',
                    ),
                );
            }
        }
    }

    /**
     * Seule une page publiée a un brouillon, verrouillé pour un contributeur pendant une validation
     * @param Page $page
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function checkWritable(Page $page): void
    {
        $error = match (true) {
            $page->getStatus() === PageStatus::ARCHIVED->value => 'page.error.archived',
            $page->getStatus() !== PageStatus::PUBLISH->value => 'page.error.not_published',
            $page->getValidationStatus() === PageValidationStatus::PENDING->value &&
                !$this->getSecurity()->isGranted(Role::ADMIN->value)
                => 'page.error.validation_pending',
            default => null,
        };
        if ($error !== null) {
            throw new ConflictException($this->getTranslator()->trans($error, domain: 'page'));
        }
    }
}
