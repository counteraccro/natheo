<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 *  Api Controller pour les options systems
 */

namespace App\Controller\Api\v1\System;

use App\Controller\Api\v1\AppApiController;
use App\Service\Api\System\ApiSiteOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Enum\Api\ApiMessage;

#[
    Route(
        '/api/{api_version}/options-systems',
        name: 'api_options_systems_',
        requirements: ['api_version' => '%app.api_version%'],
    ),
]
#[IsGranted('ROLE_READ_API')]
class ApiOptionSystemController extends AppApiController
{
    /**
     * Retourne la liste des optionsSystems pour le front
     * @param ApiSiteOptionService $siteOptionService
     * @return JsonResponse
     */
    #[
        Route(
            '{trailingSlash}',
            name: 'listing',
            requirements: ['trailingSlash' => '/?'],
            defaults: ['trailingSlash' => ''],
            methods: ['GET'],
        ),
    ]
    public function listing(ApiSiteOptionService $siteOptionService): jsonResponse
    {
        return $this->apiResponse(ApiMessage::SUCCESS->value, $siteOptionService->getV1Options());
    }

    /**
     * Retourne une optionSystem en fonction de sa clé
     * @param ApiSiteOptionService $siteOptionService
     * @param string|null $key
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/{key}', name: 'get_by_key', methods: ['GET'])]
    public function getByKey(ApiSiteOptionService $siteOptionService, ?string $key = null): JsonResponse
    {
        $options = $siteOptionService->getV1Options();
        if (!array_key_exists((string) $key, $options)) {
            $translator = $this->getTranslator();
            throw new HttpException(
                Response::HTTP_NOT_FOUND,
                $translator->trans('api_errors.find.option.system.not.found', domain: 'api_errors'),
            );
        }
        return $this->apiResponse(ApiMessage::SUCCESS->value, [
            'key' => $key,
            'value' => $options[$key],
        ]);
    }
}
