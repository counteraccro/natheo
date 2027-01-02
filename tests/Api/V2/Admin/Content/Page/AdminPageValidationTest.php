<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/page_validations
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Page\PageStatus;
use Symfony\Component\HttpFoundation\Response;

class AdminPageValidationTest extends AdminPageTestCase
{
    /**
     * Soumission (validateurs prévenus, page verrouillée), retrait, nouvelle soumission puis validation
     * @return void
     */
    public function testSubmitWithdrawApprove(): void
    {
        $this->setPageValidation(true);
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $adminHeaders = $this->adminHeaders($admin);
        $id = (string) $page->getId();

        $response = $this->decide($page, 'submit', $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPage::class);
        $item = $this->decode($response);
        $this->assertSame(
            ['pending', $user->getId()],
            [$item['validation']['status'], $item['validation']['user']['id']],
        );
        $this->assertSame(1, $this->countNotifications($admin->getId(), 'page_validation_submitted'));
        $this->assertProblem($this->decide($page, 'submit', $headers), 409);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/pages/' . $page->getId(),
                body: ['category' => 'blog'],
                headers: $headers,
            ),
            409,
        );

        $this->assertSame('none', $this->decode($this->decide($page, 'withdraw', $headers))['validationStatus']);
        $this->assertProblem($this->decide($page, 'withdraw', $headers), 409);

        $this->decide($page, 'submit', $headers);
        $this->assertProblem($this->decide($page, 'approve', $headers), 403);
        $item = $this->decode($this->decide($page, 'approve', $adminHeaders));
        $this->assertSame(['publish', 'none'], [$item['status'], $item['validationStatus']]);
        $this->assertSame(1, $this->countNotifications($user->getId(), 'page_validation_approved'));

        $this->assertSame(
            [
                ['submit', 'AdminPageValidation', $id, 'Projet'],
                ['withdraw', 'AdminPageValidation', $id, 'Projet'],
                ['submit', 'AdminPageValidation', $id, 'Projet'],
                ['approve', 'AdminPageValidation', $id, 'Projet'],
            ],
            $this->logs(),
        );
    }

    /**
     * Refus avec motif : la page redevient modifiable, l'auteur de la soumission est prévenu
     * @return void
     */
    public function testRefuse(): void
    {
        $this->setPageValidation(true);
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $this->createPageDraft($page);
        $adminHeaders = $this->adminHeaders();

        $this->decide($page, 'submit', $headers);
        $content = $this->assertProblem($this->decide($page, 'refuse', $adminHeaders, str_repeat('a', 1001)), 422);
        $this->assertSame('reason', $content['violations'][0]['propertyPath']);

        $item = $this->decode($this->decide($page, 'refuse', $adminHeaders, 'Trop court'));
        $this->assertSame(
            ['refused', 'Trop court', true],
            [$item['validation']['status'], $item['validation']['comment'], $item['hasDraft']],
        );
        $this->assertSame(1, $this->countNotifications($user->getId(), 'page_validation_refused'));
        $this->assertProblem($this->decide($page, 'refuse', $adminHeaders), 409);
        $this->assertSame('pending', $this->decode($this->decide($page, 'submit', $headers))['validationStatus']);
    }

    /**
     * Soumission refusée sans validation active, sans changement à publier, sur la page d'un autre ; décision inconnue
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $online = $this->createTitledPage($user, 'En ligne');
        $other = $this->createTitledPage(null, 'Autre', ['status' => PageStatus::DRAFT->value]);

        $this->assertProblem($this->decide($page, 'submit', $headers), 409);
        $this->setPageValidation(true);
        $this->assertProblem($this->decide($online, 'submit', $headers), 409);
        $this->assertProblem($this->decide($other, 'submit', $headers), 403);
        $content = $this->assertProblem($this->decide($page, 'publish', $headers), 422);
        $this->assertSame('decision', $content['violations'][0]['propertyPath']);
        $this->assertSame([], $this->logs());
    }

    /**
     * Désactiver la validation efface la demande en attente, et la page redevient modifiable
     * @return void
     */
    public function testDisabledOptionClearsPending(): void
    {
        $this->setPageValidation(true);
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $uri = '/admin/pages/' . $page->getId();
        $this->assertSame('pending', $this->decode($this->decide($page, 'submit', $headers))['validationStatus']);

        $this->setPageValidation(false);

        $response = $this->requestV2('PATCH', $uri, body: ['category' => 'blog'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $item = $this->decode($response);
        $this->assertSame(['draft', 'none'], [$item['status'], $item['validationStatus']]);
    }

    /**
     * @param Page $page
     * @param string $decision
     * @param array<string, string> $headers
     * @param string|null $reason
     * @return Response
     */
    private function decide(Page $page, string $decision, array $headers, ?string $reason = null): Response
    {
        return $this->requestV2(
            'POST',
            '/admin/page_validations',
            body: ['page' => '/api/v2/admin/pages/' . $page->getId(), 'decision' => $decision, 'reason' => $reason],
            headers: $headers,
        );
    }
}
