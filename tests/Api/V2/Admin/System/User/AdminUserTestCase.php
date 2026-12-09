<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des tests de la ressource AdminUser
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\Api\V2\AppApiV2TestCase;

abstract class AdminUserTestCase extends AppApiV2TestCase
{
    /**
     * En-têtes d'une session back-office du fondateur
     * @param User|null $user rempli avec le fondateur créé
     * @return array<string, string>
     */
    protected function founderHeaders(?User &$user = null): array
    {
        $user = $this->createUserFounder(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * En-têtes d'une session back-office d'un super administrateur non fondateur, aux noms fixes pour les recherches
     * @param User|null $user
     * @return array<string, string>
     */
    protected function superAdminHeaders(?User &$user = null): array
    {
        $user = $this->createUserSuperAdmin([
            'disabled' => false,
            'anonymous' => false,
            'login' => 'session-' . uniqid(),
            'email' => 'session-' . uniqid() . '@exemple.fr',
            'firstname' => 'Super',
            'lastname' => 'Admin',
        ]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Options de suppression des données : anonymisation, suppression ou fermée (null)
     * @param string|null $mode
     * @return void
     */
    protected function setDeletion(?string $mode): void
    {
        $options = $this->container->get(OptionSystemService::class);
        $options->saveValueByKee(OptionSystem::OS_ALLOW_DELETE_DATA->value, $mode === null ? '0' : '1');
        $options->saveValueByKee(OptionSystem::OS_REPLACE_DELETE_USER->value, $mode === 'anonymize' ? '1' : '0');
    }

    /**
     * Actions du journal, de la plus ancienne à la plus récente
     * @return array<int, array{0: string|null, 1: string|null, 2: string|null}>
     */
    protected function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'user'], ['id' => 'ASC']),
        );
    }

    /**
     * Compte relu en base
     * @param int $id
     * @return User|null
     */
    protected function reload(int $id): ?User
    {
        $this->em->clear();
        return $this->em->find(User::class, $id);
    }
}
