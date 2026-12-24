<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/page_publications
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\Content\Page\CreatePagePublicationInput;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Security\CurrentUserResolver;
use App\Enum\Admin\Content\Page\PageLogAction;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\Content\Page\ApiAdminPageValidationService;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminPageProcessor<CreatePagePublicationInput, AdminPage>
 */
final class CreateAdminPagePublicationProcessor extends AbstractAdminPageProcessor
{
    private ApiAdminPageValidationService $validationService;

    private CurrentUserResolver $currentUserResolver;

    /**
     * @param ApiAdminPageValidationService $validationService
     * @param CurrentUserResolver $currentUserResolver
     * @return void
     */
    #[Required]
    public function setPublicationServices(
        ApiAdminPageValidationService $validationService,
        CurrentUserResolver $currentUserResolver,
    ): void {
        $this->validationService = $validationService;
        $this->currentUserResolver = $currentUserResolver;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPage
     * @throws ForbiddenException sans utilisateur
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminPage
    {
        $page = $this->findPage((int) $data->page?->id);
        $this->denyUnlessGranted(ContentVoter::EDIT, $page);
        $user = $this->currentUserResolver->getUser() ?? throw new ForbiddenException();
        $this->validationService->publish($page, $user);
        return $this->pageProvider->map($page);
    }

    /**
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return PageLogAction::PUBLISH->value;
    }
}
