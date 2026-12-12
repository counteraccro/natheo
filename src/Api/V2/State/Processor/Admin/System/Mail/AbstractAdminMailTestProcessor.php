<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base de l'envoi de test et de l'aperçu : email et utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\System\Mail;

use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\System\Mail\CreateMailTestInput;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Provider\Admin\System\Mail\AdminMailProvider;
use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\User;
use App\Service\Api\Admin\System\Mail\ApiAdminMailService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class AbstractAdminMailTestProcessor implements ProcessorInterface
{
    public function __construct(
        protected readonly ApiAdminMailService $mailService,
        protected readonly TranslatorInterface $translator,
        private readonly AdminMailProvider $mailProvider,
        private readonly CurrentUserResolver $currentUserResolver,
    ) {}

    /**
     * @param CreateMailTestInput $data
     * @return Mail
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function findMail(CreateMailTestInput $data): Mail
    {
        return $this->mailProvider->find((int) $data->mail?->id);
    }

    /**
     * @return User
     * @throws ForbiddenException sans utilisateur de session
     */
    protected function requireUser(): User
    {
        return $this->currentUserResolver->getUser() ??
            throw new ForbiddenException($this->translator->trans('api_errors.session.required', domain: 'api_errors'));
    }
}
