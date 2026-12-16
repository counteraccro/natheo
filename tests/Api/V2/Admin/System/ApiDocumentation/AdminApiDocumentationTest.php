<?php

declare(strict_types=1);
/**
 * Tests de la documentation complète de l'API
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\System\ApiDocumentation;

use App\Api\V2\Resource\Admin\System\ApiDocumentation\AdminApiDocumentation;
use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\Api\V2\AppApiV2TestCase;
use App\Tests\Api\V2\Module\ProbeModule;

class AdminApiDocumentationTest extends AppApiV2TestCase
{
    /**
     * Spécification avec les opérations publiques et d'administration
     * @return void
     */
    public function testGet(): void
    {
        $response = $this->requestV2('GET', '/admin/api_documentation', headers: $this->adminHeaders());
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminApiDocumentation::class);
        $spec = $this->decode($response)['spec'];
        $this->assertStringStartsWith('3.', $spec['openapi']);
        $this->assertArrayHasKey('/api/v2/admin/probes', $spec['paths']);
        $this->assertArrayHasKey('/api/v2/info', $spec['paths']);
        $this->assertArrayHasKey('schemas', $spec['components']);
        $this->assertStringNotContainsString('"links":[]', (string) $response->getContent());
    }

    /**
     * Les opérations désactivées et celles d'un module désactivé sont retirées
     * @return void
     */
    public function testDisabledOperations(): void
    {
        $headers = $this->adminHeaders();
        $activationService = static::getContainer()->get(ModuleActivationService::class);

        $activationService->setOperationDisabled('admin_probe_get', true);
        $paths = $this->paths($headers);
        $this->assertArrayHasKey('/api/v2/admin/probes', $paths);
        $this->assertArrayHasKey('patch', $paths['/api/v2/admin/probes/{id}']);
        $this->assertArrayNotHasKey('get', $paths['/api/v2/admin/probes/{id}']);

        $activationService->setModuleDisabled(ProbeModule::ID, true);
        $paths = $this->paths($headers);
        $this->assertArrayNotHasKey('/api/v2/admin/probes', $paths);
        $this->assertArrayNotHasKey('/api/v2/admin/probes/{id}', $paths);
        $this->assertArrayHasKey('/api/v2/admin/modules', $paths);
    }

    /**
     * Module réservé à l'administrateur ; refus sans jeton
     * @return void
     */
    public function testAccess(): void
    {
        $contributor = $this->adminSessionHeaders(
            $this->createUserContributeur(['disabled' => false, 'anonymous' => false]),
        );
        $this->assertProblem($this->requestV2('GET', '/admin/api_documentation', headers: $contributor), 403);
        $this->assertProblem($this->requestV2('GET', '/admin/api_documentation', self::HEADER_NONE), 401);
    }

    /**
     * En-têtes d'une session d'administrateur
     * @return array<string, string>
     */
    private function adminHeaders(): array
    {
        return $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
    }

    /**
     * Chemins de la spécification
     * @param array<string, string> $headers
     * @return array<string, array<string, mixed>>
     */
    private function paths(array $headers): array
    {
        $response = $this->requestV2('GET', '/admin/api_documentation', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        return $this->decode($response)['spec']['paths'];
    }
}
