<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la ressource AdminSiteStatistic : statistiques du site du tableau de bord
 */

namespace App\Tests\Api\V2\Admin\Global\Dashboard;

use App\Api\V2\Resource\Admin\Global\Dashboard\AdminSiteStatistic;
use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\Api\V2\AppApiV2TestCase;

class AdminSiteStatisticTest extends AppApiV2TestCase
{
    /**
     * Le super administrateur lit toutes les statistiques, calculées sur la base : lectures des pages publiées seules,
     * additionnées en nombre
     * @return void
     */
    public function testCollection(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $published = $this->createPage($user, ['status' => PageStatus::PUBLISH->value]);
        $other = $this->createPage($user, ['status' => PageStatus::PUBLISH->value]);
        $draft = $this->createPage($user, ['status' => PageStatus::DRAFT->value]);
        $this->createPageStatistique($published, ['key' => PageStatistics::NB_READ->value, 'value' => '9']);
        $this->createPageStatistique($other, ['key' => PageStatistics::NB_READ->value, 'value' => '100']);
        $this->createPageStatistique($draft, ['key' => PageStatistics::NB_READ->value, 'value' => '1000']);
        $this->createPageStatistique($other, ['key' => PageStatistics::NB_VISITEUR->value, 'value' => '5']);
        foreach ([CommentStatus::VALIDATE, CommentStatus::VALIDATE, CommentStatus::WAIT_VALIDATION] as $status) {
            $this->createComment($published, customData: ['status' => $status->value]);
        }

        $response = $this->requestV2('GET', '/admin/site_statistics', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminSiteStatistic::class);
        $members = $this->decode($response)['member'];
        $this->assertSame(
            ['published_pages', 'page_reads', 'validated_comments', 'pending_comments', 'users'],
            array_column($members, 'id'),
        );
        $this->assertSame(['page', 'page', 'comment', 'comment', 'user'], array_column($members, 'module'));
        $this->assertSame(
            [
                $this->em->getRepository(Page::class)->count(['status' => PageStatus::PUBLISH->value]),
                109,
                $this->em->getRepository(Comment::class)->count(['status' => CommentStatus::VALIDATE->value]),
                $this->em->getRepository(Comment::class)->count(['status' => CommentStatus::WAIT_VALIDATION->value]),
                $this->em->getRepository(User::class)->count(),
            ],
            array_column($members, 'value'),
        );

        $response = $this->requestV2('GET', '/admin/site_statistics/page_reads', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSiteStatistic::class);
        $this->assertSame(109, $this->decode($response)['value']);
    }

    /**
     * Un administrateur ne voit pas les utilisateurs, un simple membre aucune statistique ; module masqué = 404
     * @return void
     */
    public function testModulesVisibility(): void
    {
        $admin = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($admin);
        $this->assertSame(
            ['published_pages', 'page_reads', 'validated_comments', 'pending_comments'],
            $this->ids($headers),
        );
        $content = $this->assertProblem(
            $this->requestV2('GET', '/admin/site_statistics/users', headers: $headers),
            404,
        );
        $this->assertSame(
            $this->translator->trans('dashboard.error.statistic_not_found', domain: 'dashboard'),
            $content['detail'],
        );
        $this->assertProblem($this->requestV2('GET', '/admin/site_statistics/inconnue', headers: $headers), 404);

        $this->container->get(ModuleActivationService::class)->setModuleDisabled(CoreModuleId::COMMENT->value, true);
        $this->assertSame(['published_pages', 'page_reads'], $this->ids($headers));

        $member = $this->createUser(['disabled' => false, 'anonymous' => false]);
        $this->assertSame([], $this->ids($this->adminSessionHeaders($member)));
    }

    /**
     * Session back-office exigée
     * @return void
     */
    public function testAccess(): void
    {
        $this->assertProblem($this->requestV2('GET', '/admin/site_statistics', self::HEADER_NONE), 401);
        $this->assertProblem(
            $this->requestV2('GET', '/admin/site_statistics', headers: $this->backOfficeTokenHeaders()),
            403,
        );
    }

    /**
     * Identifiants des statistiques renvoyées
     * @param array<string, string> $headers
     * @return string[]
     */
    private function ids(array $headers): array
    {
        $response = $this->requestV2('GET', '/admin/site_statistics', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        return array_column($this->decode($response)['member'], 'id');
    }
}
