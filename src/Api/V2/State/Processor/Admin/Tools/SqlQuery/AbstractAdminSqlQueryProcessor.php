<?php

declare(strict_types=1);
/**
 * Base des écritures sur une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\SqlQuery;

use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Tools\SqlQuery\AdminSqlQueryProvider;
use App\Entity\Admin\Tools\SqlManager;
use App\Service\Api\Admin\Tools\SqlQuery\ApiAdminSqlQueryService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminProcessor<T1, T2>
 */
abstract class AbstractAdminSqlQueryProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminSqlQueryService $sqlQueryService,
        protected readonly AdminSqlQueryProvider $sqlQueryProvider,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * @param string $attribute droit de ContentVoter
     * @param SqlManager $sqlManager
     * @return void
     * @throws ForbiddenException
     */
    protected function denyUnlessGranted(string $attribute, SqlManager $sqlManager): void
    {
        if (!$this->authorizationChecker->isGranted($attribute, $sqlManager)) {
            throw new ForbiddenException(
                $this->translator->trans('sql_manager.error.forbidden', domain: 'sql_manager'),
            );
        }
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminSqlQuery ? $resource->name : null;
    }
}
