<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Écriture du journal des actions du back-office
 */

namespace App\Service\Api\Admin;

use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Entity\Admin\System\UserSession;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ActionLogService extends AppApiService
{
    /**
     * Trace une action, l'auteur et l'utilisateur d'origine étant ceux de la session
     * @param UserSession|null $session session de l'auteur, null pour un appel fait avec un token d'API seul
     * @param string $module
     * @param string $action valeur de ActionLogAction ou action propre au module
     * @param string $resource
     * @param string|null $resourceId
     * @param string|null $label libellé de l'élément au moment de l'action
     * @param string[]|null $changes chemins des champs modifiés, sans leurs valeurs
     * @return ActionLog
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function log(
        ?UserSession $session,
        string $module,
        string $action,
        string $resource,
        ?string $resourceId = null,
        ?string $label = null,
        ?array $changes = null,
    ): ActionLog {
        $actionLog = $this->build($session?->getUser(), $module, $action, $resource, $resourceId, $label);
        $actionLog->setImpersonator($session?->getImpersonator())->setChanges($changes);
        $this->save($actionLog);
        return $actionLog;
    }

    /**
     * Trace une action faite sans session, par l'utilisateur lui-même (lien reçu par email)
     * @param User $user
     * @param string $module
     * @param string $action valeur de ActionLogAction ou action propre au module
     * @param string $resource
     * @param string|null $resourceId
     * @return ActionLog
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logUser(
        User $user,
        string $module,
        string $action,
        string $resource,
        ?string $resourceId = null,
    ): ActionLog {
        $actionLog = $this->build($user, $module, $action, $resource, $resourceId, null);
        $this->save($actionLog);
        return $actionLog;
    }

    /**
     * @param User|null $user
     * @param string $module
     * @param string $action
     * @param string $resource
     * @param string|null $resourceId
     * @param string|null $label
     * @return ActionLog
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function build(
        ?User $user,
        string $module,
        string $action,
        string $resource,
        ?string $resourceId,
        ?string $label,
    ): ActionLog {
        return (new ActionLog())
            ->setUser($user)
            ->setModule($module)
            ->setAction($action)
            ->setResource($resource)
            ->setResourceId($resourceId)
            ->setLabel($label)
            ->setIp($this->getRequestStack()->getCurrentRequest()?->getClientIp());
    }
}
