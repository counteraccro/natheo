<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * test controller user
 */
namespace App\Tests\Controller\Admin\System;

use App\Entity\Admin\System\User;
use App\Repository\Admin\System\UserRepository;
use App\Tests\AppWebTestCase;

class UserControllerTest extends AppWebTestCase
{
    /**
     * Un compte désactivé est déconnecté à la requête suivante
     * @return void
     */
    public function testDisabledUserIsLoggedOut(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user, 'admin');
        $this->client->request(
            'GET',
            $this->router->generate('admin_app', ['path' => 'dashboard']),
            server: ['HTTP_ACCEPT' => 'text/html'],
        );
        $this->assertResponseIsSuccessful();

        /** @var UserRepository $userRepository */
        $userRepository = $this->em->getRepository(User::class);
        $userToDisable = $userRepository->find($user->getId());
        $userToDisable->setDisabled(true);
        $this->em->flush();

        $this->client->request(
            'GET',
            $this->router->generate('admin_app', ['path' => 'dashboard']),
            server: ['HTTP_ACCEPT' => 'text/html'],
        );
        $this->assertResponseRedirects();
        $this->assertStringContainsString(
            $this->router->generate('auth_user_login'),
            $this->client->getResponse()->headers->get('Location'),
        );
    }

    /**
     * Test switch user
     * @return void
     */
    public function testSwitch(): void
    {
        $userToSwitch = $this->createUser();
        $this->checkNoAccess('admin_user_switch', ['id' => $userToSwitch->getId()]);
        $userSuperAdm = $this->createUserSuperAdmin();
        $this->client->loginUser($userSuperAdm, 'admin');
        $this->client->request('GET', $this->router->generate('admin_user_switch', ['id' => $userToSwitch->getId()]));
        $this->assertResponseRedirects(
            $this->router->generate('admin_app', ['path' => 'dashboard', '_switch_user' => $userToSwitch->getEmail()]),
        );

        // Prise de contrôle directe du fondateur ou d'un autre super admin refusée
        $founder = $this->createUserFounder();
        $otherSuperAdmin = $this->createUserSuperAdmin();
        foreach ([$founder, $otherSuperAdmin] as $target) {
            $this->client->request(
                'GET',
                $this->router->generate('admin_app', ['path' => 'dashboard', '_switch_user' => $target->getEmail()]),
                server: ['HTTP_ACCEPT' => 'text/html'],
            );
            $this->assertResponseStatusCodeSame(403);
        }

        $this->client->request(
            'GET',
            $this->router->generate('admin_app', ['path' => 'dashboard', '_switch_user' => $userToSwitch->getEmail()]),
            server: ['HTTP_ACCEPT' => 'text/html'],
        );
        $this->assertResponseRedirects($this->router->generate('admin_app'));
    }
}
