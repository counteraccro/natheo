<?php

declare(strict_types=1);
/**
 * Authentification sur le site
 * @author Gourdon Aymeric
 * @version 2.0
 */

namespace App\Controller;

use App\Entity\Admin\System\User;
use App\Service\Admin\App\ContentSecurityPolicyService;
use App\Service\Admin\System\Auth\AuthPageService;
use App\Service\Installation\InstallationService;
use App\Service\SecurityService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

#[
    Route(
        '{_locale}/admin/',
        name: 'auth_',
        requirements: ['_locale' => '%app.supported_locales%'],
        defaults: ['_locale' => '%app.default_locale%'],
    ),
]
class SecurityController extends AbstractController
{
    public function __construct(
        private readonly AuthPageService $authPageService,
        private readonly ContentSecurityPolicyService $contentSecurityPolicy,
    ) {}

    /**
     * Connexion ; ?password=changed après le choix d'un mot de passe
     * @param Request $request
     * @param AuthenticationUtils $authenticationUtils
     * @param InstallationService $installationService
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route(path: 'login', name: 'user_login')]
    public function login(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        InstallationService $installationService,
    ): Response {
        if (!$installationService->checkSchema()) {
            return $this->redirectToRoute('installation_step_0');
        }

        if (!$installationService->checkDataExiste(User::class)) {
            return $this->redirectToRoute('installation_step_2');
        }

        return $this->renderAuth(
            $this->authPageService->getLogin(
                $request->getLocale(),
                $authenticationUtils->getLastUsername(),
                $authenticationUtils->getLastAuthenticationError(),
                $request->query->get('password') === 'changed',
            ),
        );
    }

    #[Route(path: 'logout', name: 'logout')]
    public function logout(): void {}

    /**
     * Choix du mot de passe à partir du lien reçu par email ; lien inconnu ou expiré en 404
     * @param string $key
     * @param Request $request
     * @param SecurityService $securityService
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \DateMalformedIntervalStringException
     */
    #[Route(path: 'change-password/{key}', name: 'change_password_user', methods: ['GET'])]
    #[Route(path: 'new-password/{key}', name: 'change_new_password_user', methods: ['GET'])]
    public function changePassword(string $key, Request $request, SecurityService $securityService): Response
    {
        $user = $securityService->canChangePassword($key);
        $response = $this->renderAuth(
            $this->authPageService->getPassword(
                $request->getLocale(),
                $key,
                $user,
                $request->attributes->get('_route') === 'auth_change_new_password_user',
            ),
        );
        if ($user === null) {
            $response->setStatusCode(Response::HTTP_NOT_FOUND);
        }
        // La clé du lien ne doit pas partir vers un autre site
        $response->headers->set('Referrer-Policy', 'no-referrer');
        return $response;
    }

    /**
     * Demande d'un lien de choix du mot de passe
     * @param Request $request
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('reset-password/update', name: 'reset_password_user', methods: ['GET'])]
    public function resetPassword(Request $request): Response
    {
        return $this->renderAuth($this->authPageService->getForgot($request->getLocale()));
    }

    /**
     * Vérification pour authentification
     * @return never
     */
    #[Route('/login_check', name: 'login_check')]
    public function check(): never
    {
        throw new \LogicException('This code should never be reached');
    }

    /**
     * Page Vue d'authentification, avec sa CSP
     * @param array<string, mixed> $bootstrap
     * @return Response
     */
    private function renderAuth(array $bootstrap): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $response = $this->render('security/auth.html.twig', [
            'locale' => $bootstrap['locale'],
            'siteName' => $bootstrap['site']['name'],
            'nonce' => $nonce,
            'bootstrap' => json_encode(
                $bootstrap,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            ),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy->build($nonce));
        return $response;
    }
}
