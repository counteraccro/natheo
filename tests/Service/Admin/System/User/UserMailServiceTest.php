<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests du UserMailService
 */

namespace App\Tests\Service\Admin\System\User;

use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Enum\Admin\System\User\UserDataKey;
use App\Service\Admin\System\MailService;
use App\Service\Admin\System\OptionSystemService;
use App\Service\Admin\System\User\UserMailService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportException;

class UserMailServiceTest extends AppWebTestCase
{
    /**
     * @var UserMailService
     */
    private UserMailService $userMailService;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->userMailService = $this->container->get(UserMailService::class);
        $this->generateDefaultMails();
    }

    /**
     * L'email de création part vers le nouveau compte avec une clé de réinitialisation
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testSendAccountCreated(): void
    {
        $user = $this->createUser();

        $this->assertTrue($this->userMailService->sendAccountCreated($user, $this->createUserFounder()));

        $messages = $this->getMailerMessages();
        $this->assertCount(1, $messages);
        $this->assertSame($user->getEmail(), $messages[0]->getTo()[0]->getAddress());
        $this->assertNotNull($user->getUserDataValue(UserDataKey::RESET_PASSWORD->value));
    }

    /**
     * L'email de réinitialisation part vers le compte avec une clé de réinitialisation
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testSendPasswordReset(): void
    {
        $user = $this->createUser();

        $this->assertTrue($this->userMailService->sendPasswordReset($user, $this->createUserSuperAdmin()));

        $messages = $this->getMailerMessages();
        $this->assertCount(1, $messages);
        $this->assertSame($user->getEmail(), $messages[0]->getTo()[0]->getAddress());
        $this->assertNotNull($user->getUserDataValue(UserDataKey::RESET_PASSWORD->value));
    }

    /**
     * Les super admins sont prévenus d'une désactivation ou d'une suppression de soi si l'option est active
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testSendToSuperAdmins(): void
    {
        $superAdmin = $this->createUserSuperAdmin();
        $user = $this->createUserContributeur();
        $optionSystemService = $this->container->get(OptionSystemService::class);

        $optionSystemService->saveValueByKee(OptionSystem::OS_MAIL_NOTIFICATION->value, '0');
        $this->assertTrue($this->userMailService->sendSelfDisabled($user));
        $this->assertCount(0, $this->getMailerMessages());

        $optionSystemService->saveValueByKee(OptionSystem::OS_MAIL_NOTIFICATION->value, '1');
        $this->assertTrue($this->userMailService->sendSelfDisabled($user));
        $this->assertTrue($this->userMailService->sendSelfRemoved($user, true));
        $this->assertTrue($this->userMailService->sendSelfRemoved($user, false));

        $messages = $this->getMailerMessages();
        $this->assertCount(3, $messages);
        foreach ($messages as $message) {
            $this->assertSame($superAdmin->getEmail(), $message->getTo()[0]->getAddress());
        }
    }

    /**
     * Une erreur d'envoi est journalisée et renvoie false sans exception
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testSendError(): void
    {
        $realMailService = $this->container->get(MailService::class);
        $mailService = $this->createStub(MailService::class);
        $mailService->method('getByKey')->willReturnCallback(fn(string $key) => $realMailService->getByKey($key));
        $mailService->method('getDefaultParams')->willReturn([]);
        $mailService->method('sendMail')->willThrowException(new TransportException('Serveur injoignable'));

        $handlers = (new \ReflectionProperty(UserMailService::class, 'handlers'))->getValue($this->userMailService);
        $service = new UserMailService($handlers, $mailService);

        $this->assertFalse($service->sendPasswordReset($this->createUser(), $this->createUserSuperAdmin()));
    }

    /**
     * Un modèle d'email absent est journalisé et renvoie false sans exception
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testMissingTemplate(): void
    {
        $em = $this->container->get('doctrine')->getManager();
        $em->remove($this->container->get(MailService::class)->getByKey(MailKey::RESET_PASSWORD->value));
        $em->flush();

        $this->assertFalse(
            $this->userMailService->sendPasswordReset($this->createUser(), $this->createUserSuperAdmin()),
        );
        $this->assertCount(0, $this->getMailerMessages());
    }
}
