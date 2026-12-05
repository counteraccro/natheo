<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/page_validations
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\Content\Page\CreatePageValidationInput;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Security\CurrentUserResolver;
use App\Enum\Admin\Content\Page\PageLogAction;
use App\Enum\Admin\Content\Page\PageValidationDecision;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\Content\Page\ApiAdminPageValidationService;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @extends AbstractAdminPageProcessor<CreatePageValidationInput, AdminPage>
 */
final class CreateAdminPageValidationProcessor extends AbstractAdminPageProcessor
{
    private ApiAdminPageValidationService $validationService;

    private CurrentUserResolver $currentUserResolver;

    private TranslatorInterface $messages;

    /**
     * @param ApiAdminPageValidationService $validationService
     * @param CurrentUserResolver $currentUserResolver
     * @param TranslatorInterface $messages
     * @return void
     */
    #[Required]
    public function setValidationServices(
        ApiAdminPageValidationService $validationService,
        CurrentUserResolver $currentUserResolver,
        TranslatorInterface $messages,
    ): void {
        $this->validationService = $validationService;
        $this->currentUserResolver = $currentUserResolver;
        $this->messages = $messages;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPage
     * @throws ForbiddenException sans droit sur la page, ou pour valider et refuser sans être administrateur
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminPage
    {
        $page = $this->findPage((int) $data->page?->id);
        $user = $this->currentUserResolver->getUser() ?? throw new ForbiddenException();
        $decision = PageValidationDecision::tryFromSlug($data->decision);

        if (in_array($decision, [PageValidationDecision::APPROVE, PageValidationDecision::REFUSE], true)) {
            if (!$this->validationService->canValidate()) {
                throw new ForbiddenException($this->messages->trans('page.error.forbidden', domain: 'page'));
            }
        } else {
            $this->denyUnlessGranted(ContentVoter::EDIT, $page);
        }

        match ($decision) {
            PageValidationDecision::SUBMIT => $this->validationService->submit($page, $user),
            PageValidationDecision::WITHDRAW => $this->validationService->withdraw($page),
            PageValidationDecision::APPROVE => $this->validationService->approve($page, $user),
            PageValidationDecision::REFUSE => $this->validationService->refuse($page, $user, $data->reason),
            default => null,
        };
        return $this->pageProvider->map($page);
    }

    /**
     * Action tracée sous le nom de la décision
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return match (
            PageValidationDecision::tryFromSlug($data instanceof CreatePageValidationInput ? $data->decision : null)
        ) {
            PageValidationDecision::WITHDRAW => PageLogAction::WITHDRAW->value,
            PageValidationDecision::APPROVE => PageLogAction::APPROVE->value,
            PageValidationDecision::REFUSE => PageLogAction::REFUSE->value,
            default => PageLogAction::SUBMIT->value,
        };
    }
}
