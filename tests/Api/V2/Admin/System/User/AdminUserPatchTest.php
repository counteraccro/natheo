<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/users/{id}
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Entity\Admin\System\UserSession;
use App\Enum\Admin\System\Option\SystemOption;

class AdminUserPatchTest extends AdminUserTestCase
{
    /**
     * Modification partielle, adresse gardée à la casse près, login vide repris de l'adresse
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur([
            'email' => 'hugo@exemple.fr',
            'login' => 'hugo',
            'lastname' => 'Martin',
        ]);
        $path = '/admin/users/' . $user->getId();

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['email' => 'HUGO@exemple.fr', 'firstname' => 'Hugo', 'role' => 'admin'],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminUser::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['HUGO@exemple.fr', 'hugo', 'Hugo', 'Martin', 'admin'],
            [$content['email'], $content['login'], $content['firstname'], $content['lastname'], $content['role']],
        );

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['login' => ' '], headers: $headers));
        $this->assertSame('HUGO', $content['login']);

        $other = $this->createUser(['email' => 'pris@exemple.fr']);
        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['email' => 'Pris@exemple.fr'], headers: $headers),
            422,
        );
        $this->assertSame('email', $content['violations'][0]['propertyPath']);
        $this->assertNotNull($other->getId());
        $this->assertSame(
            [['update', (string) $user->getId(), 'hugo'], ['update', (string) $user->getId(), 'HUGO']],
            $this->logs(),
        );
    }

    /**
     * Le statut seul est tracé disable / enable ; la désactivation ferme les sessions du compte
     * @return void
     */
    public function testStatus(): void
    {
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur(['login' => 'hugo', 'disabled' => false]);
        $this->adminSessionHeaders($user);
        $path = '/admin/users/' . $user->getId();

        $this->assertTrue(
            $this->decode($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers))['disabled'],
        );
        $this->assertSame([], $this->em->getRepository(UserSession::class)->findBy(['user' => $user->getId()]));
        $this->assertFalse(
            $this->decode($this->requestV2('PATCH', $path, body: ['disabled' => false], headers: $headers))['disabled'],
        );
        $id = (string) $user->getId();
        $this->assertSame([['disable', $id, 'hugo'], ['enable', $id, 'hugo']], $this->logs());
    }

    /**
     * Désactivation et réactivation par un administrateur : l'utilisateur est prévenu par email, pas pour un état
     * inchangé ni quand les emails sont fermés
     * @return void
     */
    public function testStatusMails(): void
    {
        $this->generateDefaultMails();
        $this->setSystemOption(SystemOption::MAIL_ENABLED, true);
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur(['login' => 'hugo', 'disabled' => false]);
        $path = '/admin/users/' . $user->getId();

        $this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers);
        $this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers);
        $this->requestV2('PATCH', $path, body: ['disabled' => false], headers: $headers);
        $messages = $this->getMailerMessages();
        $this->assertCount(2, $messages);
        $this->assertSame(
            [$user->getEmail(), $user->getEmail()],
            [$messages[0]->getTo()[0]->getAddress(), $messages[1]->getTo()[0]->getAddress()],
        );
        $this->assertSame(
            ['Votre compte a été désactivé', 'Votre compte a été réactivé'],
            [$messages[0]->getSubject(), $messages[1]->getSubject()],
        );

        $this->setSystemOption(SystemOption::MAIL_ENABLED, false);
        $this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers);
        $this->assertCount(2, $this->getMailerMessages());
    }

    /**
     * Refusé sur le fondateur, son propre compte, un compte anonymisé et un super administrateur pour un non
     * fondateur ; le fondateur gère un super administrateur, le rôle super administrateur reste à lui
     * @return void
     */
    public function testRights(): void
    {
        $headers = $this->superAdminHeaders($me);
        $founder = $this->createUserFounder();
        $superAdmin = $this->createUserSuperAdmin();
        $anonymous = $this->createUser(['anonymous' => true, 'disabled' => true]);
        $body = ['firstname' => 'Nouveau'];

        foreach ([$founder, $me, $anonymous, $superAdmin] as $user) {
            $this->assertProblem(
                $this->requestV2('PATCH', '/admin/users/' . $user->getId(), body: $body, headers: $headers),
                403,
            );
        }
        $contributor = $this->createUserContributeur();
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/users/' . $contributor->getId(),
                body: ['role' => 'super_admin'],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('role', $content['violations'][0]['propertyPath']);
        $this->assertProblem($this->requestV2('PATCH', '/admin/users/999999', body: $body, headers: $headers), 404);

        $founderHeaders = $this->founderHeaders();
        $response = $this->requestV2(
            'PATCH',
            '/admin/users/' . $superAdmin->getId(),
            body: ['role' => 'admin'],
            headers: $founderHeaders,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('admin', $this->decode($response)['role']);
    }

    /**
     * If-Match d'une version dépassée : 412
     * @return void
     */
    public function testPrecondition(): void
    {
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur();
        $path = '/admin/users/' . $user->getId();
        $etag = (string) $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');
        $this->requestV2('PATCH', $path, body: ['firstname' => 'Premier'], headers: $headers);

        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['firstname' => 'Second'],
                headers: [...$headers, 'HTTP_IF_MATCH' => $etag],
            ),
            412,
        );
    }
}
