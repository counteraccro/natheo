<?php

declare(strict_types=1);

namespace App\Controller\Admin\System;

use App\Controller\Admin\AppAdminController;
use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\Global\Breadcrumb;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Enum\Admin\System\Options\OptionUser;
use App\Service\Admin\System\ApiTokenService;
use App\Translation\Admin\System\ApiTokenTranslate;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/{_locale}/api-token', name: 'admin_api_token_', requirements: ['_locale' => '%app.supported_locales%'])]
#[IsGranted('ROLE_ADMIN')]
class ApiTokenController extends AppAdminController
{
    /**
     * Point d'entrée pour la gestion des tokens, limitée à un type avec le paramètre scope
     * @param Request $request
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/', name: 'index')]
    public function index(Request $request): Response
    {
        $scope = ApiTokenScope::tryFrom((string) $request->query->get('scope'));
        $breadcrumb = [
            Breadcrumb::DOMAIN->value => 'api_token',
            Breadcrumb::BREADCRUMB->value => [
                'api_token.index.title' => '#',
            ],
        ];

        return $this->render('admin/system/api_token/index.html.twig', [
            'breadcrumb' => $breadcrumb,
            'gridParams' => $scope === null ? [] : ['scope' => $scope->value],
            'page' => 1,
            'limit' => $this->optionUserService->getValueByKey(OptionUser::OU_NB_ELEMENT->value),
        ]);
    }

    /**
     * Charge le tableau grid de apiToken en ajax
     * @param ApiTokenService $apiTokenService
     * @param Request $request
     * @param int $page
     * @param int $limit
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/load-grid-data/{page}/{limit}', name: 'load_grid_data', methods: ['GET'])]
    public function loadGridData(
        ApiTokenService $apiTokenService,
        Request $request,
        int $page = 1,
        int $limit = 20,
    ): JsonResponse {
        $queryParams = [
            'search' => $request->query->get('search'),
            'orderField' => $request->query->get('orderField'),
            'order' => $request->query->get('order'),
            'scope' => ApiTokenScope::tryFrom((string) $request->query->get('scope')),
        ];

        $grid = $apiTokenService->getAllFormatToGrid($page, $limit, $queryParams);
        return $this->json($grid);
    }

    /**
     * Active ou désactive un token
     * @param ApiToken $apiToken
     * @param ApiTokenService $apiTokenService
     * @param TranslatorInterface $translator
     * @param Request $request
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/update-disabled/{id}', name: 'update_disabled', methods: ['PUT'])]
    public function updateDisabled(
        #[MapEntity(id: 'id')] ApiToken $apiToken,
        ApiTokenService $apiTokenService,
        TranslatorInterface $translator,
        Request $request,
    ): JsonResponse {
        $this->denyInternal($apiToken);
        $csrfError = $this->checkCsrf(ApiTokenService::CSRF_TOKEN_UPDATE_DISABLED, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $apiToken->setDisabled(!$apiToken->isDisabled());
        $apiTokenService->save($apiToken);

        $msg = $translator->trans('api_token.success.enabled', ['label' => $apiToken->getName()], 'api_token');
        if ($apiToken->isDisabled()) {
            $msg = $translator->trans('api_token.success.disabled', ['label' => $apiToken->getName()], 'api_token');
        }

        return $this->json($apiTokenService->getResponseAjax($msg));
    }

    /**
     * Permet de supprimer un token
     * @param ApiToken $apiToken
     * @param ApiTokenService $apiTokenService
     * @param TranslatorInterface $translator
     * @param Request $request
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/delete/{id}', name: 'ajax_delete', methods: ['DELETE'])]
    public function delete(
        #[MapEntity(id: 'id')] ApiToken $apiToken,
        ApiTokenService $apiTokenService,
        TranslatorInterface $translator,
        Request $request,
    ): JsonResponse {
        $this->denyInternal($apiToken);
        $csrfError = $this->checkCsrf(ApiTokenService::CSRF_TOKEN_DELETE, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $msg = $translator->trans('api_token.remove.success', ['label' => $apiToken->getName()], domain: 'api_token');
        $apiTokenService->remove($apiToken);
        return $this->json($apiTokenService->getResponseAjax($msg));
    }

    /**
     * Permet d'ajouter / éditer un ApiToken
     * @param ApiTokenService $apiTokenService
     * @param ApiTokenTranslate $apiTokenTranslate
     * @param ApiToken|null $apiToken
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws ExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/add', name: 'add', methods: ['GET'])]
    #[Route('/update/{id}', name: 'update', methods: ['GET'])]
    public function add(
        Request $request,
        ApiTokenService $apiTokenService,
        ApiTokenTranslate $apiTokenTranslate,
        #[MapEntity(id: 'id')] ?ApiToken $apiToken = null,
        ?int $id = null,
    ): Response {
        if ($apiToken !== null) {
            $this->denyInternal($apiToken);
        }
        $breadcrumbTitle = 'api_token.update.title';
        $scope = $apiToken?->getScope();
        if ($apiToken === null && $id === null) {
            $apiToken = new ApiToken();
            $breadcrumbTitle = 'api_token.add.title';
            $scope = ApiTokenScope::tryFrom((string) $request->query->get('scope'));
            if ($scope !== null) {
                $apiToken->setScope($scope);
            }
        }
        $indexParameters = $scope === null ? [] : ['scope' => $scope->value];

        $breadcrumb = [
            Breadcrumb::DOMAIN->value => 'api_token',
            Breadcrumb::BREADCRUMB->value => [
                'api_token.index.title' => ['admin_api_token_index', $indexParameters],
                $breadcrumbTitle => '#',
            ],
        ];

        $translate = $apiTokenTranslate->getTranslate();
        if ($apiToken) {
            $apiToken = $apiTokenService->getApiTokenFormData($apiToken);
        }

        return $this->render('admin/system/api_token/add_update.html.twig', [
            'breadcrumb' => $breadcrumb,
            'translate' => $translate,
            'apiToken' => $apiToken,
            'urls' => [
                'regenerate_token' => $this->generateUrl('admin_api_token_regenerate', ['id' => $apiToken['id'] ?? 0]),
                'save_api_token' => $this->generateUrl('admin_api_token_save'),
                'index_api_token' => $this->generateUrl('admin_api_token_index', $indexParameters),
                'delete_api_token' => $this->generateUrl('admin_api_token_ajax_delete', ['id' => $apiToken['id'] ?? 0]),
            ],
            'datas' => [
                'roles' => $apiTokenService->getRolesApi(),
                'scopes' => $apiTokenService->getScopes(),
                'scopeWithRoles' => ApiTokenScope::PUBLIC->value,
            ],
            'csrfTokens' => [
                'save' => ApiTokenService::CSRF_TOKEN_SAVE,
                'regenerate' => ApiTokenService::CSRF_TOKEN_REGENERATE,
                'delete' => ApiTokenService::CSRF_TOKEN_DELETE,
            ],
        ]);
    }

    /**
     * Génère un nouveau token pour un ApiToken existant et le retourne en clair (une seule fois)
     * @param ApiToken $apiToken
     * @param ApiTokenService $apiTokenService
     * @param TranslatorInterface $translator
     * @param Request $request
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/regenerate/{id}', name: 'regenerate', methods: ['PUT'])]
    public function regenerateToken(
        #[MapEntity(id: 'id')] ApiToken $apiToken,
        ApiTokenService $apiTokenService,
        TranslatorInterface $translator,
        Request $request,
    ): JsonResponse {
        $this->denyInternal($apiToken);
        $csrfError = $this->checkCsrf(ApiTokenService::CSRF_TOKEN_REGENERATE, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $token = $apiTokenService->regenerateToken($apiToken);
        $response = $apiTokenService->getResponseAjax(
            $translator->trans('api_token.regenerate.success', domain: 'api_token'),
        );
        $response['token'] = $response['success'] === true ? $token : '';
        return $this->json($response);
    }

    /**
     * Sauvegarde ou créer un ApiToken.
     * À la création, le token est généré côté serveur et retourné en clair une seule fois
     * @param Request $request
     * @param ApiTokenService $apiTokenService
     * @param TranslatorInterface $translator
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/save', name: 'save', methods: ['POST'])]
    public function saveApiToken(
        Request $request,
        ApiTokenService $apiTokenService,
        TranslatorInterface $translator,
    ): JsonResponse {
        $csrfError = $this->checkCsrf(ApiTokenService::CSRF_TOKEN_SAVE, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $data = json_decode($request->getContent(), true);
        $dataApiToken = is_array($data['apiToken'] ?? null) ? $data['apiToken'] : [];
        if (trim((string) ($dataApiToken['name'] ?? '')) === '') {
            return $this->json(
                ['success' => false, 'msg' => $translator->trans('api_token.card.title.error', domain: 'api_token')],
                Response::HTTP_BAD_REQUEST,
            );
        }

        $id = intval($dataApiToken['id'] ?? 0);
        if ($id > 0) {
            $apiToken = $apiTokenService->findOneById(ApiToken::class, $id);
            if ($apiToken === null || $apiToken->isInternal()) {
                return $this->json(
                    [
                        'success' => false,
                        'msg' => $translator->trans('api_token.update.not_found_title', domain: 'api_token'),
                    ],
                    Response::HTTP_NOT_FOUND,
                );
            }
            $apiTokenService->updateApiToken($apiToken, $dataApiToken);
            $response = $apiTokenService->getResponseAjax(
                $translator->trans('api_token.save.success', domain: 'api_token'),
            );
            $response['token'] = '';
            return $this->json($response);
        }

        $result = $apiTokenService->createApiToken($dataApiToken);
        $response = $apiTokenService->getResponseAjax(
            $translator->trans('api_token.save.new_success', domain: 'api_token'),
        );
        $response['token'] = $response['success'] === true ? $result['token'] : '';
        return $this->json($response);
    }

    /**
     * Le token interne du back-office n'est ni affiché ni modifiable
     * @param ApiToken $apiToken
     * @return void
     */
    private function denyInternal(ApiToken $apiToken): void
    {
        if ($apiToken->isInternal()) {
            throw $this->createNotFoundException();
        }
    }
}
