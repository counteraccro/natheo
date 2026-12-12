<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite POST /password_reset_requests
 */

namespace App\Api\V2\State\Processor\System\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Exception\TooManyRequestsException;
use App\Api\V2\Input\System\Auth\CreatePasswordResetRequestInput;
use App\Service\Api\System\Auth\ApiPasswordResetService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProcessorInterface<CreatePasswordResetRequestInput, null>
 */
final readonly class CreatePasswordResetRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private ApiPasswordResetService $passwordResetService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param CreatePasswordResetRequestInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        /** @var Request $request */
        $request = $context['request'];
        $retryAfter = $this->passwordResetService->consumeRequestLimit((string) $request->getClientIp(), $data->email);
        if ($retryAfter !== null) {
            throw new TooManyRequestsException(
                $retryAfter,
                $this->translator->trans('api_errors.too.many.requests', domain: 'api_errors'),
            );
        }
        $this->passwordResetService->request($data->email, $data->locale);
        return null;
    }
}
