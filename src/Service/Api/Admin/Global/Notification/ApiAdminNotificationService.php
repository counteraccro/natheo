<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Notifications de l'utilisateur de la session pour l'API d'administration : lecture, textes, liens, purge
 */

namespace App\Service\Api\Admin\Global\Notification;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Notification;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification as NotificationEnum;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Repository\Admin\NotificationRepository;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminNotificationService extends AppApiService
{
    /**
     * Notifications de l'utilisateur ; la première page de la liste complète purge d'abord ses notifications lues trop
     * anciennes, les autres lectures (nombre de non lues, pages suivantes) n'écrivent rien
     * @param User $user
     * @param bool|null $read null pour toutes
     * @param AdminCollectionQuery $query
     * @return Paginator<Notification>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(User $user, ?bool $read, AdminCollectionQuery $query): Paginator
    {
        if ($read === null && $query->page === 1) {
            $this->purge($user);
        }
        return $this->getNotificationRepository()->getAdminCollection((int) $user->getId(), $read, $query);
    }

    /**
     * Notification de l'utilisateur, null si elle n'existe pas ou appartient à un autre
     * @param User $user
     * @param int $id
     * @return Notification|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(User $user, int $id): ?Notification
    {
        return $this->getNotificationRepository()->findOneOfUser($id, (int) $user->getId());
    }

    /**
     * @param Notification $notification
     * @param bool $read
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function setRead(Notification $notification, bool $read): void
    {
        $notification->setRead($read);
        $this->getNotificationRepository()->save($notification, true);
    }

    /**
     * @param Notification $notification
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(Notification $notification): void
    {
        $notification->getUser()?->removeNotification($notification);
        $this->getNotificationRepository()->remove($notification, true);
    }

    /**
     * Marque lues toutes les notifications de l'utilisateur
     * @param User $user
     * @return int nombre de notifications modifiées
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function markAllRead(User $user): int
    {
        return $this->getNotificationRepository()->markAllRead((int) $user->getId());
    }

    /**
     * @param User $user
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countUnread(User $user): int
    {
        return $this->getNotificationRepository()->countUnread((int) $user->getId());
    }

    /**
     * Nombre de jours après lesquels une notification lue est supprimée, 0 quand la purge est arrêtée
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPurgeDays(): int
    {
        return max(0, (int) $this->getOptionSystemService()->getValueByKey(OptionSystem::OS_PURGE_NOTIFICATION->value));
    }

    /**
     * Supprime les notifications lues depuis plus de getPurgeDays() jours, comptés en jours entiers
     * @param User|null $user null pour tous les utilisateurs
     * @return int nombre de notifications supprimées
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function purge(?User $user = null): int
    {
        $days = $this->getPurgeDays();
        if ($days === 0) {
            return 0;
        }
        $before = (new \DateTimeImmutable('today'))->modify('-' . $days . ' days');
        return $this->getNotificationRepository()->purgeRead($before, $user?->getId());
    }

    /**
     * Titre et texte traduits dans la langue de l'interface
     * @param Notification $notification
     * @return array{0: string, 1: string}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTexts(Notification $notification): array
    {
        $translator = $this->getTranslator();
        $parameters = array_map(fn(mixed $value): string => (string) $value, $this->getParameters($notification));
        return [
            $translator->trans((string) $notification->getTitle(), domain: 'notification'),
            $translator->trans((string) $notification->getContent(), $parameters, 'notification'),
        ];
    }

    /**
     * Lien donné par le catalogue : élément d'un module visible, ou adresse relative du site
     * @param Notification $notification
     * @return array{module: string|null, id: int|null, href: string|null}|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getLink(Notification $notification): ?array
    {
        $link = NotificationEnum::tryFromTitle($notification->getTitle())?->getLink();
        if ($link === null) {
            return null;
        }
        $value = $this->getParameters($notification)[$link['parameter']] ?? null;
        $module = $link['module'] ?? null;
        if ($module === null) {
            return is_string($value) && $this->isLocalPath($value)
                ? ['module' => null, 'id' => null, 'href' => $value]
                : null;
        }
        if (!is_numeric($value) || (int) $value < 1 || !$this->getAdminMenuBuilder()->isModuleVisible($module)) {
            return null;
        }
        return ['module' => $module, 'id' => (int) $value, 'href' => null];
    }

    /**
     * Adresse relative au site : commence par un seul « / », que les navigateurs ne lisent pas comme « // »
     * @param string $value
     * @return bool
     */
    private function isLocalPath(string $value): bool
    {
        return str_starts_with($value, '/') && !in_array($value[1] ?? '', ['/', '\\'], true);
    }

    /**
     * Paramètres enregistrés en JSON
     * @param Notification $notification
     * @return array<string, mixed>
     */
    private function getParameters(Notification $notification): array
    {
        $parameters = json_decode((string) $notification->getParameters(), true);
        return is_array($parameters) ? $parameters : [];
    }

    /**
     * @return NotificationRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getNotificationRepository(): NotificationRepository
    {
        /** @var NotificationRepository $repository */
        $repository = $this->getRepository(Notification::class);
        return $repository;
    }
}
