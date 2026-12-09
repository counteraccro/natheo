<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Test du UserService
 */

namespace App\Tests\Service\Admin\System\User;

use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Options\OptionUser;
use App\Enum\Admin\System\User\UserDataKey;
use App\Entity\Admin\Tools\SqlManager;
use App\Service\Admin\System\User\UserService;
use App\Tests\AppWebTestCase;
use App\Service\Admin\System\User\Anonymous;
use App\Enum\Admin\System\User\Role;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;

class UserServiceTest extends AppWebTestCase
{
    /**
     * @var UserService
     */
    private UserService $userService;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->userService = $this->container->get(UserService::class);
    }

    /**
     * test le listing grid
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetAllFormatToGrid(): void
    {
        $user = $this->createUser();
        $this->createUserContributeur();
        $result = $this->userService->getAllFormatToGrid(1, 10, []);

        $this->assertArrayHasKey('nb', $result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('column', $result);
        $this->assertArrayHasKey('sql', $result);
        $this->assertArrayHasKey('translate', $result);
        $this->assertEquals(2, $result['nb']);
        $this->assertCount(2, $result['data']);

        $result = $this->userService->getAllFormatToGrid(1, 10, ['search' => $user->getLogin()]);
        $this->assertCount(1, $result['data']);
    }

    /**
     * Test le listing grid avec recherche
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetAllFormatToGridWitchSearch(): void
    {
        $user = $this->createUser();
        $result = $this->userService->getAllFormatToGrid(1, 10, ['search' => self::getFaker()->name()]);
        $this->assertEquals(0, $result['nb']);
        $this->assertCount(0, $result['data']);

        $result = $this->userService->getAllFormatToGrid(1, 10, ['search' => $user->getLogin()]);
        $this->assertEquals(1, $result['nb']);
        $this->assertCount(1, $result['data']);
    }

    /**
     * Mise à jour mot de passe
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testUpdatePassword(): void
    {
        $user = $this->createUser();
        $password = $user->getPassword();
        $this->userService->updatePassword($user, self::getFaker()->password());

        $userUpdate = $this->userService->findOneById(User::class, $user->getId());
        $this->assertNotNull($userUpdate);
        $this->assertNotEquals($password, $userUpdate->getPassword());
    }

    /**
     * Test anonymisation
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testAnonymizer(): void
    {
        $user = $this->createUser(['description' => 'Présentation', 'avatar' => $this->createAvatarFile()]);
        $avatarPath = $this->avatarPath($user->getAvatar());
        $this->createUserData($user, ['key' => UserDataKey::LAST_CONNEXION->value, 'value' => '2026-12-01']);

        $email = $user->getEmail();
        $password = $user->getPassword();

        $this->userService->anonymizer($user);
        /** @var User $user */
        $user = $this->userService->findOneById(User::class, $user->getId());

        $this->assertEquals(Anonymous::FIRST_NAME, $user->getFirstName());
        $this->assertEquals(Anonymous::LAST_NAME, $user->getLastName());
        $this->assertEquals(Anonymous::LOGIN, $user->getLogin());
        $this->assertNotEquals($password, $user->getPassword());
        $this->assertNotEquals($email, $user->getPassword());
        $this->assertTrue($user->isDisabled());
        $this->assertTrue($user->isAnonymous());
        $this->assertFalse($user->isFounder());
        $this->assertCount(0, $user->getOptionsUser()->toArray());
        $this->assertNull($user->getAvatar());
        $this->assertNull($user->getDescription());
        $this->assertCount(0, $user->getUserData()->toArray());
        $this->assertFileDoesNotExist($avatarPath);
    }

    /**
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetByRole(): void
    {
        $founder = $this->createUserFounder();
        $superAdmin = $this->createUserSuperAdmin();
        $this->createUserSuperAdmin(['disabled' => true]);
        $contributeur = $this->createUserContributeur();

        $result = $this->userService->getByRole(Role::SUPER_ADMIN->value);
        $this->assertCount(2, $result);
        $this->assertEquals($founder->getId(), $result[0]->getId());
        $this->assertEquals($superAdmin->getId(), $result[1]->getId());

        $result = $this->userService->getByRole(Role::CONTRIBUTOR->value);
        $this->assertCount(1, $result);
        $this->assertEquals($contributeur->getId(), $result[0]->getId());
    }

    /**
     * Retourne une liste d'email en fonction d'un user
     * @return void
     */
    public function testGetTabMailByListeUser(): void
    {
        $array = [
            ($user = $this->createUser()),
            ($user2 = $this->createUserFounder()),
            ($user3 = $this->createUserContributeur()),
        ];

        $result = $this->userService->getTabMailByListeUser($array);
        $this->assertCount(3, $result);
        $this->assertEquals($user->getEmail(), $result[0]);
        $this->assertEquals($user2->getEmail(), $result[1]);
        $this->assertEquals($user3->getEmail(), $result[2]);
    }

    /**
     * Créer un nouvel user
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testAddUser(): void
    {
        $user = $this->createUser([], false);
        $user->removeAllOptionsUser($user->getOptionsUser());

        $user->setLogin(null);
        $user = $this->userService->addUser($user);

        $this->assertSame(explode('@', $user->getEmail())[0], $user->getLogin());

        $this->container->get('doctrine')->getManager()->clear();
        /** @var User $result */
        $result = $this->userService->findOneById(User::class, $user->getId());
        $this->assertNotNull($result);
        $keys = array_map(fn($option) => $option->getKey(), $result->getOptionsUser()->toArray());
        $this->assertEqualsCanonicalizing(
            [
                OptionUser::OU_DEFAULT_LANGUAGE->value,
                OptionUser::OU_NB_ELEMENT->value,
                OptionUser::OU_DEFAULT_PERSONAL_DATA_RENDER->value,
                OptionUser::OU_ADMIN_THEME->value,
            ],
            $keys,
        );
    }

    /**
     * Récupération d'un utilisateur en fonction de son login/password
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetUserByEmailAndPassword(): void
    {
        $password = self::getFaker()->password();
        $user = $this->createUser(['disabled' => false, 'anonymous' => false, 'password' => $password]);

        $result = $this->userService->getUserByEmailAndPassword($user->getEmail(), $password);
        $this->assertNotNull($result);

        $result = $this->userService->getUserByEmailAndPassword(self::getFaker()->email(), $password);
        $this->assertNull($result);

        $result = $this->userService->getUserByEmailAndPassword($user->getEmail(), self::getFaker()->password());
        $this->assertNull($result);

        $password = self::getFaker()->password();
        $user = $this->createUser(['disabled' => true, 'anonymous' => true, 'password' => $password]);
        $result = $this->userService->getUserByEmailAndPassword($user->getEmail(), $password);
        $this->assertNull($result);
    }

    /**
     * Test méthode canManage()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testCanManage(): void
    {
        $founder = $this->createUserFounder();
        $superAdmin = $this->createUserSuperAdmin();
        $otherSuperAdmin = $this->createUserSuperAdmin();
        $contributeur = $this->createUserContributeur();

        $this->assertTrue($this->userService->canManage($contributeur, $superAdmin));
        $this->assertFalse($this->userService->canManage($otherSuperAdmin, $superAdmin));
        $this->assertFalse($this->userService->canManage($superAdmin, $superAdmin));
        $this->assertFalse($this->userService->canManage($founder, $superAdmin));

        $this->assertTrue($this->userService->canManage($superAdmin, $founder));
        $this->assertFalse($this->userService->canManage($founder, $founder));

        $anonymous = $this->createUserContributeur(['anonymous' => true, 'disabled' => true]);
        $this->assertFalse($this->userService->canManage($anonymous, $founder));
        $this->assertFalse($this->userService->canManage($anonymous, $superAdmin));
    }

    /**
     * Seul le fondateur donne le rôle super admin
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testCanGiveRole(): void
    {
        $founder = $this->createUserFounder();
        $superAdmin = $this->createUserSuperAdmin();

        $this->assertTrue($this->userService->canGiveRole(Role::SUPER_ADMIN, $founder));
        $this->assertFalse($this->userService->canGiveRole(Role::SUPER_ADMIN, $superAdmin));
        foreach ([Role::USER, Role::CONTRIBUTOR, Role::ADMIN] as $role) {
            $this->assertTrue($this->userService->canGiveRole($role, $superAdmin));
        }
    }

    /**
     * Test méthode isValidPassword()
     * @return void
     */
    public function testIsValidPassword(): void
    {
        $this->assertTrue($this->userService->isValidPassword('Azerty123!'));
        $this->assertFalse($this->userService->isValidPassword('Az1!'));
        $this->assertFalse($this->userService->isValidPassword('azerty123!'));
        $this->assertFalse($this->userService->isValidPassword('AZERTY123!'));
        $this->assertFalse($this->userService->isValidPassword('Azertyuiop!'));
        $this->assertFalse($this->userService->isValidPassword('Azerty1234'));
    }

    /**
     * Suppression d'un utilisateur : ses contenus restent sans auteur, les révisions de sa page pas encore créée partent
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testRemoveUser(): void
    {
        $user = $this->createUserContributeur(['avatar' => $this->createAvatarFile()]);
        $avatarPath = $this->avatarPath($user->getAvatar());
        $landing = $this->createPage($user, ['landingPage' => true]);
        $other = $this->createPage();
        $faq = $this->createFaq($user);
        $menu = $this->createMenu($user);
        $sql = $this->createSqlManager($user);
        $comment = $this->createComment($other, $user);
        $kept = $this->createRevision($other, $user);
        $removed = $this->createRevision(null, $user);
        $ids = [$user->getId(), $kept->getId(), $removed->getId()];

        $this->userService->removeUser($user);
        $em = $this->container->get('doctrine')->getManager();
        $em->clear();

        $this->assertNull($em->find(User::class, $ids[0]));
        $landing = $em->find(Page::class, $landing->getId());
        $this->assertNotNull($landing);
        $this->assertTrue($landing->isLandingPage());
        $this->assertNull($landing->getUser());
        $this->assertNull($em->find(Faq::class, $faq->getId())?->getUser());
        $this->assertNotNull($em->find(Faq::class, $faq->getId()));
        $this->assertNotNull($em->find(Menu::class, $menu->getId()));
        $this->assertNull($em->find(Menu::class, $menu->getId())->getUser());
        $this->assertNotNull($em->find(SqlManager::class, $sql->getId()));
        $this->assertNull($em->find(SqlManager::class, $sql->getId())->getUser());
        $this->assertNull($em->find(Comment::class, $comment->getId())->getUserModeration());
        $this->assertNotNull($em->find(PageRevision::class, $ids[1]));
        $this->assertNull($em->find(PageRevision::class, $ids[1])->getUser());
        $this->assertNull($em->find(PageRevision::class, $ids[2]));
        $this->assertFileDoesNotExist($avatarPath);
    }

    /**
     * Crée un fichier d'avatar dans le dossier des avatars
     * @return string nom du fichier
     */
    private function createAvatarFile(): string
    {
        $name = 'test-avatar-' . uniqid() . '.png';
        (new Filesystem())->dumpFile($this->avatarPath($name), 'png');
        return $name;
    }

    /**
     * Chemin du fichier d'un avatar
     * @param string $name
     * @return string
     */
    private function avatarPath(string $name): string
    {
        return $this->container->getParameter('app.folder.upload.avatar') . DIRECTORY_SEPARATOR . $name;
    }

    /**
     * Révision de $page, ou de la page pas encore créée de $user si $page est null
     * @param Page|null $page
     * @param User $user
     * @return PageRevision
     */
    private function createRevision(?Page $page, User $user): PageRevision
    {
        $revision = (new PageRevision())->setPage($page)->setUser($user)->setData([]);
        $this->persistAndFlush($revision);
        return $revision;
    }
}
