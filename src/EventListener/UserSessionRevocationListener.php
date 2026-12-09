<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Révoque les sessions API d'un utilisateur quand son mot de passe change ou que son compte est désactivé ;
 * un changement de mot de passe garde la session de la requête
 */

namespace App\EventListener;

use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\System\User;
use App\Repository\Admin\System\UserSessionRepository;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: User::class)]
final readonly class UserSessionRevocationListener
{
    public function __construct(
        private UserSessionRepository $userSessionRepository,
        private CurrentUserResolver $currentUserResolver,
    ) {}

    /**
     * @param User $user
     * @param PreUpdateEventArgs $args
     * @return void
     */
    public function preUpdate(User $user, PreUpdateEventArgs $args): void
    {
        $disabled = $args->hasChangedField('disabled') && $args->getNewValue('disabled') === true;
        if ($disabled) {
            $this->userSessionRepository->deleteByUser($user);
        } elseif ($args->hasChangedField('password')) {
            $current = $this->currentUserResolver->getSession();
            $this->userSessionRepository->deleteByUser(
                $user,
                except: $current?->getUser()?->getId() === $user->getId() ? $current : null,
            );
        }
    }
}
