<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * authenticate pour API
 */

namespace App\Security;

use ApiPlatform\Metadata\Exception\OperationNotFoundException;
use ApiPlatform\Metadata\Exception\ResourceClassNotFoundException;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Api\ApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ApiAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    private const string BEARER_PREFIX = 'Bearer ';

    public function __construct(
        private TranslatorInterface $translator,
        private ApiService $apiService,
        private ResourceMetadataCollectionFactoryInterface $resourceMetadataFactory,
    ) {}

    /**
     * Requête avec un token, ou requête sans token quand l'API est fermée (refusée dans authenticate()), sauf
     * sur une opération anonyme
     * @param Request $request
     * @return bool|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function supports(Request $request): ?bool
    {
        if ($this->hasBearer($request)) {
            return true;
        }
        return !$this->apiService->isApiOpen() && !$this->isAnonymousOperation($request);
    }

    /**
     * @param Request $request
     * @return Passport
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function authenticate(Request $request): Passport
    {
        if (!$this->hasBearer($request)) {
            $this->isOpenApi();
        }

        $identifier = trim(substr((string) $request->headers->get('Authorization'), strlen(self::BEARER_PREFIX)));
        return new SelfValidatingPassport(new UserBadge($identifier));
    }

    /**
     * L'API fermée ne refuse que les tokens publics : le back-office garde son accès
     * @param Request $request
     * @param TokenInterface $token
     * @param string $firewallName
     * @return Response|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $user = $token->getUser();
        if (!($user instanceof ApiUser) || $user->getApiToken()->getScope() !== ApiTokenScope::BACK_OFFICE) {
            $this->isOpenApi();
        }
        return null;
    }

    /**
     * @param Request $request
     * @param AuthenticationException $exception
     * @return Response|null
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        throw new HttpException(
            Response::HTTP_UNAUTHORIZED,
            $this->translator->trans('api_errors.authentication.failure', domain: 'api_errors'),
            headers: ['WWW-Authenticate' => 'Bearer error="invalid_token"'],
        );
    }

    /**
     * Requête sans token sur une route protégée
     * @param Request $request
     * @param AuthenticationException|null $authException
     * @return Response
     */
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        throw new HttpException(
            Response::HTTP_UNAUTHORIZED,
            $this->translator->trans('api_errors.authentication.required', domain: 'api_errors'),
            headers: ['WWW-Authenticate' => 'Bearer'],
        );
    }

    /**
     * @param Request $request
     * @return bool
     */
    private function hasBearer(Request $request): bool
    {
        return str_starts_with((string) $request->headers->get('Authorization'), self::BEARER_PREFIX);
    }

    /**
     * Opération de l'API v2 visée par la requête marquée OperationSecurityMetadataFactory::ANONYMOUS
     * @param Request $request
     * @return bool
     */
    private function isAnonymousOperation(Request $request): bool
    {
        $resourceClass = $request->attributes->get('_api_resource_class');
        $operationName = $request->attributes->get('_api_operation_name');
        if (!is_string($resourceClass) || !is_string($operationName)) {
            return false;
        }
        try {
            $operation = $this->resourceMetadataFactory->create($resourceClass)->getOperation($operationName);
        } catch (OperationNotFoundException | ResourceClassNotFoundException) {
            return false;
        }
        return ($operation->getExtraProperties()[OperationSecurityMetadataFactory::ANONYMOUS] ?? false) === true;
    }

    /**
     * Vérifie si l'API est ouverte ou non
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function isOpenApi(): void
    {
        if (!$this->apiService->isApiOpen()) {
            throw new HttpException(
                Response::HTTP_FORBIDDEN,
                $this->translator->trans('api_errors.api.not.open', domain: 'api_errors'),
            );
        }
    }
}
