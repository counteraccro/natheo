<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Page d'installation du site, ouverte tant qu'il n'est pas installé
 */

namespace App\Controller\Installation;

use App\Service\Admin\App\ContentSecurityPolicyService;
use App\Service\Api\Installation\InstallationPageService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class InstallationController extends AbstractController
{
    /**
     * @param Request $request
     * @param InstallationPageService $pageService
     * @param ContentSecurityPolicyService $contentSecurityPolicy
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \JsonException
     */
    #[
        Route(
            '/{_locale}/installation',
            name: 'installation',
            requirements: ['_locale' => '%app.supported_locales%'],
            methods: ['GET'],
        ),
    ]
    public function index(
        Request $request,
        InstallationPageService $pageService,
        ContentSecurityPolicyService $contentSecurityPolicy,
    ): Response {
        $nonce = $contentSecurityPolicy->createNonce();
        $response = $this->render('installation/install.html.twig', [
            'locale' => $request->getLocale(),
            'nonce' => $nonce,
            'bootstrap' => $contentSecurityPolicy->encodeBootstrap($pageService->getBootstrap($request->getLocale())),
        ]);
        return $contentSecurityPolicy->protect($response, $nonce);
    }
}
