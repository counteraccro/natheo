<?php

declare(strict_types=1);

/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Libellés des rôles Symfony
 */

namespace App\Service\Admin;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class GridService extends AppAdminService
{
    /**
     * Libellé traduit d'un rôle Symfony
     * @param string $role
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function renderRole(string $role): string
    {
        $translator = $this->getTranslator();

        $tabRole = [
            'ROLE_USER' => $translator->trans('global.role.user', domain: 'global'),
            'ROLE_CONTRIBUTEUR' => $translator->trans('global.role.contributor', domain: 'global'),
            'ROLE_ADMIN' => $translator->trans('global.role.admin', domain: 'global'),
            'ROLE_SUPER_ADMIN' => $translator->trans('global.role.super_admin', domain: 'global'),
        ];
        return $tabRole[$role];
    }
}
