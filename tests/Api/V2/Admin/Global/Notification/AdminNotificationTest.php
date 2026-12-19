<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Tests de /admin/notifications et /admin/notification_readings
 */

namespace App\Tests\Api\V2\Admin\Global\Notification;

use App\Api\V2\Resource\Admin\Global\Notification\AdminNotification;
use App\Api\V2\Resource\Admin\Global\Notification\AdminNotificationReading;
use App\Entity\Admin\Notification;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification as NotificationEnum;
use App\Enum\Admin\Global\Notification\NotificationCategory;
use App\Enum\Admin\Global\Notification\NotificationKeyConfig;
use App\Enum\Admin\Global\Notification\NotificationLevel;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\Api\V2\AppApiV2TestCase;
use Doctrine\DBAL\Connection;

class AdminNotificationTest extends AppApiV2TestCase
{
    /**
     * Notifications de l'utilisateur seul, de la plus récente à la plus ancienne, filtre lu / non lu
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $old = $this->createCatalogueNotification($user, NotificationEnum::SELF_DISABLED, ['login' => 'ada'], true);
        $recent = $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, ['login' => 'ada']);
        $this->setCreatedAt($old, new \DateTimeImmutable('-1 day'));
        $this->createCatalogueNotification($this->createUserContributeur(), NotificationEnum::SELF_DELETE, []);

        $response = $this->requestV2('GET', '/admin/notifications', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminNotification::class);
        $content = $this->decode($response);
        $this->assertSame([$recent->getId(), $old->getId()], array_column($content['member'], 'id'));
        $this->assertSame(
            [
                'level' => 'warning',
                'category' => 'admin',
                'title' => $this->translator->trans('notification.msg.self_delete.title', domain: 'notification'),
                'text' => $this->translator->trans(
                    'notification.msg.self_delete.content',
                    ['login' => 'ada'],
                    'notification',
                ),
                'link' => null,
                'read' => false,
            ],
            array_intersect_key(
                $content['member'][0],
                array_flip(['level', 'category', 'title', 'text', 'link', 'read']),
            ),
        );

        $unread = $this->decode($this->requestV2('GET', '/admin/notifications?read=false', headers: $headers));
        $this->assertSame([$recent->getId()], array_column($unread['member'], 'id'));
        $this->assertSame(1, $unread['totalItems']);
        $read = $this->decode($this->requestV2('GET', '/admin/notifications?read=true', headers: $headers));
        $this->assertSame([$old->getId()], array_column($read['member'], 'id'));

        $this->assertProblem($this->requestV2('GET', '/admin/notifications?read=oui', headers: $headers), 422);
    }

    /**
     * Texte sans HTML avec les paramètres tels qu'enregistrés, traduit dans la langue demandée
     * @return void
     */
    public function testText(): void
    {
        $headers = $this->contributorHeaders($user);
        $notification = $this->createCatalogueNotification($user, NotificationEnum::NEW_COMMENT, [
            'author' => 'Jean & <Marie>',
            'status' => 'Validé',
            'page' => "L'été",
            'id' => 12,
        ]);

        $item = $this->decode(
            $this->requestV2('GET', '/admin/notifications/' . $notification->getId(), headers: $headers),
        );
        $this->assertMatchesResourceItemJsonSchema(AdminNotification::class);
        $this->assertStringContainsString("Jean & <Marie> a laissé un commentaire sur la page L'été", $item['text']);

        $english = $this->decode(
            $this->requestV2(
                'GET',
                '/admin/notifications/' . $notification->getId(),
                headers: [...$headers, 'HTTP_ACCEPT_LANGUAGE' => 'en'],
            ),
        );
        $this->assertSame('New comment', $english['title']);
    }

    /**
     * Bienvenue : rôle enregistré en slug et traduit, texte générique pour une ancienne valeur brute
     * @return void
     */
    public function testWelcomeRole(): void
    {
        $headers = $this->contributorHeaders($user);
        $slug = $this->createCatalogueNotification($user, NotificationEnum::WELCOME, [
            'login' => 'ada',
            'role' => 'contributor',
        ]);
        $raw = $this->createCatalogueNotification($user, NotificationEnum::WELCOME, [
            'login' => 'ada',
            'role' => 'ROLE_CONTRIBUTEUR',
        ]);

        $text = $this->decode($this->requestV2('GET', '/admin/notifications/' . $slug->getId(), headers: $headers))[
            'text'
        ];
        $this->assertStringContainsString('Votre compte a les droits de contributeur.', $text);
        $this->assertStringNotContainsString('contributor', $text);

        $english = $this->decode(
            $this->requestV2(
                'GET',
                '/admin/notifications/' . $slug->getId(),
                headers: [...$headers, 'HTTP_ACCEPT_LANGUAGE' => 'en'],
            ),
        )['text'];
        $this->assertStringContainsString('Your account has contributor rights.', $english);

        $text = $this->decode($this->requestV2('GET', '/admin/notifications/' . $raw->getId(), headers: $headers))[
            'text'
        ];
        $this->assertStringContainsString('Votre compte est prêt.', $text);
        $this->assertStringNotContainsString('ROLE_', $text);
    }

    /**
     * Lien vers l'élément d'un module visible ou vers une adresse du site, absent sinon
     * @return void
     */
    public function testLink(): void
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $comment = $this->createCatalogueNotification($user, NotificationEnum::NEW_COMMENT, ['id' => 7]);
        $page = $this->createCatalogueNotification($user, NotificationEnum::PAGE_VALIDATION_SUBMITTED, [
            'page_id' => 3,
        ]);
        $dump = $this->createCatalogueNotification($user, NotificationEnum::DUMP_SQL, ['url' => '/admin/fr/dump.sql']);
        $external = $this->createCatalogueNotification($user, NotificationEnum::DUMP_SQL, [
            'url' => '//example.org/dump.sql',
        ]);
        $backslash = $this->createCatalogueNotification($user, NotificationEnum::DUMP_SQL, [
            'url' => '/\\example.org/dump.sql',
        ]);

        $this->assertSame(['module' => 'comment', 'id' => 7, 'href' => null], $this->link($comment, $headers));
        $this->assertSame(['module' => 'page', 'id' => 3, 'href' => null], $this->link($page, $headers));
        $this->assertSame(
            ['module' => null, 'id' => null, 'href' => '/admin/fr/dump.sql'],
            $this->link($dump, $headers),
        );
        $this->assertNull($this->link($external, $headers));
        $this->assertNull($this->link($backslash, $headers));

        $this->container->get(ModuleActivationService::class)->setModuleDisabled(CoreModuleId::COMMENT->value, true);
        $this->assertNull($this->link($comment, $headers));
    }

    /**
     * Notification marquée lue puis non lue, sans entrée au journal ; 404 pour celle d'un autre utilisateur
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->contributorHeaders($user);
        $notification = $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, []);
        $path = '/admin/notifications/' . $notification->getId();

        $response = $this->requestV2('PATCH', $path, body: ['read' => true], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminNotification::class);
        $this->assertTrue($this->decode($response)['read']);
        $this->assertTrue($this->isRead($notification));

        $this->requestV2('PATCH', $path, body: ['read' => false], headers: $headers);
        $this->assertFalse($this->isRead($notification));
        $this->assertSame([], $this->em->getRepository(ActionLog::class)->findAll());

        $this->assertProblem($this->requestV2('PATCH', $path, body: ['read' => null], headers: $headers), 422);

        $other = $this->contributorHeaders();
        $content = $this->assertProblem($this->requestV2('PATCH', $path, body: ['read' => true], headers: $other), 404);
        $this->assertSame(
            $this->translator->trans('notification.error.not_found', domain: 'notification'),
            $content['detail'],
        );
        $this->assertProblem($this->requestV2('GET', $path, headers: $other), 404);
    }

    /**
     * Suppression de sa notification seulement
     * @return void
     */
    public function testDelete(): void
    {
        $headers = $this->contributorHeaders($user);
        $notification = $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, []);
        $id = $notification->getId();
        $path = '/admin/notifications/' . $id;

        $this->assertProblem($this->requestV2('DELETE', $path, headers: $this->contributorHeaders()), 404);
        $this->assertEquals(204, $this->requestV2('DELETE', $path, headers: $headers)->getStatusCode());
        $this->em->clear();
        $this->assertNull($this->em->getRepository(Notification::class)->find($id));
    }

    /**
     * Toutes les notifications de l'utilisateur marquées lues, pas celles des autres
     * @return void
     */
    public function testReading(): void
    {
        $headers = $this->contributorHeaders($user);
        $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, []);
        $this->createCatalogueNotification($user, NotificationEnum::SELF_DISABLED, []);
        $this->createCatalogueNotification($user, NotificationEnum::SELF_ANONYMOUS, [], true);
        $other = $this->createCatalogueNotification($this->createUserContributeur(), NotificationEnum::SELF_DELETE, []);

        $response = $this->requestV2('POST', '/admin/notification_readings', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminNotificationReading::class);
        $this->assertSame(2, $this->decode($response)['updated']);

        $unread = $this->decode($this->requestV2('GET', '/admin/notifications?read=false', headers: $headers));
        $this->assertSame(0, $unread['totalItems']);
        $this->assertFalse($this->isRead($other));
    }

    /**
     * La première page de la liste complète supprime d'abord les notifications lues de l'utilisateur plus anciennes que
     * la purge ; le nombre de non lues ne purge pas
     * @return void
     */
    public function testPurgeOnRead(): void
    {
        $headers = $this->contributorHeaders($user);
        $oldRead = $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, [], true);
        $oldUnread = $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, []);
        $recentRead = $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, [], true);
        $otherUser = $this->createCatalogueNotification(
            $this->createUserContributeur(),
            NotificationEnum::SELF_DELETE,
            [],
            true,
        );
        foreach ([$oldRead, $oldUnread, $otherUser] as $notification) {
            $this->setCreatedAt($notification, new \DateTimeImmutable('-400 days'));
        }

        $this->requestV2('GET', '/admin/notifications?read=false', headers: $headers);
        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(Notification::class)->find($oldRead->getId()));

        $content = $this->decode($this->requestV2('GET', '/admin/notifications', headers: $headers));
        $this->assertEqualsCanonicalizing(
            [$oldUnread->getId(), $recentRead->getId()],
            array_column($content['member'], 'id'),
        );
        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(Notification::class)->find($otherUser->getId()));
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute et rend les mêmes éléments
     * @return void
     */
    public function testSqlQuery(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, []);
        $this->createCatalogueNotification($user, NotificationEnum::SELF_DELETE, [], true);

        $content = $this->decode(
            $this->requestV2('GET', '/admin/notifications?sql=true&read=false', headers: $headers),
        );
        $rows = $this->container->get(Connection::class)->executeQuery($content['sql'])->fetchAllAssociative();
        $this->assertCount(1, $content['member']);
        $this->assertCount(1, $rows, $content['sql']);
    }

    /**
     * Session back-office exigée
     * @return void
     */
    public function testAccess(): void
    {
        $this->assertProblem($this->requestV2('GET', '/admin/notifications', self::HEADER_NONE), 401);
        $this->assertProblem(
            $this->requestV2('GET', '/admin/notifications', headers: $this->backOfficeTokenHeaders()),
            403,
        );
        $this->assertProblem(
            $this->requestV2('POST', '/admin/notification_readings', headers: $this->backOfficeTokenHeaders()),
            403,
        );
    }

    /**
     * En-têtes d'une session back-office d'un nouveau contributeur
     * @param User|null $user rempli avec le contributeur créé
     * @return array<string, string>
     */
    private function contributorHeaders(?User &$user = null): array
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Notification du catalogue, paramètres enregistrés tels quels
     * @param User $user
     * @param NotificationEnum $case
     * @param array<string, mixed> $parameters
     * @param bool $read
     * @return Notification
     */
    private function createCatalogueNotification(
        User $user,
        NotificationEnum $case,
        array $parameters,
        bool $read = false,
    ): Notification {
        $config = NotificationEnum::getNotification($case->value);
        return $this->createNotification($user, [
            'title' => $config[NotificationKeyConfig::TITLE->value],
            'content' => $config[NotificationKeyConfig::CONTENT->value],
            'level' => NotificationLevel::from($config[NotificationKeyConfig::LEVEL->value])->value,
            'category' => NotificationCategory::from($config[NotificationKeyConfig::CATEGORY->value])->value,
            'parameters' => json_encode($parameters),
            'read' => $read,
        ]);
    }

    /**
     * @param Notification $notification
     * @param \DateTimeImmutable $date
     * @return void
     */
    private function setCreatedAt(Notification $notification, \DateTimeImmutable $date): void
    {
        $this->em
            ->createQuery('UPDATE ' . Notification::class . ' n SET n.createdAt = :date WHERE n.id = :id')
            ->setParameter('date', $date)
            ->setParameter('id', $notification->getId())
            ->execute();
    }

    /**
     * État lu en base
     * @param Notification $notification
     * @return bool
     */
    private function isRead(Notification $notification): bool
    {
        $this->em->clear();
        return (bool) $this->em->getRepository(Notification::class)->find($notification->getId())?->isRead();
    }

    /**
     * Lien d'une notification lu par l'API
     * @param Notification $notification
     * @param array<string, string> $headers
     * @return array<string, mixed>|null
     */
    private function link(Notification $notification, array $headers): ?array
    {
        $item = $this->decode(
            $this->requestV2('GET', '/admin/notifications/' . $notification->getId(), headers: $headers),
        );
        return $item['link'] === null ? null : array_diff_key($item['link'], ['@type' => 0]);
    }
}
