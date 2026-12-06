<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Publication et validation des pages dans l'API d'administration : soumission, retrait, validation, refus,
 * notifications
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Api\V2\Exception\ConflictException;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\User\Role;
use App\Factory\Admin\Global\Notification\NotificationFactory;
use App\Repository\Admin\System\UserRepository;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

class ApiAdminPageValidationService extends AppApiService
{
    private ApiAdminPageDraftService $draftService;

    /**
     * @param ApiAdminPageDraftService $draftService
     * @return void
     */
    #[Required]
    public function setDraftService(ApiAdminPageDraftService $draftService): void
    {
        $this->draftService = $draftService;
    }

    /**
     * True si l'option « Validation des pages » est active
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isActive(): bool
    {
        return $this->getOptionSystemService()->isPageValidationActive();
    }

    /**
     * True si l'utilisateur courant valide les pages
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function canValidate(): bool
    {
        return $this->getSecurity()->isGranted(Role::ADMIN->value);
    }

    /**
     * Publie la page sans passer par la validation, refusé à un contributeur quand la validation est active ;
     * une soumission en cours est validée
     * @param Page $page
     * @param User $user
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function publish(Page $page, User $user): void
    {
        if ($this->isActive() && !$this->canValidate()) {
            $this->conflict(t('page.error.validation_required', domain: 'page'));
        }
        $this->publishAndClose($page, $user);
    }

    /**
     * Soumet la page à la validation et prévient les validateurs
     * @param Page $page
     * @param User $user
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function submit(Page $page, User $user): void
    {
        match (true) {
            !$this->isActive() => $this->conflict(t('page.error.validation_inactive', domain: 'page')),
            $page->getStatus() === PageStatus::ARCHIVED->value => $this->conflict(
                t('page.error.archived', domain: 'page'),
            ),
            $this->isPending($page) => $this->conflict(t('page.error.validation_already_pending', domain: 'page')),
            !$this->draftService->hasChangesToPublish($page) => $this->conflict(
                t('page.error.nothing_to_publish', domain: 'page'),
            ),
            default => null,
        };
        $page
            ->setValidationStatus(PageValidationStatus::PENDING->value)
            ->setValidationUser($user)
            ->setValidationAt(new \DateTimeImmutable())
            ->setValidationComment(null)
            ->setUpdateAt(new \DateTimeImmutable());
        $this->save($page);

        $params = $this->getNotificationParams($page, $user);
        foreach ($this->getValidators() as $validator) {
            $this->notify($validator, Notification::PAGE_VALIDATION_SUBMITTED, $params);
        }
    }

    /**
     * Retire la soumission en cours
     * @param Page $page
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function withdraw(Page $page): void
    {
        if (!$this->isPending($page)) {
            $this->conflict(t('page.error.validation_not_pending', domain: 'page'));
        }
        $this->clear($page);
        $this->save($page);
    }

    /**
     * Valide la soumission en cours : la page est publiée et l'auteur de la soumission prévenu
     * @param Page $page
     * @param User $user
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function approve(Page $page, User $user): void
    {
        if (!$this->isPending($page)) {
            $this->conflict(t('page.error.validation_not_pending', domain: 'page'));
        }
        $this->publishAndClose($page, $user);
    }

    /**
     * Refuse la soumission en cours avec un motif facultatif : la page redevient modifiable et l'auteur de la
     * soumission est prévenu
     * @param Page $page
     * @param User $user
     * @param string|null $reason
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function refuse(Page $page, User $user, ?string $reason): void
    {
        if (!$this->isPending($page)) {
            $this->conflict(t('page.error.validation_not_pending', domain: 'page'));
        }
        $reason = trim((string) $reason);
        $page
            ->setValidationStatus(PageValidationStatus::REFUSED->value)
            ->setValidationComment($reason !== '' ? $reason : null)
            ->setUpdateAt(new \DateTimeImmutable());
        $this->save($page);

        $submitter = $page->getValidationUser();
        if ($submitter !== null && $submitter->getId() !== $user->getId()) {
            $params = $this->getNotificationParams($page, $user);
            $params['reason'] = htmlspecialchars($reason !== '' ? $reason : '-', ENT_QUOTES);
            $this->notify($submitter, Notification::PAGE_VALIDATION_REFUSED, $params);
        }
    }

    /**
     * Remet toutes les pages en attente sans demande de validation, quand l'option est désactivée
     * @return int nombre de pages modifiées
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function clearAllPending(): int
    {
        return (int) $this->getEntityManager()
            ->createQueryBuilder()
            ->update(Page::class, 'p')
            ->set('p.validationStatus', ':none')
            ->where('p.validationStatus = :pending')
            ->setParameter('none', PageValidationStatus::NONE->value)
            ->setParameter('pending', PageValidationStatus::PENDING->value)
            ->getQuery()
            ->execute();
    }

    /**
     * Publie la page puis termine la soumission en cours, en prévenant son auteur
     * @param Page $page
     * @param User $user
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function publishAndClose(Page $page, User $user): void
    {
        $submitter = $this->isPending($page) ? $page->getValidationUser() : null;
        $this->draftService->publish($page);
        if ($page->getValidationStatus() !== PageValidationStatus::NONE->value) {
            $this->clear($page);
            $this->save($page);
        }
        if ($submitter !== null && $submitter->getId() !== $user->getId()) {
            $this->notify(
                $submitter,
                Notification::PAGE_VALIDATION_APPROVED,
                $this->getNotificationParams($page, $user),
            );
        }
    }

    /**
     * @param Page $page
     * @return bool
     */
    private function isPending(Page $page): bool
    {
        return $page->getValidationStatus() === PageValidationStatus::PENDING->value;
    }

    /**
     * Retire la demande de validation de la page, sans l'enregistrer
     * @param Page $page
     * @return void
     */
    private function clear(Page $page): void
    {
        $page
            ->setValidationStatus(PageValidationStatus::NONE->value)
            ->setValidationUser(null)
            ->setValidationAt(null)
            ->setValidationComment(null);
    }

    /**
     * @param TranslatableMessage $message
     * @return never
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function conflict(TranslatableMessage $message): never
    {
        throw new ConflictException($message->trans($this->getTranslator()));
    }

    /**
     * Administrateurs et super administrateurs actifs
     * @return User[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getValidators(): array
    {
        /** @var UserRepository $repository */
        $repository = $this->getRepository(User::class);
        $validators = [];
        foreach ([Role::ADMIN, Role::SUPER_ADMIN] as $role) {
            foreach ($repository->findByRole($role->value) as $user) {
                $validators[$user->getId()] = $user;
            }
        }
        return array_values($validators);
    }

    /**
     * Paramètres communs des notifications de validation
     * @param Page $page
     * @param User $user auteur de l'action
     * @return array<string, string|int>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getNotificationParams(Page $page, User $user): array
    {
        $title = $page->getPageTranslationByLocale($this->getContentLocale(), $this->getDefaultLocale())?->getTitre();
        return [
            'login' => htmlspecialchars((string) $user->getLogin(), ENT_QUOTES),
            'page' => htmlspecialchars((string) $title, ENT_QUOTES),
            'page_id' => (int) $page->getId(),
        ];
    }

    /**
     * Ajoute une notification à l'utilisateur si les notifications sont actives
     * @param User $user
     * @param Notification $notification
     * @param array<string, string|int> $params
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function notify(User $user, Notification $notification, array $params): void
    {
        if (!$this->getOptionSystemService()->canNotification()) {
            return;
        }
        $this->save((new NotificationFactory($user))->addNotification($notification->value, $params)->getUser());
    }
}
