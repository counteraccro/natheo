<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données sans lesquelles le site ne fonctionne pas : emails, tokens d'API, options du site et compte fondateur.
 * Chaque méthode peut être rejouée sans créer de doublon
 */

namespace App\Service\Api\Installation;

use App\Entity\Admin\System\ApiToken;
use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\MailTranslation;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\User\Role;
use App\Enum\Admin\System\User\UserDataKey;
use App\Service\Admin\NotificationService;
use App\Service\Admin\System\Mail\KeyWord;
use App\Service\Api\AppApiService;
use App\Service\Global\Token\TokenGenerator;
use App\Service\Global\Token\TokenHasher;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Service\Attribute\Required;

class InstallationDataService extends AppApiService
{
    /**
     * Dossier des données d'installation, depuis la racine du projet
     * @var string
     */
    private const string DATA_FOLDER = '/config/cms/install/';

    private const string FOUNDER_AVATAR = 'avatar-2.png';

    private UserPasswordHasherInterface $passwordHasher;

    private NotificationService $notificationService;

    /**
     * @param UserPasswordHasherInterface $passwordHasher
     * @param NotificationService $notificationService
     * @return void
     */
    #[Required]
    public function setInstallationServices(
        UserPasswordHasherInterface $passwordHasher,
        NotificationService $notificationService,
    ): void {
        $this->passwordHasher = $passwordHasher;
        $this->notificationService = $notificationService;
    }

    /**
     * Crée les emails absents de la base, un email déjà présent garde ses textes
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createMails(): void
    {
        $entityManager = $this->getEntityManager();
        foreach ($this->readData('mails.yaml')['mail'] as $data) {
            if ($this->findOneBy(Mail::class, 'key', $data['key']) !== null) {
                continue;
            }
            $mail = (new Mail())
                ->setKey($data['key'])
                ->setTitle($data['title'])
                ->setDescription($data['description'])
                ->setKeyWords((new KeyWord($data['keyWords']))->getStringTabKeyWord());
            foreach ($data['translate'] as $translation) {
                $mail->addMailTranslation(
                    (new MailTranslation())
                        ->setLocale($translation['locale'])
                        ->setTitle($translation['title'])
                        ->setContent($translation['content']),
                );
            }
            $entityManager->persist($mail);
        }
        $entityManager->flush();
    }

    /**
     * Crée le token du site public, enregistré dans l'option front_api_token, et le token interne du back-office
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createApiTokens(): void
    {
        $data = $this->readData('api_tokens.yaml');

        $this->getEntityManager()->wrapInTransaction(function () use ($data): void {
            $current = $this->getSystemOptions()->string(SystemOption::FRONT_API_TOKEN);
            if ($current === '' || $this->findOneBy(ApiToken::class, 'token', TokenHasher::hash($current)) === null) {
                $token = TokenGenerator::generate();
                $this->save($this->buildApiToken($data['front'], $token));
                $this->getSystemOptions()->set(SystemOption::FRONT_API_TOKEN, $token);
            }
            if ($this->findOneBy(ApiToken::class, 'internal', true) === null) {
                $this->save($this->buildApiToken($data['back_office'], TokenGenerator::generate()));
            }
        });
    }

    /**
     * Enregistre le nom, la langue par défaut et l'adresse du site
     * @param string $name
     * @param string $locale
     * @param string $address
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \InvalidArgumentException pour une valeur invalide
     */
    public function saveSiteOptions(string $name, string $locale, string $address): void
    {
        $this->getEntityManager()->wrapInTransaction(function () use ($name, $locale, $address): void {
            $this->getSystemOptions()->set(SystemOption::DEFAULT_LANGUAGE, $locale);
            $this->getSystemOptions()->set(SystemOption::SITE_NAME, $name);
            $this->getSystemOptions()->set(SystemOption::SITE_ADDRESS, $address);
        });
    }

    /**
     * Crée le compte fondateur avec sa notification de bienvenue et le guide de démarrage du tableau de bord ; un
     * fondateur déjà créé reçoit l'identifiant, l'email et le mot de passe donnés
     * @param string $login
     * @param string $email
     * @param string $password mot de passe en clair
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createFounder(string $login, string $email, string $password): User
    {
        $user = $this->findOneBy(User::class, 'founder', true);
        $isNew = $user === null;
        $user ??= (new User())
            ->setFounder(true)
            ->setRoles([Role::SUPER_ADMIN->value])
            ->setDisabled(false)
            ->setAnonymous(false)
            ->setAvatar(self::FOUNDER_AVATAR);

        $user->setLogin($login)->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        if ($isNew) {
            $user->setUserDataValue(UserDataKey::HELP_FIRST_CONNEXION->value, '1');
            $this->notificationService->addForFixture($user, Notification::NEW_FONDATEUR->value, ['login' => $login]);
        }
        $this->save($user);

        return $user;
    }

    /**
     * @param array{name: string, roles?: string, scope?: string, internal?: bool, comment: string, disabled: bool} $data
     * @param string $token token en clair, seul son hash est enregistré
     * @return ApiToken
     */
    private function buildApiToken(array $data, string $token): ApiToken
    {
        $apiToken = (new ApiToken())
            ->setName($data['name'])
            ->setComment($data['comment'])
            ->setDisabled($data['disabled'])
            ->setToken(TokenHasher::hash($token));
        if (isset($data['roles'])) {
            $apiToken->setRoles([$data['roles']]);
        }
        if (isset($data['scope'])) {
            $apiToken->setScope(ApiTokenScope::{$data['scope']});
        }
        if (isset($data['internal'])) {
            $apiToken->setInternal($data['internal']);
        }
        return $apiToken;
    }

    /**
     * @param string $file
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function readData(string $file): array
    {
        return Yaml::parseFile($this->getKernel()->getProjectDir() . self::DATA_FOLDER . $file);
    }
}
