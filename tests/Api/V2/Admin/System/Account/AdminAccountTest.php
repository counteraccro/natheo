<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/account, /admin/account_avatar et /admin/account_password
 */

namespace App\Tests\Api\V2\Admin\System\Account;

use App\Api\V2\Resource\Admin\System\Account\AdminAccount;
use App\Api\V2\Resource\Admin\System\Account\AdminAccountAvatar;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Entity\Admin\System\UserSession;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Service\Admin\System\User\Anonymous;
use App\Tests\Api\V2\AppApiV2TestCase;
use App\Tests\Helper\Media\TestImage;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class AdminAccountTest extends AppApiV2TestCase
{
    /**
     * Profil de l'utilisateur de la session et droits de fermeture selon le rôle et les options
     * @return void
     */
    public function testGet(): void
    {
        $this->setDeletion('anonymize');
        $user = $this->createUserContributeur(['login' => 'hugo', 'description' => 'Rédacteur', 'disabled' => false]);

        $response = $this->requestV2('GET', '/admin/account', headers: $this->adminSessionHeaders($user));
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminAccount::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['hugo', 'Rédacteur', 'contributor', $user->getEmail()],
            [$content['login'], $content['description'], $content['role'], $content['email']],
        );
        $this->assertTrue($content['permissions']['disable']);
        $this->assertTrue($content['permissions']['delete']);

        $this->setDeletion(null);
        $superAdmin = $this->createUserSuperAdmin(['disabled' => false]);
        $content = $this->decode(
            $this->requestV2('GET', '/admin/account', headers: $this->adminSessionHeaders($superAdmin)),
        );
        $this->assertFalse($content['permissions']['disable']);
        $this->assertFalse($content['permissions']['delete']);
    }

    /**
     * Modification du profil, longueurs contrôlées, rien dans le journal
     * @return void
     */
    public function testPatch(): void
    {
        $user = $this->createUserContributeur(['login' => 'hugo', 'disabled' => false]);
        $headers = $this->adminSessionHeaders($user);

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                '/admin/account',
                body: ['firstname' => 'Hugo', 'description' => '  Rédige le blog.  '],
                headers: $headers,
            ),
        );
        $this->assertSame(
            ['hugo', 'Hugo', 'Rédige le blog.'],
            [$content['login'], $content['firstname'], $content['description']],
        );

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/account',
                body: ['description' => str_repeat('a', 256)],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('description', $content['violations'][0]['propertyPath']);
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/account', body: ['disabled' => false], headers: $headers),
            422,
        );
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/account',
                body: ['disabled' => true, 'login' => 'autre'],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('disabled', $content['violations'][0]['propertyPath']);
        $this->em->clear();
        $this->assertFalse($this->em->find(User::class, $user->getId())->isDisabled());
        $this->assertSame([], $this->em->getRepository(ActionLog::class)->findBy(['module' => 'my_account']));
    }

    /**
     * Désactivation de soi : sessions fermées et super administrateurs prévenus ; refusée à un super administrateur
     * @return void
     */
    public function testDisable(): void
    {
        $this->generateDefaultMails();
        $options = $this->container->get(OptionSystemService::class);
        $options->saveValueByKee(OptionSystem::OS_MAIL_NOTIFICATION->value, '1');
        $options->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '1');
        $superAdmin = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $user = $this->createUserContributeur(['login' => 'hugo', 'disabled' => false]);
        $superAdminHeaders = $this->adminSessionHeaders($superAdmin);

        $response = $this->requestV2(
            'PATCH',
            '/admin/account',
            body: ['disabled' => true],
            headers: $this->adminSessionHeaders($user),
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->em->clear();
        $this->assertTrue($this->em->find(User::class, $user->getId())->isDisabled());
        $this->assertSame([], $this->em->getRepository(UserSession::class)->findBy(['user' => $user->getId()]));
        $this->assertCount(1, $this->getMailerMessages());
        $this->assertCount(1, $this->em->find(User::class, $superAdmin->getId())->getNotifications());

        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/account', body: ['disabled' => true], headers: $superAdminHeaders),
            409,
        );
    }

    /**
     * Suppression de soi selon les options ; refusée quand elle est fermée et à un super administrateur
     * @return void
     */
    public function testDelete(): void
    {
        $this->setDeletion('anonymize');
        $user = $this->createUserContributeur(['login' => 'hugo', 'disabled' => false]);
        $response = $this->requestV2('DELETE', '/admin/account', headers: $this->adminSessionHeaders($user));
        $this->assertEquals(204, $response->getStatusCode());
        $this->em->clear();
        $this->assertSame(Anonymous::LOGIN, $this->em->find(User::class, $user->getId())->getLogin());

        $this->setDeletion('delete');
        $user = $this->createUserContributeur(['disabled' => false]);
        $id = $user->getId();
        $response = $this->requestV2('DELETE', '/admin/account', headers: $this->adminSessionHeaders($user));
        $this->assertEquals(204, $response->getStatusCode(), (string) $response->getContent());
        $this->em->clear();
        $this->assertNull($this->em->find(User::class, $id));

        $this->setDeletion(null);
        $user = $this->createUserContributeur(['disabled' => false]);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/account', headers: $this->adminSessionHeaders($user)),
            409,
        );
        $this->setDeletion('delete');
        $superAdmin = $this->createUserSuperAdmin(['disabled' => false]);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/account', headers: $this->adminSessionHeaders($superAdmin)),
            409,
        );
    }

    /**
     * Avatar : remplacement, ancien fichier supprimé, type et poids contrôlés, retrait
     * @return void
     */
    public function testAvatar(): void
    {
        $directory = (string) $this->container->getParameter('app.folder.upload.avatar');
        $old = 'test-ancien-' . uniqid() . '.png';
        file_put_contents($directory . '/' . $old, TestImage::png());
        $user = $this->createUserContributeur(['avatar' => $old, 'disabled' => false]);
        $headers = $this->adminSessionHeaders($user);

        $response = $this->upload(['file' => $this->image(TestImage::png(), 'moi.png')], $headers);
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminAccountAvatar::class);
        $avatar = (string) $this->decode($response)['avatar'];
        $this->assertStringEndsWith('.png', $avatar);
        $this->assertFileDoesNotExist($directory . '/' . $old);
        $this->em->clear();
        $name = (string) $this->em->find(User::class, $user->getId())->getAvatar();
        $this->assertFileExists($directory . '/' . $name);

        $content = $this->assertProblem($this->upload(['file' => $this->image('texte', 'moi.png')], $headers), 422);
        $this->assertSame('file', $content['violations'][0]['propertyPath']);

        $this->assertEquals(
            204,
            $this->requestV2('DELETE', '/admin/account_avatar', headers: $headers)->getStatusCode(),
        );
        $this->assertFileDoesNotExist($directory . '/' . $name);
        $this->em->clear();
        $this->assertNull($this->em->find(User::class, $user->getId())->getAvatar());
    }

    /**
     * Mot de passe : actuel exact, une violation par règle manquante, autres sessions fermées, session courante gardée
     * @return void
     */
    public function testPassword(): void
    {
        $user = $this->createUserContributeur(['password' => 'Ancien123!', 'disabled' => false]);
        $headers = $this->adminSessionHeaders($user);
        $this->adminSessionHeaders($user);

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/account_password',
                body: ['currentPassword' => 'Faux123!', 'password' => 'court'],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame(
            ['currentPassword', 'password', 'password', 'password', 'password'],
            array_column($content['violations'], 'propertyPath'),
        );

        $response = $this->requestV2(
            'PATCH',
            '/admin/account_password',
            body: ['currentPassword' => 'Ancien123!', 'password' => 'Nouveau456?'],
            headers: $headers,
        );
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertCount(1, $this->em->getRepository(UserSession::class)->findBy(['user' => $user->getId()]));
        $this->assertEquals(200, $this->requestV2('GET', '/admin/account', headers: $headers)->getStatusCode());
    }

    /**
     * @param string|null $mode anonymize, delete ou null (fermée)
     * @return void
     */
    private function setDeletion(?string $mode): void
    {
        $options = $this->container->get(OptionSystemService::class);
        $options->saveValueByKee(OptionSystem::OS_ALLOW_DELETE_DATA->value, $mode === null ? '0' : '1');
        $options->saveValueByKee(OptionSystem::OS_REPLACE_DELETE_USER->value, $mode === 'anonymize' ? '1' : '0');
    }

    /**
     * Envoi multipart de l'avatar
     * @param array<string, UploadedFile> $files
     * @param array<string, string> $headers
     * @return Response
     */
    private function upload(array $files, array $headers): Response
    {
        $server = [...$headers, 'HTTP_ACCEPT_LANGUAGE' => '', 'HTTP_ACCEPT' => 'application/ld+json'];
        $server['CONTENT_TYPE'] = 'multipart/form-data';
        $this->client->request('POST', self::PREFIX . '/admin/account_avatar', [], $files, $server);
        return $this->client->getResponse();
    }

    /**
     * @param string $bytes
     * @param string $name
     * @return UploadedFile
     */
    private function image(string $bytes, string $name): UploadedFile
    {
        return new UploadedFile(TestImage::file($bytes), $name, test: true);
    }
}
