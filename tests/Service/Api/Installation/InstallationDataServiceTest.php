<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test des données indispensables créées à l'installation
 */

namespace App\Tests\Service\Api\Installation;

use App\Entity\Admin\Notification as NotificationEntity;
use App\Entity\Admin\System\ApiToken;
use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\User\Role;
use App\Enum\Admin\System\User\UserDataKey;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Api\Installation\InstallationDataService;
use App\Service\Global\Token\TokenHasher;
use App\Tests\AppWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class InstallationDataServiceTest extends AppWebTestCase
{
    private InstallationDataService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = $this->container->get(InstallationDataService::class);
    }

    /**
     * Chaque email du site est créé dans toutes les langues, une seule fois
     * @return void
     */
    public function testCreateMails(): void
    {
        $this->service->createMails();
        $this->em->clear();

        $mails = $this->em->getRepository(Mail::class)->findAll();
        $this->assertEqualsCanonicalizing(
            array_column(MailKey::cases(), 'value'),
            array_map(static fn(Mail $mail): ?string => $mail->getKey(), $mails),
        );
        foreach ($mails as $mail) {
            $this->assertCount(3, $mail->getMailTranslations());
            $this->assertNotEmpty($mail->getKeyWords());
        }

        $mails[0]->setTitle('Titre modifié');
        $this->em->flush();
        $this->service->createMails();
        $this->em->clear();

        $this->assertCount(count($mails), $this->em->getRepository(Mail::class)->findAll());
        $this->assertSame('Titre modifié', $this->em->find(Mail::class, $mails[0]->getId())->getTitle());
    }

    /**
     * Un second appel garde les deux tokens
     * @return void
     */
    public function testCreateApiTokens(): void
    {
        $this->service->createApiTokens();
        $token = $this->systemOptions()->string(SystemOption::FRONT_API_TOKEN);
        $this->service->createApiTokens();

        $this->assertNotSame('', $token);
        $this->assertSame($token, $this->systemOptions()->string(SystemOption::FRONT_API_TOKEN));
        $repository = $this->em->getRepository(ApiToken::class);
        $this->assertCount(1, $repository->findBy(['token' => TokenHasher::hash($token)]));
        $this->assertCount(1, $repository->findBy(['internal' => true]));
    }

    /**
     * Une option qui ne correspond à aucun token reçoit un nouveau token
     * @return void
     */
    public function testCreateApiTokensReplacesUnknownToken(): void
    {
        $this->systemOptions()->set(SystemOption::FRONT_API_TOKEN, 'inconnu');
        $this->service->createApiTokens();

        $token = $this->systemOptions()->string(SystemOption::FRONT_API_TOKEN);
        $this->assertNotSame('inconnu', $token);
        $this->assertNotNull(
            $this->em->getRepository(ApiToken::class)->findOneBy(['token' => TokenHasher::hash($token)]),
        );
    }

    /**
     * @return void
     */
    public function testSaveSiteOptions(): void
    {
        $this->service->saveSiteOptions('Mon site', 'es', 'https://www.exemple.fr');

        $this->assertSame('Mon site', $this->systemOptions()->string(SystemOption::SITE_NAME));
        $this->assertSame('es', $this->systemOptions()->defaultLanguage());
        $this->assertSame('https://www.exemple.fr', $this->systemOptions()->string(SystemOption::SITE_ADDRESS));
    }

    /**
     * Une valeur refusée n'enregistre aucune des options
     * @return void
     */
    public function testSaveSiteOptionsInvalid(): void
    {
        $before = $this->systemOptions()->string(SystemOption::SITE_NAME);
        try {
            $this->service->saveSiteOptions('Mon site', 'xx', 'https://www.exemple.fr');
            $this->fail('Une langue inconnue doit être refusée');
        } catch (\InvalidArgumentException) {
            $this->assertSame($before, $this->systemOptions()->string(SystemOption::SITE_NAME));
        }
    }

    /**
     * @return void
     */
    public function testCreateFounder(): void
    {
        $id = $this->service->createFounder('camille', 'camille@exemple.fr', 'Natheo#2026')->getId();
        $this->em->clear();

        $user = $this->em->find(User::class, $id);
        $this->assertSame('camille', $user->getLogin());
        $this->assertSame('camille@exemple.fr', $user->getEmail());
        $this->assertTrue($user->isFounder());
        $this->assertFalse($user->isDisabled());
        $this->assertContains(Role::SUPER_ADMIN->value, $user->getRoles());
        $this->assertTrue($this->hasher()->isPasswordValid($user, 'Natheo#2026'));
        $this->assertSame('1', $user->getUserDataValue(UserDataKey::HELP_FIRST_CONNEXION->value));
        $this->assertCount(1, $user->getNotifications());
        /** @var NotificationEntity $notification */
        $notification = $user->getNotifications()->first();
        $this->assertSame(Notification::NEW_FONDATEUR, Notification::tryFromTitle($notification->getTitle()));
        $this->assertSame('camille', json_decode($notification->getParameters(), true)['login']);
    }

    /**
     * Un second appel modifie le fondateur au lieu d'en créer un autre
     * @return void
     */
    public function testCreateFounderTwice(): void
    {
        $id = $this->service->createFounder('camille', 'camille@exemple.fr', 'Natheo#2026')->getId();
        $this->service->createFounder('alex', 'alex@exemple.fr', 'Natheo#2027');
        $this->em->clear();

        $founders = $this->em->getRepository(User::class)->findBy(['founder' => true]);
        $this->assertCount(1, $founders);
        $this->assertSame($id, $founders[0]->getId());
        $this->assertSame('alex', $founders[0]->getLogin());
        $this->assertTrue($this->hasher()->isPasswordValid($founders[0], 'Natheo#2027'));
        $this->assertCount(1, $founders[0]->getNotifications());
    }

    /**
     * @return SystemOptions
     */
    private function systemOptions(): SystemOptions
    {
        return $this->container->get(SystemOptions::class);
    }

    /**
     * @return UserPasswordHasherInterface
     */
    private function hasher(): UserPasswordHasherInterface
    {
        return $this->container->get(UserPasswordHasherInterface::class);
    }
}
