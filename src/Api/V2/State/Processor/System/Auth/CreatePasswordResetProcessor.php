<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite POST /password_resets
 */

namespace App\Api\V2\State\Processor\System\Auth;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\TooManyRequestsException;
use App\Api\V2\Input\System\Auth\CreatePasswordResetInput;
use App\Service\Api\System\Auth\ApiPasswordResetService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProcessorInterface<CreatePasswordResetInput, null>
 */
final readonly class CreatePasswordResetProcessor implements ProcessorInterface
{
    public function __construct(
        private ApiPasswordResetService $passwordResetService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param CreatePasswordResetInput $data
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
        $retryAfter = $this->passwordResetService->consumeResetLimit((string) $request->getClientIp());
        if ($retryAfter !== null) {
            throw new TooManyRequestsException(
                $retryAfter,
                $this->translator->trans('api_errors.too.many.requests', domain: 'api_errors'),
            );
        }
        $user =
            $this->passwordResetService->findUserByKey($data->key) ??
            throw new NotFoundException(
                $this->translator->trans('api_errors.password_reset.key_not_found', domain: 'api_errors'),
            );
        $this->passwordResetService->reset($user, $data->password);
        return null;
    }
}
