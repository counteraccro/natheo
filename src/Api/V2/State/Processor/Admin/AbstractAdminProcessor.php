<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Base des processors d'administration, qui contrôle If-Match avant l'écriture puis trace l'action dans le journal
 */

namespace App\Api\V2\State\Processor\Admin;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Concurrency\Etag;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Security\CurrentUserResolver;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Formatter\Admin\System\ActionLogChangeFormatter;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\ActionLogService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

/**
 * @template T1
 * @template T2
 * @implements ProcessorInterface<T1, T2>
 */
abstract class AbstractAdminProcessor implements ProcessorInterface
{
    private TranslatorInterface $translator;

    private ActionLogService $actionLogService;

    private CurrentUserResolver $currentUserResolver;

    private AuthorizationCheckerInterface $authorizationChecker;

    /**
     * Dépendances de la base, injectées sans passer par le constructeur des processors
     * @param TranslatorInterface $translator
     * @param ActionLogService $actionLogService
     * @param CurrentUserResolver $currentUserResolver
     * @param AuthorizationCheckerInterface $authorizationChecker
     * @return void
     */
    #[Required]
    public function setAdminProcessorServices(
        TranslatorInterface $translator,
        ActionLogService $actionLogService,
        CurrentUserResolver $currentUserResolver,
        AuthorizationCheckerInterface $authorizationChecker,
    ): void {
        $this->translator = $translator;
        $this->actionLogService = $actionLogService;
        $this->currentUserResolver = $currentUserResolver;
        $this->authorizationChecker = $authorizationChecker;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return mixed
     * @throws PreconditionFailedException si l'élément a changé depuis la version envoyée dans If-Match
     */
    final public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): mixed {
        $current = $context['previous_data'] ?? $data;
        $this->checkPrecondition($current, $context['request'] ?? null);
        $result = $this->write($data, $operation, $uriVariables, $context);
        if ($result instanceof VersionedResourceInterface) {
            // L'ETag est celui de la ressource écrite, pas du corps reçu
            ($context['request'] ?? null)?->attributes->set('data', $result);
        }

        if (!$this->isLogged()) {
            return $result;
        }
        $resource = $result ?? $current;
        $action = $this->getLogAction($operation, $data);
        $this->log(
            $operation,
            $action,
            (string) $operation->getShortName(),
            $this->getLogResourceId($resource, $uriVariables),
            $this->getLogLabel($resource),
            $action === ActionLogAction::UPDATE->value
                ? $this->getLogChanges($context['previous_data'] ?? null, $result, $data)
                : null,
        );
        return $result;
    }

    /**
     * Faux pour une écriture qui ne touche que les données de l'utilisateur de la session, absente du journal
     * @return bool
     */
    protected function isLogged(): bool
    {
        return true;
    }

    /**
     * Trace une action dans le journal, au nom du module de l'opération
     * @param Operation $operation
     * @param string $action valeur de ActionLogAction ou action propre au module
     * @param string $resource nom court de la ressource
     * @param string|null $resourceId
     * @param string|null $label
     * @param string[]|null $changes champs modifiés d'une modification
     * @return void
     */
    protected function log(
        Operation $operation,
        string $action,
        string $resource,
        ?string $resourceId,
        ?string $label,
        ?array $changes = null,
    ): void {
        $module = $operation->getExtraProperties()[OperationSecurityMetadataFactory::MODULE] ?? null;
        if (!is_string($module)) {
            return;
        }
        $this->actionLogService->log(
            $this->currentUserResolver->getSession(),
            $module,
            $action,
            $resource,
            $resourceId,
            $label,
            $changes,
        );
    }

    /**
     * Refuse l'écriture sans le droit demandé, ou sans élément sur lequel le contrôler
     * @param string $attribute droit de ContentVoter
     * @param object|null $subject
     * @return void
     * @throws ForbiddenException
     */
    protected function denyUnlessGranted(string $attribute, ?object $subject): void
    {
        if ($subject === null || !$this->authorizationChecker->isGranted($attribute, $subject)) {
            throw new ForbiddenException($this->getForbiddenMessage()->trans($this->translator));
        }
    }

    /**
     * Message d'un refus de denyUnlessGranted()
     * @return TranslatableMessage
     */
    protected function getForbiddenMessage(): TranslatableMessage
    {
        return t('api_errors.access.denied', domain: 'api_errors');
    }

    /**
     * Droits de ContentVoter d'une modification : désactivation quand le statut change, modification pour tout autre
     * champ ou pour un PATCH sans effet, écrit et journalisé
     * @param StatusInputInterface $input
     * @param bool $disabled statut actuel de l'élément
     * @return string[]
     */
    protected function getUpdateAttributes(StatusInputInterface $input, bool $disabled): array
    {
        $statusChanged = $input->getDisabled() !== null && $input->getDisabled() !== $disabled;
        $attributes = [];
        if (!$input->isStatusOnly() || !$statusChanged) {
            $attributes[] = ContentVoter::EDIT;
        }
        if ($statusChanged) {
            $attributes[] = ContentVoter::DISABLE;
        }
        return $attributes;
    }

    /**
     * Écriture de l'opération
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return mixed
     */
    abstract protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): mixed;

    /**
     * Action tracée dans le journal : disable ou enable quand seul le statut change, sinon déduite de la méthode HTTP
     * @param Operation $operation
     * @param mixed $data
     * @return string valeur de ActionLogAction ou action propre au module
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        if ($data instanceof StatusInputInterface && $data->isStatusOnly()) {
            return ($data->getDisabled() ? ActionLogAction::DISABLE : ActionLogAction::ENABLE)->value;
        }
        return ActionLogAction::fromMethod($operation->getMethod())->value;
    }

    /**
     * Champs modifiés d'une modification, tracés sans leurs valeurs : différences entre la ressource lue avant
     * l'écriture et celle renvoyée, null si l'une des deux manque
     * @param mixed $previous ressource telle qu'avant l'écriture
     * @param mixed $result ressource renvoyée par l'écriture
     * @param mixed $data entrée de l'opération
     * @return string[]|null
     */
    protected function getLogChanges(mixed $previous, mixed $result, mixed $data): ?array
    {
        if (!is_object($previous) || !is_object($result) || $previous::class !== $result::class) {
            return null;
        }
        return ActionLogChangeFormatter::diff($previous, $result);
    }

    /**
     * Libellé de l'élément tracé dans le journal
     * @param mixed $resource ressource écrite, ou telle qu'avant sa suppression
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return null;
    }

    /**
     * Identifiant de l'élément tracé dans le journal, lu dans la variable d'URI id ou à défaut dans la propriété id
     * de la ressource
     * @param mixed $resource
     * @param array $uriVariables
     * @return string|null
     */
    protected function getLogResourceId(mixed $resource, array $uriVariables): ?string
    {
        $id = $uriVariables['id'] ?? (is_object($resource) && isset($resource->id) ? $resource->id : null);
        return is_scalar($id) ? (string) $id : null;
    }

    /**
     * Une écriture sans If-Match est acceptée pour les scripts d'intégration. Avec If-Match, l'en-tête doit désigner
     * la version lue
     * @param mixed $current élément tel qu'il était avant l'écriture
     * @param Request|null $request
     * @return void
     * @throws PreconditionFailedException
     */
    private function checkPrecondition(mixed $current, ?Request $request): void
    {
        $ifMatch = $request?->headers->get('If-Match');
        if (
            $ifMatch === null ||
            !($current instanceof VersionedResourceInterface) ||
            Etag::matches($ifMatch, $current)
        ) {
            return;
        }
        throw new PreconditionFailedException(
            $this->translator->trans('api_errors.precondition.failed', domain: 'api_errors'),
        );
    }
}
