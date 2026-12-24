<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors des médias : droits de ContentVoter, libellé du journal dans la langue par défaut
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaProvider;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminProcessor<T1, T2>
 */
abstract class AbstractAdminMediaProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminMediaService $mediaService,
        protected readonly AdminMediaProvider $mediaProvider,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        protected readonly TranslatorInterface $translator,
    ) {}

    /**
     * @param string $attribute droit de ContentVoter
     * @param object $subject média ou dossier
     * @return void
     * @throws ForbiddenException
     */
    protected function denyUnlessGranted(string $attribute, object $subject): void
    {
        if (!$this->authorizationChecker->isGranted($attribute, $subject)) {
            throw new ForbiddenException($this->translator->trans('media.error.forbidden', domain: 'media'));
        }
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        if (!($resource instanceof AdminMedia)) {
            return null;
        }
        return $resource->getTranslationValue($this->mediaService->getDefaultLocale(), 'title') ?? $resource->title;
    }
}
