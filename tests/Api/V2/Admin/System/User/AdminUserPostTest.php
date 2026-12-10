<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/users
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Enum\Admin\System\Options\OptionUser;
use App\Enum\Admin\System\User\UserDataKey;
use App\Service\Admin\System\OptionSystemService;

class AdminUserPostTest extends AdminUserTestCase
{
    /**
     * Création : login tiré de l'adresse, options par défaut, email de choix du mot de passe, notification de
     * bienvenue avec le slug du rôle, journal
     * @return void
     */
    public function testPost(): void
    {
        $this->generateDefaultMails();
        $this->container->get(OptionSystemService::class)->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '1');
        $headers = $this->superAdminHeaders();

        $response = $this->requestV2(
            'POST',
            '/admin/users',
            body: ['email' => ' Nouveau.Compte@exemple.fr ', 'firstname' => 'Léa', 'role' => 'contributor'],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminUser::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['Nouveau.Compte@exemple.fr', 'Nouveau.Compte', 'Léa', null, 'contributor', false],
            [
                $content['email'],
                $content['login'],
                $content['firstname'],
                $content['lastname'],
                $content['role'],
                $content['disabled'],
            ],
        );

        $user = $this->reload($content['id']);
        $this->assertSame(['ROLE_CONTRIBUTEUR', 'ROLE_USER'], $user->getRoles());
        $this->assertNotNull($user->getOptionUserByKey(OptionUser::OU_ADMIN_THEME->value));
        $this->assertNotNull($user->getUserDataValue(UserDataKey::RESET_PASSWORD->value));
        $notification = $user->getNotifications()->first();
        $this->assertSame('notification.msg.welcome.content', $notification->getContent());
        $this->assertStringContainsString('"role":"contributor"', (string) $notification->getParameters());
        $this->assertCount(1, $this->getMailerMessages());
        $this->assertSame([['create', (string) $user->getId(), 'Nouveau.Compte']], $this->logs());
    }

    /**
     * Adresse obligatoire, valide et unique sans tenir compte de la casse, longueurs et rôle connu
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->superAdminHeaders();
        $other = $this->createUser(['email' => 'pris@exemple.fr']);

        foreach (
            [
                [['email' => '', 'role' => 'user'], 'email'],
                [['email' => 'pas-une-adresse', 'role' => 'user'], 'email'],
                [['email' => 'PRIS@exemple.fr', 'role' => 'user'], 'email'],
                [['email' => 'libre@exemple.fr', 'role' => 'ROLE_ADMIN'], 'role'],
                [['email' => 'libre@exemple.fr', 'role' => 'user', 'login' => str_repeat('a', 101)], 'login'],
                [['email' => 'libre@exemple.fr', 'role' => 'user', 'lastname' => str_repeat('a', 101)], 'lastname'],
            ]
            as [$body, $path]
        ) {
            $content = $this->assertProblem(
                $this->requestV2('POST', '/admin/users', body: $body, headers: $headers),
                422,
            );
            $this->assertSame($path, $content['violations'][0]['propertyPath'], json_encode($body));
        }
        $this->assertNotNull($other->getId());
        $this->assertSame([], $this->logs());
    }

    /**
     * Seul le fondateur donne le rôle super administrateur
     * @return void
     */
    public function testSuperAdminRole(): void
    {
        $this->generateDefaultMails();
        $body = ['email' => 'chef@exemple.fr', 'role' => 'super_admin'];
        $content = $this->assertProblem(
            $this->requestV2('POST', '/admin/users', body: $body, headers: $this->superAdminHeaders()),
            422,
        );
        $this->assertSame('role', $content['violations'][0]['propertyPath']);

        $response = $this->requestV2('POST', '/admin/users', body: $body, headers: $this->founderHeaders());
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertSame('super_admin', $this->decode($response)['role']);
    }
}
