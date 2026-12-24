<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie l'objet et le texte d'un email
 */

namespace App\Api\V2\State\Processor\Admin\System\Mail;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\System\Mail\UpdateMailInput;
use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\System\Mail\AdminMailProvider;
use App\Service\Api\Admin\System\Mail\ApiAdminMailService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class UpdateAdminMailProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminMailService $mailService,
        private readonly AdminMailProvider $mailProvider,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * @param UpdateMailInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMail
     * @throws ForbiddenException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMail
    {
        $mail = $this->mailProvider->find((int) ($uriVariables['id'] ?? 0));
        if (!$this->mailService->canEdit($mail)) {
            throw new ForbiddenException($this->translator->trans('mail.error.forbidden', domain: 'mail'));
        }
        $translations = [];
        foreach ($data->translations ?? [] as $translation) {
            $translations[$translation->locale] = ['title' => $translation->title, 'content' => $translation->content];
        }
        return $this->mailProvider->map($this->mailService->update($mail, $translations));
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminMail ? $resource->title : null;
    }
}
