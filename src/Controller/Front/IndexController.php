<?php

declare(strict_types=1);
/**
 * Index, point d'entrée sur le site
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Controller\Front;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageMeta;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Routing\Requirement\EnumSlugRequirement;
use App\Service\Api\Content\ApiCommentService;
use App\Service\Api\Content\Page\ApiPageService;
use App\Service\Api\Global\ApiSitemapService;
use App\Service\Api\System\User\UserSessionService;
use App\Service\Front\FrontPreviewService;
use App\Service\Front\FrontThemeService;
use App\Service\Global\User\AvatarUrl;
use App\Translation\Front\FrontTranslate;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Translation\LocaleSwitcher;

#[Route('/', name: 'front_')]
class IndexController extends AppFrontController
{
    /**
     * Génération du sitemap du site
     * @param Request $request
     * @param ApiSitemapService $apiSitemapService
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/sitemap.xml', name: 'sitemap', format: 'xml')]
    public function sitemap(Request $request, ApiSitemapService $apiSitemapService): Response
    {
        $hostname = $request->getSchemeAndHttpHost();

        $xml = $this->renderView('front/sitemap.xml.twig', [
            'urls' => $apiSitemapService->getSitemap(),
            'hostname' => $hostname,
        ]);
        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Route qui sert uniquement à redirigé vers la connexion avec la bonne locale
     * @return RedirectResponse
     */
    #[Route('/', name: 'no_local')]
    public function indexNoLocale(): RedirectResponse
    {
        $defaultLocal = $this->getParameter('app.default_locale');
        return $this->redirectToRoute('front_index_2', ['locale' => $defaultLocal, 'category' => null, 'slug' => null]);
    }

    /**
     * Affiche une page du site, en 404 quand aucune page visible ne correspond au slug
     * @param Request $request
     * @param UserSessionService $userSessionService
     * @param ApiPageService $apiPageService
     * @param ApiCommentService $apiCommentService
     * @param FrontPreviewService $frontPreviewService
     * @param FrontTranslate $frontTranslate
     * @param ContainerBagInterface $containerBag
     * @param FrontThemeService $frontThemeService
     * @param string $locale
     * @param string|null $slug
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \DateMalformedStringException
     * @throws CommonMarkException
     * @throws ExceptionInterface
     */
    #[
        Route(
            '/{locale}/{category}/{slug}',
            name: 'index_2',
            requirements: [
                'locale' => '%app.supported_locales%',
                'category' => new EnumSlugRequirement(PageCategory::class, allowEmpty: true),
            ],
        ),
    ]
    public function index(
        Request $request,
        UserSessionService $userSessionService,
        ApiPageService $apiPageService,
        ApiCommentService $apiCommentService,
        FrontPreviewService $frontPreviewService,
        FrontTranslate $frontTranslate,
        ContainerBagInterface $containerBag,
        FrontThemeService $frontThemeService,
        string $locale,
        ?string $slug = null,
    ): Response {
        if (!$this->isOpenSite()) {
            return $this->render(
                $this->getPathTemplate() . DIRECTORY_SEPARATOR . 'close.html.twig',
                ['scriptsTag' => $this->getScriptTags(), 'theme' => $this->getThemeId(), 'locale' => $locale],
                new Response(status: Response::HTTP_SERVICE_UNAVAILABLE),
            );
        }

        /** @var User|null $user */
        $user = $this->getUser();
        $editablePage = $user === null ? null : $apiPageService->findEditablePageBySlug((string) $slug, $locale, $user);
        $avatarPath = (string) $containerBag->get('app.path.avatar');

        $urls = $frontThemeService->getUrls();
        $datas = $frontThemeService->getDatas($locale, $slug);

        if ($user !== null) {
            $accessToken = $userSessionService->getFrontAccessToken(
                $user,
                $datas['apiToken'],
                $request->getSession(),
                $request->headers->get('User-Agent'),
                $request->getClientIp(),
            );
            $datas['userToken'] = $accessToken->token ?? '';
            $datas['user'] = [
                'login' => $user->getLogin(),
                'avatar' => AvatarUrl::file($user->getAvatar(), $avatarPath, $request->getBasePath()),
                'canModerate' => $apiCommentService->canModerate($user),
                'editUrl' =>
                    $editablePage === null
                        ? null
                        : $this->generateUrl('admin_app', [
                            '_locale' => $locale,
                            'path' => 'pages/' . $editablePage->getId(),
                        ]),
            ];
        }

        $editing = $editablePage !== null && $request->query->getBoolean('edit');
        if ($editing) {
            $datas['edit'] = $frontThemeService->getEditDatas($editablePage, $locale, $accessToken?->expiresAt);
            $datas['preview'] = $frontPreviewService->getEditingPreview($editablePage, $locale);
        } elseif ($editablePage !== null) {
            $datas['preview'] = $frontPreviewService->getPreview(
                $editablePage,
                $locale,
                $request->query->getBoolean('preview'),
            );
        }

        $displayedPage = $editablePage ?? $apiPageService->findPublishedPageBySlug((string) $slug, $locale);

        // Une prévisualisation ou une édition n'exécute aucun script, et n'a donc pas de bandeau
        $frontScripts = [];
        $consentRequired = false;
        if ($datas['preview'] === null) {
            $frontScripts = $this->optionSystemFrontService->getFrontScripts();
            $consentRequired = $this->optionSystemFrontService->isConsentRequired($frontScripts);
            if ($consentRequired) {
                $datas['consent'] = $this->optionSystemFrontService->getConsent($locale);
            }
        }

        // Le thème affiche lui-même le message d'une page introuvable ; l'accueil sans page publiée reste en 200
        $notFound = $slug !== null && $displayedPage === null;

        return $this->render(
            $this->getPathTemplate() . DIRECTORY_SEPARATOR . 'index.html.twig',
            [
                'urls' => $urls,
                'datas' => $datas,
                'translate' => $frontTranslate->getTranslate($locale),
                'scriptsTag' => $this->getScriptTags(),
                'theme' => $this->getThemeId(),
                'frontScripts' => $frontScripts,
                'consentRequired' => $consentRequired,
                'metaSeo' => $this->getMetaSeo($locale, $displayedPage),
                'locale' => $locale,
            ],
            new Response(status: $notFound ? Response::HTTP_NOT_FOUND : Response::HTTP_OK),
        );
    }

    /**
     * Access token de l'utilisateur connecté, demandé par une page en cours d'édition avant l'expiration du sien
     * @param Request $request
     * @param UserSessionService $userSessionService
     * @return JsonResponse 403 sans utilisateur connecté ou sans token d'API du site
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[
        Route(
            '/{locale}/session-token',
            name: 'session_token',
            requirements: ['locale' => '%app.supported_locales%'],
            methods: ['GET'],
            priority: 1,
        ),
    ]
    public function sessionToken(Request $request, UserSessionService $userSessionService): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $accessToken =
            $user === null
                ? null
                : $userSessionService->getFrontAccessToken(
                    $user,
                    $this->optionSystemFrontService->getFrontApiToken(),
                    $request->getSession(),
                    $request->headers->get('User-Agent'),
                    $request->getClientIp(),
                );
        $response =
            $accessToken === null
                ? new JsonResponse(status: Response::HTTP_FORBIDDEN)
                : new JsonResponse([
                    'accessToken' => $accessToken->token,
                    'expiresAt' => $accessToken->expiresAt->format(\DateTimeInterface::ATOM),
                ]);
        $response->headers->set('Cache-Control', 'no-store, private');
        return $response;
    }

    /**
     * Balises meta de la page affichée (SEO de la page et consignes aux robots)
     * @param string $locale
     * @param Page|null $page
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getMetaSeo(string $locale, ?Page $page): array
    {
        $seoPage =
            $page === null
                ? []
                : $this->getRepository(PageMeta::class)->getMetasByPageAndLocale((int) $page->getId(), $locale);
        return array_merge($seoPage, $this->optionSystemFrontService->getMetaRobots());
    }
}
