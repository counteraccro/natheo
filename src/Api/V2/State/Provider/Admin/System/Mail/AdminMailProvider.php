<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fournit un email
 */

namespace App\Api\V2\State\Provider\Admin\System\Mail;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\Mail\AdminMailMapper;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Entity\Admin\System\Mail;
use App\Service\Api\Admin\System\Mail\ApiAdminMailService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMail>
 */
final readonly class AdminMailProvider implements ProviderInterface
{
    public function __construct(private ApiAdminMailService $mailService, private TranslatorInterface $translator) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMail
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMail
    {
        $mail = $this->find((int) ($uriVariables['id'] ?? 0));

        // Email désigné par son IRI dans un corps de requête : seule son identité sert
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminMail();
            $resource->id = (int) $mail->getId();
            return $resource;
        }
        return $this->map($mail);
    }

    /**
     * @param int $id
     * @return Mail
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): Mail
    {
        return $this->mailService->find($id) ??
            throw new NotFoundException($this->translator->trans('mail.error.not_found', domain: 'mail'));
    }

    /**
     * @param Mail $mail
     * @return AdminMail
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function map(Mail $mail): AdminMail
    {
        return (new AdminMailMapper($this->mailService->getLocales()))->map(
            $mail,
            $this->mailService->getTitle($mail),
            $this->mailService->getDescription($mail),
            $this->mailService->getKeyWords($mail),
            new Permissions(edit: $this->mailService->canEdit($mail), disable: false, delete: false),
        );
    }
}
