<?php

declare(strict_types=1);
/**
 * Gestionnaire des notifications
 * @author Gourdon Aymeric
 * @version 2.0
 */

namespace App\Controller\Admin;

use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Breadcrumb;
use App\Enum\Admin\Global\Notification\NotificationCategory;
use App\Enum\Admin\Global\Notification\NotificationCsrfToken;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\GridService;
use App\Service\Admin\NotificationService;
use App\Service\Admin\System\OptionSystemService;
use App\Translation\Admin\Global\NotificationTranslate;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[
    Route(
        '/admin/{_locale}/notification',
        name: 'admin_notification_',
        requirements: ['_locale' => '%app.supported_locales%'],
    ),
]
#[IsGranted('ROLE_USER')]
class NotificationController extends AppAdminController
{
    /**
     * Notification de l'Utilisateur
     * @param OptionSystemService $optionSystemService
     * @param NotificationTranslate $notificationTranslate
     * @param TranslatorInterface $translator
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/', name: 'index')]
    public function index(
        OptionSystemService $optionSystemService,
        NotificationTranslate $notificationTranslate,
        TranslatorInterface $translator,
    ): Response {
        if (!$optionSystemService->canNotification()) {
            return $this->redirectToRoute('admin_dashboard_index');
        }
        $nbDay = $optionSystemService->getValueByKey(OptionSystem::OS_PURGE_NOTIFICATION->value);

        $breadcrumb = [
            Breadcrumb::DOMAIN->value => 'notification',
            Breadcrumb::BREADCRUMB->value => [
                'notification.index.title' => '#',
            ],
        ];
        $limit = 100; //$this->optionUserService->getValueByKey(OptionUserKey::OU_NB_ELEMENT);

        $catNotifications = [];
        foreach (NotificationCategory::cases() as $category) {
            $catNotifications[$category->value] = [
                'id' => $category->value,
                'name' => $translator->trans(
                    'notification.category.' . strtolower($category->value),
                    domain: 'notification',
                ),
            ];
        }

        return $this->render('admin/notification/index.html.twig', [
            'breadcrumb' => $breadcrumb,
            'page' => 1,
            'limit' => $limit,
            'nbDay' => $nbDay,
            'translation' => $notificationTranslate->getTranslate(),
            'urls' => [
                'list' => $this->generateUrl('admin_notification_list', [
                    'page' => 1,
                    'limit' => $limit,
                    'pOnlyNotRead' => 1,
                ]),
                'statistics' => $this->generateUrl('admin_notification_statistics'),
                'purge' => $this->generateUrl('admin_notification_purge'),
                'update' => $this->generateUrl('admin_notification_update'),
                'readAll' => $this->generateUrl('admin_notification_read_all'),
                'delete' => $this->generateUrl('admin_notification_delete_selected'),
            ],
            'categories' => $catNotifications,
            'csrfTokenUpdate' => NotificationCsrfToken::UPDATE->value,
            'csrfTokenDelete' => NotificationCsrfToken::DELETE->value,
            'csrfTokenPurge' => NotificationCsrfToken::PURGE->value,
            'csrfTokenReadAll' => NotificationCsrfToken::READ_ALL->value,
        ]);
    }

    /**
     * Retourne le nombre de notifications de l'utilisateur courant
     * @param NotificationService $notificationService
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/number', name: 'number', methods: ['GET'])]
    public function number(NotificationService $notificationService): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $number = $notificationService->getNbByUser($user);
        return $this->json(['number' => $number]);
    }

    /**
     * Retourne une liste de notifications en fonction de la pagination
     * @param Request $request
     * @param NotificationService $notificationService
     * @param GridService $gridService
     * @param int $page
     * @param int $limit
     * @param int $pOnlyNotRead
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws ExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/list/{page}/{limit}/{pOnlyNotRead}', name: 'list', methods: ['GET'])]
    public function list(
        Request $request,
        NotificationService $notificationService,
        GridService $gridService,
        int $page = 1,
        int $limit = 100,
        int $pOnlyNotRead = 1,
    ): JsonResponse {
        $onlyNotRead = false;
        if ($pOnlyNotRead === 1) {
            $onlyNotRead = true;
        }
        /** @var User $user */
        $user = $this->getUser();
        $notifications = $notificationService->getByUserPaginate($page, $limit, $user, $onlyNotRead);
        $notifications = $notificationService->convertEntityToArray($notifications, ['user']);

        return $this->json([
            'notifications' => $notifications,
            'listLimit' => $gridService->addOptionsSelectLimit([])['listLimit'],
            'locale' => $request->getLocale(),
        ]);
    }

    /**
     * Met le status lu à une notification envoyé en paramètre
     * @param Request $request
     * @param NotificationService $notificationService
     * @param TranslatorInterface $translator
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/update', name: 'update', methods: ['POST'])]
    public function updateNotification(
        Request $request,
        NotificationService $notificationService,
        TranslatorInterface $translator,
    ): JsonResponse {
        $csrfError = $this->checkCsrf(NotificationCsrfToken::UPDATE->value, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $data = json_decode($request->getContent(), true);
        $notificationService->updateRead($data['notifications'], $data['read']);

        $msg = $translator->trans('notification.list.unread_success', domain: 'notification');
        if ($data['read']) {
            $msg = $translator->trans('notification.list.read_success', domain: 'notification');
        }

        return $this->json($notificationService->getResponseAjax($msg));
    }

    /**
     * Supprime une ou plusieurs notifications
     * @param Request $request
     * @param NotificationService $notificationService
     * @param TranslatorInterface $translator
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/delete', name: 'delete_selected', methods: ['POST'])]
    public function deleteNotification(
        Request $request,
        NotificationService $notificationService,
        TranslatorInterface $translator,
    ): JsonResponse {
        $csrfError = $this->checkCsrf(NotificationCsrfToken::DELETE->value, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $data = json_decode($request->getContent(), true);
        $notificationService->removeArrayNotifications($data['notifications']);
        $msg = $translator->trans('notification.list.delete_success', domain: 'notification');
        return $this->json($notificationService->getResponseAjax($msg));
    }

    /**
     * Permet de purger les notifications
     * @param Request $request
     * @param OptionSystemService $optionSystemService
     * @param NotificationService $notificationService
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/purge', name: 'purge', methods: ['POST'])]
    public function purge(
        Request $request,
        OptionSystemService $optionSystemService,
        NotificationService $notificationService,
    ): Response {
        $csrfError = $this->checkCsrf(NotificationCsrfToken::PURGE->value, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        $nbDay = $optionSystemService->getValueByKey(OptionSystem::OS_PURGE_NOTIFICATION->value);
        $notificationService->purge(intval($nbDay), $this->getUser()->getId());
        return $this->json(['success' => true]);
    }

    /**
     * Permet de marquer toutes les notifications non lu, en lu en fonction de l'utilisateur
     * @param Request $request
     * @param NotificationService $notificationService
     * @param TranslatorInterface $translator
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/readAll', name: 'read_all', methods: ['POST'])]
    public function readAll(
        Request $request,
        NotificationService $notificationService,
        TranslatorInterface $translator,
    ): JsonResponse {
        $csrfError = $this->checkCsrf(NotificationCsrfToken::READ_ALL->value, $request);
        if ($csrfError !== null) {
            return $csrfError;
        }

        /** @var User $user */
        $user = $this->getUser();
        $notificationService->readAll($user);
        return $this->json([
            'success' => true,
            'msg' => $translator->trans('notification.list.read_all_success', domain: 'notification'),
        ]);
    }

    #[Route('/ajax/statistics', name: 'statistics', methods: ['GET'])]
    public function getStatistics(NotificationService $notificationService): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $statistics = $notificationService->getStatisticByUser($user);

        return $this->json([
            'nb_noRead' => $statistics['nb_noRead'],
            'nb_today' => $statistics['nb_today'],
            'nb_total' => $statistics['nb_total'],
        ]);
    }
}
