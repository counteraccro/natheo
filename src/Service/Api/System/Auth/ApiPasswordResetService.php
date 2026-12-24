<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Demande de réinitialisation et choix du mot de passe par le lien reçu par email, sans connexion
 */

namespace App\Service\Api\System\Auth;

use App\Api\V2\Exception\TooManyRequestsException;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Service\Admin\System\User\UserDataService;
use App\Service\Admin\System\User\UserMailService;
use App\Service\Api\Admin\ActionLogService;
use App\Service\Api\AppApiService;
use App\Service\SecurityService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Service\Attribute\Required;

class ApiPasswordResetService extends AppApiService
{
    /**
     * Nom de la ressource inscrite au journal des actions
     * @var string
     */
    public const string LOG_RESOURCE = 'PasswordReset';

    private UserMailService $userMailService;

    private UserDataService $userDataService;

    private SecurityService $securityService;

    private ActionLogService $actionLogService;

    private RateLimiterFactoryInterface $requestLimiter;

    private RateLimiterFactoryInterface $resetLimiter;

    /**
     * @param UserMailService $userMailService
     * @param UserDataService $userDataService
     * @param SecurityService $securityService
     * @param ActionLogService $actionLogService
     * @param RateLimiterFactoryInterface $requestLimiter
     * @param RateLimiterFactoryInterface $resetLimiter
     * @return void
     */
    #[Required]
    public function setPasswordResetServices(
        UserMailService $userMailService,
        UserDataService $userDataService,
        SecurityService $securityService,
        ActionLogService $actionLogService,
        #[Autowire(service: 'limiter.password_reset_request')] RateLimiterFactoryInterface $requestLimiter,
        #[Autowire(service: 'limiter.password_reset')] RateLimiterFactoryInterface $resetLimiter,
    ): void {
        $this->userMailService = $userMailService;
        $this->userDataService = $userDataService;
        $this->securityService = $securityService;
        $this->actionLogService = $actionLogService;
        $this->requestLimiter = $requestLimiter;
        $this->resetLimiter = $resetLimiter;
    }

    /**
     * Consomme une demande pour l'IP et pour l'email
     * @param string $clientIp
     * @param string $email
     * @return int|null secondes avant une nouvelle demande, null si la demande est acceptée
     */
    public function consumeRequestLimit(string $clientIp, string $email): ?int
    {
        $emailHash = hash('sha256', mb_strtolower(trim($email)));
        foreach (['ip-' . $clientIp, 'email-' . $emailHash] as $key) {
            $limit = $this->requestLimiter->create($key)->consume();
            if (!$limit->isAccepted()) {
                return TooManyRequestsException::secondsBefore($limit);
            }
        }
        return null;
    }

    /**
     * Envoie le lien de choix du mot de passe à un compte actif et non anonymisé, rien sinon
     * @param string $email
     * @param string|null $locale langue par défaut du site si null
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function request(string $email, ?string $locale): void
    {
        $user = $this->getRepository(User::class)->findOneBy(['email' => trim($email)]);
        if (!($user instanceof User) || $user->isDisabled() || $user->isAnonymous()) {
            return;
        }
        $this->userMailService->sendChangePassword($user, $locale ?? $this->getSystemOptions()->defaultLanguage());
    }

    /**
     * Consomme une tentative de choix du mot de passe pour l'IP
     * @param string $clientIp
     * @return int|null secondes avant une nouvelle tentative, null si la tentative est acceptée
     */
    public function consumeResetLimit(string $clientIp): ?int
    {
        $limit = $this->resetLimiter->create($clientIp)->consume();
        return $limit->isAccepted() ? null : TooManyRequestsException::secondsBefore($limit);
    }

    /**
     * Utilisateur d'une clé connue et encore valable
     * @param string $key
     * @return User|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findUserByKey(string $key): ?User
    {
        return $this->securityService->canChangePassword($key);
    }

    /**
     * Enregistre le mot de passe, efface la clé et inscrit l'action au journal ; les sessions d'API de
     * l'utilisateur sont fermées par UserSessionRevocationListener
     * @param User $user
     * @param string $password
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function reset(User $user, string $password): void
    {
        $this->getUserService()->updatePassword($user, $password);
        $this->userDataService->removeResetPasswordKey($user);
        $this->actionLogService->logUser(
            $user,
            CoreModuleId::MY_ACCOUNT->value,
            ActionLogAction::UPDATE->value,
            self::LOG_RESOURCE,
            (string) $user->getId(),
        );
    }
}
