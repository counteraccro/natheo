<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la ressource AdminSetupGuide : guide de configuration du tableau de bord
 */

namespace App\Tests\Api\V2\Admin\Global\Dashboard;

use App\Api\V2\Resource\Admin\Global\Dashboard\AdminSetupGuide;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\ApiToken;
use App\Entity\Admin\System\User;
use App\Entity\Admin\System\UserData;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\ApiToken\ApiTokenDefault;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use App\Enum\Admin\System\User\UserDataKey;
use App\Service\Admin\Module\ModuleActivationService;
use App\Service\Global\Token\TokenHasher;
use App\Tests\Api\V2\AppApiV2TestCase;

class AdminSetupGuideTest extends AppApiV2TestCase
{
    /**
     * Options à leur valeur d'installation et token de test présent : tout est à faire ; sans valeur enregistrée,
     * le guide est masqué
     * @return void
     */
    public function testChecksToDo(): void
    {
        $headers = $this->superAdminHeaders();
        foreach ([SystemOption::SITE_NAME, SystemOption::SITE_ADDRESS, SystemOption::SITE_OPEN] as $option) {
            $this->setSystemOption($option, $this->container->get(SystemOptions::class)->definition($option)->default);
        }
        $this->removeDefaultTokens();
        $this->createApiToken([
            'name' => 'Token de lecture',
            'token' => TokenHasher::hash(ApiTokenDefault::READ->value),
        ]);

        $response = $this->requestV2('GET', '/admin/setup_guide', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSetupGuide::class);
        $content = $this->decode($response);
        $this->assertSame([true, false], [$content['dismissed'], $content['complete']]);
        $this->assertSame(
            [
                ['id' => 'site_name', 'ok' => false, 'tokens' => [], 'editable' => true],
                ['id' => 'site_address', 'ok' => false, 'tokens' => [], 'editable' => true],
                ['id' => 'site_open', 'ok' => false, 'tokens' => [], 'editable' => true],
                ['id' => 'api_token', 'ok' => false, 'tokens' => ['Token de lecture'], 'editable' => true],
            ],
            array_map(fn(array $check) => array_diff_key($check, ['@type' => 0]), $content['checks']),
        );
    }

    /**
     * Options changées et tokens de test supprimés : configuration terminée. Pour un administrateur, l'adresse du
     * site reste à régler par un super administrateur
     * @return void
     */
    public function testChecksComplete(): void
    {
        $headers = $this->superAdminHeaders();
        $this->setSystemOption(SystemOption::SITE_NAME, 'Mon site');
        $this->setSystemOption(SystemOption::SITE_ADDRESS, 'https://example.org');
        $this->setSystemOption(SystemOption::SITE_OPEN, true);
        $this->removeDefaultTokens();

        $content = $this->decode($this->requestV2('GET', '/admin/setup_guide', headers: $headers));
        $this->assertTrue($content['complete']);
        $this->assertSame([true, true, true, true], array_column($content['checks'], 'ok'));

        $content = $this->decode($this->requestV2('GET', '/admin/setup_guide', headers: $this->adminHeaders()));
        $this->assertTrue($content['complete']);
        $this->assertSame([true, false, true, true], array_column($content['checks'], 'editable'));

        $this->setSystemOption(
            SystemOption::SITE_ADDRESS,
            $this->container->get(SystemOptions::class)->definition(SystemOption::SITE_ADDRESS)->default,
        );
        $content = $this->decode($this->requestV2('GET', '/admin/setup_guide', headers: $this->adminHeaders()));
        $this->assertFalse($content['complete']);
        $this->assertSame([true, false, true, true], array_column($content['checks'], 'ok'));
    }

    /**
     * Masquage et réaffichage enregistrés pour l'utilisateur seul et tracés, 422 sans valeur
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->adminHeaders($user);

        $response = $this->requestV2('PATCH', '/admin/setup_guide', body: ['dismissed' => false], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSetupGuide::class);
        $this->assertFalse($this->decode($response)['dismissed']);
        $this->assertSame('1', $this->storedValue($user));

        $response = $this->requestV2('PATCH', '/admin/setup_guide', body: ['dismissed' => true], headers: $headers);
        $this->assertTrue($this->decode($response)['dismissed']);
        $this->assertSame('0', $this->storedValue($user));

        $logs = $this->em->getRepository(ActionLog::class)->findBy(['module' => 'dashboard'], ['id' => 'ASC']);
        $this->assertSame(
            [['update', 'AdminSetupGuide', 'shown'], ['update', 'AdminSetupGuide', 'dismissed']],
            array_map(fn(ActionLog $log) => [$log->getAction(), $log->getResource(), $log->getLabel()], $logs),
        );

        foreach ([[], ['dismissed' => null]] as $body) {
            $content = $this->assertProblem(
                $this->requestV2('PATCH', '/admin/setup_guide', body: $body, headers: $headers),
                422,
            );
            $this->assertSame('dismissed', $content['violations'][0]['propertyPath']);
        }
        $this->assertSame('0', $this->storedValue($user));
    }

    /**
     * 403 sans les modules des options système et des tokens d'API, sans session
     * @return void
     */
    public function testAccess(): void
    {
        $contributor = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($contributor);
        $content = $this->assertProblem($this->requestV2('GET', '/admin/setup_guide', headers: $headers), 403);
        $this->assertSame(
            $this->translator->trans('dashboard.error.setup_guide_forbidden', domain: 'dashboard'),
            $content['detail'],
        );
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/setup_guide', body: ['dismissed' => false], headers: $headers),
            403,
        );
        $this->assertNull($this->storedValue($contributor));

        $adminHeaders = $this->adminHeaders();
        $this->container->get(ModuleActivationService::class)->setModuleDisabled(CoreModuleId::API_TOKEN->value, true);
        $this->assertProblem($this->requestV2('GET', '/admin/setup_guide', headers: $adminHeaders), 403);

        $this->assertProblem($this->requestV2('GET', '/admin/setup_guide', self::HEADER_NONE), 401);
        $this->assertProblem(
            $this->requestV2('GET', '/admin/setup_guide', headers: $this->backOfficeTokenHeaders()),
            403,
        );
    }

    /**
     * En-têtes d'une session back-office d'un nouvel administrateur
     * @param User|null $user rempli avec l'administrateur créé
     * @return array<string, string>
     */
    private function adminHeaders(?User &$user = null): array
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * En-têtes d'une session back-office d'un nouveau super administrateur
     * @return array<string, string>
     */
    private function superAdminHeaders(): array
    {
        return $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
    }

    /**
     * Supprime les tokens d'installation de la base de test
     * @return void
     */
    private function removeDefaultTokens(): void
    {
        $hashes = array_map(fn(ApiTokenDefault $token) => TokenHasher::hash($token->value), ApiTokenDefault::cases());
        foreach ($this->em->getRepository(ApiToken::class)->findBy(['token' => $hashes]) as $token) {
            $this->em->remove($token);
        }
        $this->em->flush();
    }

    /**
     * Valeur enregistrée de KEY_HELP_FIRST_CONNEXION, null sans ligne
     * @param User $user
     * @return string|null
     */
    private function storedValue(User $user): ?string
    {
        $this->em->clear();
        return $this->em
            ->getRepository(UserData::class)
            ->findOneBy(['user' => $user->getId(), 'key' => UserDataKey::HELP_FIRST_CONNEXION->value])
            ?->getValue();
    }
}
