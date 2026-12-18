<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Comptes de démonstration
 */

namespace App\DataFixtures\Admin\System;

use App\DataFixtures\AppFixtures;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\User\Role;
use App\Entity\Admin\System\OptionUser;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Admin\NotificationService;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Yaml\Yaml;

class UserFixtures extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    const string USER_FIXTURES_DATA_FILE_DEMO = 'system' . DIRECTORY_SEPARATOR . 'user_demo_fixtures_data.yaml';

    /**
     * @var UserPasswordHasherInterface
     */
    private UserPasswordHasherInterface $passwordHasher;

    /**
     * @var NotificationService|mixed
     */
    private NotificationService $notificationService;

    /**
     * @param ContainerInterface $handlers
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __construct(
        #[
            AutowireLocator([
                'container' => ContainerBagInterface::class,
                'passwordHasher' => UserPasswordHasherInterface::class,
                'notificationService' => NotificationService::class,
            ]),
        ]
        private readonly ContainerInterface $handlers,
    ) {
        $this->passwordHasher = $this->handlers->get('passwordHasher');
        $this->notificationService = $this->handlers->get('notificationService');
        parent::__construct($this->handlers);
    }

    /**
     * @param ObjectManager $manager
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function load(ObjectManager $manager): void
    {
        $data = Yaml::parseFile($this->pathDataFixtures . self::USER_FIXTURES_DATA_FILE_DEMO);

        foreach ($data['user'] as $ref => $data) {
            $user = new User();
            $exclude = ['roles', 'password', 'personalDataRender'];
            foreach ($data as $key => $value) {
                if (in_array($key, $exclude)) {
                    switch ($key) {
                        case 'roles':
                            $user->setRoles([$value]);
                            break;
                        case 'password':
                            $user->setPassword($this->passwordHasher->hashPassword($user, $value));
                            break;
                        default:
                    }
                } else {
                    $this->setData($key, $value, $user);
                }
            }
            if (isset($data['personalDataRender'])) {
                $user->addOptionsUser(
                    (new OptionUser())->setKey(UserOption::NAME_DISPLAY->value)->setValue($data['personalDataRender']),
                );
            }
            $user = $this->notificationService->addForFixture($user, Notification::WELCOME->value, [
                'login' => $user->getLogin(),
                'role' => Role::highest($user->getRoles())?->getSlug(),
            ]);
            $manager->persist($user);
            $this->addReference($ref, $user);
        }
        $manager->flush();
    }

    public static function getGroups(): array
    {
        return [self::GROUP_REGISTERED, self::GROUP_USER];
    }

    /**
     * Définition de l'ordre
     * @return int
     */
    public function getOrder(): int
    {
        return 103; // smaller means sooner
    }
}
