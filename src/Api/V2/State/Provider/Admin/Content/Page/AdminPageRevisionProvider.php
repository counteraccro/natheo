<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider des sauvegardes automatiques des pages
 */

namespace App\Api\V2\State\Provider\Admin\Content\Page;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Resource\Admin\Content\Page\AdminPageRevision;
use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Service\Api\Admin\Content\Page\ApiAdminPageRevisionService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

/**
 * @implements ProviderInterface<AdminPageRevision>
 */
final readonly class AdminPageRevisionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminPageService $pageService,
        private ApiAdminPageRevisionService $revisionService,
        private AdminPageDraftProvider $draftProvider,
        private CurrentUserResolver $currentUserResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Collection des révisions d'une page, ou d'une page pas encore créée de l'utilisateur ; révision avec son
     * contenu. La révision d'une page pas encore créée n'est lue que par son auteur
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPageRevision[]|AdminPageRevision
     * @throws NotFoundException
     * @throws ForbiddenException sans utilisateur
     */
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): array|AdminPageRevision {
        $user = $this->currentUserResolver->getUser() ?? throw new ForbiddenException();
        if ($operation instanceof CollectionOperationInterface) {
            $pageId = IdentifierFilter::getValue($operation, 'page');
            $page = null;
            if ($pageId !== null) {
                $page =
                    $this->pageService->find($pageId) ??
                    throw $this->notFound(t('page.error.not_found', domain: 'page'));
            }
            return array_map(
                fn(array $row) => $this->summary(
                    (int) $row['id'],
                    $pageId,
                    $row['authorId'] === null
                        ? null
                        : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']),
                    $row['createdAt'],
                ),
                $this->revisionService->getSummaries($page, $user),
            );
        }

        $revision = $this->revisionService->find((int) ($uriVariables['id'] ?? 0));
        if (
            $revision === null ||
            ($revision->getPage() === null && $revision->getUser()?->getId() !== $user->getId())
        ) {
            throw $this->notFound(t('page.error.revision_not_found', domain: 'page'));
        }
        return $this->map($revision);
    }

    /**
     * Révision avec son contenu, lu sur une copie de travail
     * @param PageRevision $revision
     * @return AdminPageRevision
     */
    public function map(PageRevision $revision): AdminPageRevision
    {
        $page = $revision->getPage();
        $copy = $this->revisionService->createCopy(
            $revision,
            $page ?? $this->pageService->newPage($revision->getUser()),
        );
        try {
            $content = $this->draftProvider->mapCopy($copy);
        } finally {
            $this->revisionService->release($copy);
        }

        $user = $revision->getUser();
        $resource = $this->summary(
            (int) $revision->getId(),
            $page?->getId(),
            $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin()),
            $revision->getCreatedAt(),
        );
        $resource->copyContent($content);
        return $resource;
    }

    /**
     * @param int $id
     * @param int|null $pageId
     * @param AdminAuthor|null $author
     * @param \DateTimeInterface|null $createdAt
     * @return AdminPageRevision
     */
    public function summary(
        int $id,
        ?int $pageId,
        ?AdminAuthor $author,
        ?\DateTimeInterface $createdAt,
    ): AdminPageRevision {
        $resource = new AdminPageRevision();
        $resource->id = $id;
        if ($pageId !== null) {
            $resource->page = new AdminPage();
            $resource->page->id = $pageId;
        }
        $resource->author = $author;
        $resource->createdAt = $createdAt?->format(\DateTimeInterface::ATOM);
        return $resource;
    }

    /**
     * @param TranslatableMessage $message
     * @return NotFoundException
     */
    private function notFound(TranslatableMessage $message): NotFoundException
    {
        return new NotFoundException($message->trans($this->translator));
    }
}
