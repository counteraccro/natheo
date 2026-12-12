<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Envoie un email de test à l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\System\Mail;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\BadGatewayException;
use App\Api\V2\Input\Admin\System\Mail\CreateMailTestInput;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

final class CreateAdminMailTestProcessor extends AbstractAdminMailTestProcessor
{
    /**
     * @param CreateMailTestInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $sent = $this->mailService->sendTest(
            $this->findMail($data),
            $this->requireUser(),
            $data->locale,
            $data->title,
            $data->content,
        );
        if (!$sent) {
            throw new BadGatewayException($this->translator->trans('mail.error.send', domain: 'mail'));
        }
        return null;
    }
}
