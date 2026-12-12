<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Page de l'application Vue du back-office et renouvellement de son access token
 */

namespace App\Controller\Admin;

use App\Service\Admin\App\AdminAppBootstrapService;
use App\Service\Admin\App\ContentSecurityPolicyService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AdminAppController extends AppAdminController
{
    /**
     * Page de l'application pour toute navigation sous /admin/<langue>/ qu'aucune page Twig ne sert. La racine renvoie
     * vers le tableau de bord. Les appels AJAX et les autres méthodes gardent le 404 ou le 405 de Symfony
     * @param Request $request
     * @param AdminAppBootstrapService $bootstrapService
     * @param ContentSecurityPolicyService $contentSecurityPolicy
     * @param string $path
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[
        Route(
            '/admin/{_locale}/{path}',
            name: 'admin_app',
            requirements: ['_locale' => '%app.supported_locales%', 'path' => '.*'],
            defaults: ['path' => ''],
            condition: "request.isMethod('GET') and 'text/html' in request.getAcceptableContentTypes()",
            priority: -100,
        ),
    ]
    public function index(
        Request $request,
        AdminAppBootstrapService $bootstrapService,
        ContentSecurityPolicyService $contentSecurityPolicy,
        string $path,
    ): Response {
        if ($path === '') {
            return $this->redirectToRoute('admin_app', ['path' => 'dashboard']);
        }

        $nonce = base64_encode(random_bytes(16));
        $bootstrap = $bootstrapService->getBootstrap($request);
        $response = $this->render('admin/app.html.twig', [
            'locale' => $request->getLocale(),
            'siteName' => $bootstrap['site']['name'],
            'nonce' => $nonce,
            'bootstrap' => json_encode(
                $bootstrap,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            ),
        ]);

        // La page porte l'access token de l'utilisateur
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Content-Security-Policy', $contentSecurityPolicy->build($nonce));
        return $response;
    }

    /**
     * Access token de la session API du back-office : celui en cours s'il reste valable, renouvelé sinon
     * @param Request $request
     * @param AdminAppBootstrapService $bootstrapService
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[
        Route(
            '/admin/{_locale}/app/token',
            name: 'admin_app_token',
            requirements: ['_locale' => '%app.supported_locales%'],
            methods: ['GET'],
        ),
    ]
    public function token(Request $request, AdminAppBootstrapService $bootstrapService): JsonResponse
    {
        $response = $this->json($bootstrapService->formatAccessToken($bootstrapService->getAccessToken($request)));
        $response->headers->set('Cache-Control', 'no-store, private');
        return $response;
    }
}
