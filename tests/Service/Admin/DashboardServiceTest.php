<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test DashboardService
 */
namespace App\Tests\Service\Admin;

use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\DashboardService;
use App\Service\Admin\System\OptionSystemService;
use App\Service\Admin\System\User\UserService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use App\Service\Global\Token\TokenHasher;
use App\Enum\Admin\System\ApiToken\ApiTokenDefault;

class DashboardServiceTest extends AppWebTestCase
{
    /**
     * @var DashboardService
     */
    private DashboardService $dashboardService;

    /**
     * @var OptionSystemService
     */
    private OptionSystemService $optionSystemService;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->dashboardService = $this->container->get(DashboardService::class);
        $this->optionSystemService = $this->container->get(OptionSystemService::class);
    }

    /**
     * test méthode getBlockHelpConfig()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetBlockHelpConfig(): void
    {
        $apiToken = $this->createApiToken(['token' => TokenHasher::hash(ApiTokenDefault::READ->value)]);

        $this->optionSystemService->saveValueByKee(OptionSystem::OS_OPEN_SITE->value, '0');

        $result = $this->dashboardService->getBlockHelpConfig();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('configComplete', $result);
        $this->assertFalse($result['configComplete']);
        $this->assertArrayHasKey('body', $result);
        $body = $result['body'];
        $this->assertIsArray($body);

        $this->checkValidFormatErrorReturnBlockHelpConfig(OptionSystem::OS_SITE_NAME->value, $body);
        $this->checkValidFormatErrorReturnBlockHelpConfig(OptionSystem::OS_ADRESSE_SITE->value, $body);
        $this->checkValidFormatErrorReturnBlockHelpConfig(OptionSystem::OS_OPEN_SITE->value, $body);
        $this->checkValidFormatErrorReturnBlockHelpConfig('API_TOKEN_STATUS', $body);

        $this->optionSystemService->saveValueByKee(OptionSystem::OS_SITE_NAME->value, 'unit-test');
        $this->optionSystemService->saveValueByKee(OptionSystem::OS_ADRESSE_SITE->value, 'www.unit-test.com');
        $this->optionSystemService->saveValueByKee(OptionSystem::OS_OPEN_SITE->value, '1');

        $apiToken->setToken(TokenHasher::hash('token-unit-test'));
        $this->dashboardService->save($apiToken);

        $result = $this->dashboardService->getBlockHelpConfig();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('configComplete', $result);
        $this->assertTrue($result['configComplete']);
        $this->assertArrayHasKey('body', $result);
        $body = $result['body'];
        $this->assertIsArray($body);

        $this->checkValidFormatSuccessReturnBlockHelpConfig(OptionSystem::OS_SITE_NAME->value, $body);
        $this->checkValidFormatSuccessReturnBlockHelpConfig(OptionSystem::OS_ADRESSE_SITE->value, $body);
        $this->checkValidFormatSuccessReturnBlockHelpConfig(OptionSystem::OS_OPEN_SITE->value, $body);
        $this->checkValidFormatSuccessReturnBlockHelpConfig('API_TOKEN_STATUS', $body);
    }

    /**
     * test méthode getBlockLastComment()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetBlockLastComment(): void
    {
        $page = $this->createPage();
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->createComment($page);
        }

        $result = $this->dashboardService->getBlockLastComment();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('body', $result);
        $this->assertCount(3, $result['body']);
        $comment = $result['body'][0];
        $this->assertArrayHasKey('id', $comment);
        $this->assertArrayHasKey('author', $comment);
        $this->assertArrayHasKey('status', $comment);
        $this->assertArrayHasKey('date', $comment);
        $this->assertStringContainsString('badge ', $comment['status']);
    }

    /**
     * test méthode getBlockPageMostViewed() : tri par valeur numérique décroissante, malgré le stockage en string
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetBlockPageMostViewed(): void
    {
        $values = [5, 9, 100, 20];
        foreach ($values as $value) {
            $page = $this->createPage();
            $this->createPageTranslation($page, ['locale' => 'fr']);
            $this->createPageStatistique($page, [
                'key' => PageStatistics::NB_READ->value,
                'value' => (string) $value,
            ]);
        }

        $excluded = [
            [PageStatus::DRAFT->value, '500'],
            [PageStatus::ARCHIVED->value, '400'],
            [PageStatus::PUBLISH->value, '0'],
        ];
        foreach ($excluded as [$status, $value]) {
            $page = $this->createPage(customData: ['status' => $status]);
            $this->createPageTranslation($page, ['locale' => 'fr']);
            $this->createPageStatistique($page, ['key' => PageStatistics::NB_READ->value, 'value' => $value]);
        }

        $result = $this->dashboardService->getBlockPageMostViewed();
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('body', $result);
        $body = $result['body'];
        $this->assertCount(4, $body);

        // Si le tri se faisait sur la string, '100' passerait avant '20' et '9' (tri lexical)
        $this->assertSame(['100', '20', '9', '5'], array_column($body, 'view'));
    }

    /**
     * test méthode getBlockLastPageCreate() : une page sans traduction dans la locale courante ne casse pas le block
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetBlockLastPageCreate(): void
    {
        $page = $this->createPage();
        $this->createPageTranslation($page, ['locale' => 'fr', 'titre' => 'unit-test']);
        $pageWithoutTranslation = $this->createPage(customData: ['status' => PageStatus::DRAFT->value]);

        $result = $this->dashboardService->getBlockLastPageCreate();
        $this->assertTrue($result['success']);
        $this->assertCount(2, $result['body']);
        $titles = array_column($result['body'], 'title', 'id');
        $this->assertSame('unit-test', $titles[$page->getId()]);
        $this->assertSame('', $titles[$pageWithoutTranslation->getId()]);
    }

    /**
     * test méthode getStatusFormatedByCode()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetStatusFormatedByCode(): void
    {
        $result = $this->dashboardService->getStatusFormatedByCode(PageStatus::PUBLISH->value);
        $this->assertStringContainsString('badge ' . PageStatus::PUBLISH->getClassCss(), $result);

        $result = $this->dashboardService->getStatusFormatedByCode(999);
        $this->assertStringContainsString($this->translator->trans('page.status.unknown', domain: 'page'), $result);
    }

    /**
     * Vérifie si le format $array correspond au format lorsqu'il y à une erreur
     * @param string $key
     * @param array $array
     * @return void
     */
    private function checkValidFormatErrorReturnBlockHelpConfig(string $key, array $array): void
    {
        $this->assertArrayHasKey($key, $array);
        $this->assertArrayHasKey('success', $array[$key]);
        $this->assertFalse($array[$key]['success']);
        $this->assertArrayHasKey('msg', $array[$key]);
        $this->assertNotEmpty($array[$key]['msg']);
    }

    /**
     * Vérifie si le format $array correspond au format lorsque tout est bon
     * @param string $key
     * @param array $array
     * @return void
     */
    private function checkValidFormatSuccessReturnBlockHelpConfig(string $key, array $array): void
    {
        $this->assertArrayHasKey($key, $array);
        $this->assertArrayHasKey('success', $array[$key]);
        $this->assertTrue($array[$key]['success']);
        $this->assertArrayHasKey('msg', $array[$key]);
        $this->assertNotEmpty($array[$key]['msg']);
    }

    /**
     * test méthode getBlockPagesPendingValidation() : soumission d'un utilisateur supprimé
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetBlockPagesPendingValidationDeletedAuthor(): void
    {
        $this->optionSystemService->saveValueByKee(OptionSystem::OS_PAGE_VALIDATION->value, '1');
        $user = $this->createUserContributeur();
        $page = $this->createPage(customData: ['validationStatus' => PageValidationStatus::PENDING->value]);
        $page->setValidationUser($user);
        $this->persistAndFlush($page);
        $this->container->get(UserService::class)->removeUser($user);
        $this->em->clear();

        $result = $this->dashboardService->getBlockPagesPendingValidation();
        $this->assertTrue($result['success']);
        $authors = array_column($result['body'], 'author', 'id');
        $this->assertSame('Utilisateur supprimé', $authors[$page->getId()]);
    }
}
