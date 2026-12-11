<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/pages
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\Content\Page\CreatePageInput;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Security\CurrentUserResolver;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminPageProcessor<CreatePageInput, AdminPage>
 */
final class CreateAdminPageProcessor extends AbstractAdminPageProcessor
{
    private CurrentUserResolver $currentUserResolver;

    /**
     * @param CurrentUserResolver $currentUserResolver
     * @return void
     */
    #[Required]
    public function setCurrentUserResolver(CurrentUserResolver $currentUserResolver): void
    {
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
        $user = $this->currentUserResolver->getUser() ?? throw new ForbiddenException();
        return $this->pageProvider->map($this->pageService->create($user, $data->toContent()));
    }
}
