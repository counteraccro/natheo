<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de PATCH /admin/pages/{id}
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Page\UpdatePageInput;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Security\SitePageEditingGuard;
use App\Enum\Admin\Content\Page\PageLogAction;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Security\Voter\ContentVoter;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminPageProcessor<UpdatePageInput, AdminPage>
 */
final class UpdateAdminPageProcessor extends AbstractAdminPageProcessor
{
    private SitePageEditingGuard $siteGuard;

    /**
     * @param SitePageEditingGuard $siteGuard
     * @return void
     */
    #[Required]
    public function setSiteGuard(SitePageEditingGuard $siteGuard): void
    {
        $this->siteGuard = $siteGuard;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPage
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminPage
    {
        $page = $this->findPage((int) ($uriVariables['id'] ?? 0));
        $attributes = $this->getUpdateAttributes($data, (bool) $page->isDisabled());
        if ($data->landingPage !== null || $data->status !== null) {
            $attributes[] = ContentVoter::EDIT;
        }
        foreach (array_unique($attributes) as $attribute) {
            $this->denyUnlessGranted($attribute, $page);
        }

        $this->siteGuard->denyStateChange($data);
        $content = $data->toContent();
        if (isset($content['menus'])) {
            $this->siteGuard->denyMenuChange($page, $content);
        }

        $previousLanding = $this->pageService->update(
            $page,
            $content,
            $data->disabled,
            $data->landingPage === true,
            $data->status === UpdatePageInput::STATUS_ARCHIVED,
        );
        if ($previousLanding !== null) {
            $this->log(
                $operation,
                ActionLogAction::UPDATE->value,
                (string) $operation->getShortName(),
                (string) $previousLanding->getId(),
                $previousLanding->getPageTranslationByLocale($this->pageService->getDefaultLocale())?->getTitre(),
            );
        }
        return $this->pageProvider->map($page);
    }

    /**
     * archive pour un archivage, disable ou enable quand seul le statut change, update sinon
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        if ($data instanceof UpdatePageInput && $data->status === UpdatePageInput::STATUS_ARCHIVED) {
            return PageLogAction::ARCHIVE->value;
        }
        return parent::getLogAction($operation, $data);
    }
}
