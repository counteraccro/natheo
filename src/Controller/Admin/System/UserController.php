<?php

declare(strict_types=1);

/**
 * @author Gourdon Aymeric
 * @version 2.1
 * Connexion d'un super administrateur en tant qu'un autre utilisateur
 */

namespace App\Controller\Admin\System;

use App\Entity\Admin\System\User;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/{_locale}/user', name: 'admin_user_', requirements: ['_locale' => '%app.supported_locales%'])]
class UserController extends AbstractController
{
    /**
     * Permet de prendre le contrôle du compte d'un utilisateur
     * Le contrôle des droits et le log sont faits dans SwitchUserSubscriber
     * @param User $user
     * @return RedirectResponse
     */
    #[Route('/switch/{id}', name: 'switch', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function switch(#[MapEntity(id: 'id')] User $user): RedirectResponse
    {
        return $this->redirectToRoute('admin_app', ['path' => 'dashboard', '_switch_user' => $user->getEmail()]);
    }
}
