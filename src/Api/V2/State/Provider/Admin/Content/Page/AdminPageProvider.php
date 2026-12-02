<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'une page d'administration désignée par son IRI dans un corps de requête
 */

namespace App\Api\V2\State\Provider\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminPage>
 */
final readonly class AdminPageProvider implements ProviderInterface
{
    public function __construct(private ApiAdminPageService $pageService, private TranslatorInterface $translator) {}

    /**
     * Seule l'identité de la page sert : la route de l'élément n'est pas exposée
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPage
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminPage
    {
        $page =
            $this->pageService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));

        $resource = new AdminPage();
        $resource->id = (int) $page->getId();
        return $resource;
    }
}
