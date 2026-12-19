<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests du socle de l'API v2 : sécurité, formats, erreurs et documentation
 */

namespace App\Tests\Api\V2;

use ApiPlatform\Metadata\ErrorResource;
use ApiPlatform\Metadata\NotExposed;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Global\Token\TokenHasher;
use App\Tests\Api\V2\Resource\Probe;
use Symfony\Contracts\Translation\TranslatorInterface;

class ApiPlatformTest extends AppApiV2TestCase
{
    /**
     * Sans token, avec un token invalide : 401 avec WWW-Authenticate
     * @return void
     */
    public function testAuthenticationRequired(): void
    {
        $translator = $this->container->get(TranslatorInterface::class);
        $response = $this->requestV2('GET', '/probes', self::HEADER_NONE);
        $content = $this->assertProblem($response, 401);
        $this->assertEquals('Bearer', $response->headers->get('WWW-Authenticate'));
        $this->assertEquals(
            $translator->trans('api_errors.authentication.required', domain: 'api_errors'),
            $content['detail'],
        );

        $response = $this->requestV2('GET', '/probes', self::HEADER_WRONG);
        $content = $this->assertProblem($response, 401);
        $this->assertEquals('Bearer error="invalid_token"', $response->headers->get('WWW-Authenticate'));
        $this->assertStringContainsString(
            $translator->trans('api_errors.authentication.failure', domain: 'api_errors'),
            $content['detail'],
        );
    }

    /**
     * Access token de session : rôles du token d'API de la session, refusé si la session n'est plus valide
     * @return void
     */
    public function testSessionAccessToken(): void
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $read = $this->sessionHeaders($user);
        $write = $this->sessionHeaders($user, 'ROLE_WRITE_API');

        $this->assertEquals(200, $this->requestV2('GET', '/probes', headers: $read)->getStatusCode());
        $this->assertProblem($this->requestV2('POST', '/probes', body: ['name' => 'test'], headers: $read), 403);
        $this->assertEquals(
            201,
            $this->requestV2('POST', '/probes', body: ['name' => 'test'], headers: $write)->getStatusCode(),
        );

        $expired = $this->createUserSession(['accessTokenExpiresAt' => new \DateTimeImmutable('-1 second')]);
        $token = self::getFaker()->uuid();
        $expired->setAccessTokenHash(TokenHasher::hash($token));
        $this->persistAndFlush($expired);
        $response = $this->requestV2('GET', '/probes', headers: ['HTTP_Authorization' => 'Bearer ' . $token]);
        $this->assertProblem($response, 401);
        $this->assertEquals('Bearer error="invalid_token"', $response->headers->get('WWW-Authenticate'));

        $this->setSystemOption(SystemOption::API_OPEN, false);
        $this->assertProblem($this->requestV2('GET', '/probes', headers: $read), 403);
    }

    /**
     * Rôle insuffisant : 403, rôle suffisant : opération réalisée
     * @return void
     */
    public function testRolesByOperation(): void
    {
        $this->assertEquals(200, $this->requestV2('GET', '/probes', self::HEADER_READ)->getStatusCode());

        $this->assertProblem($this->requestV2('POST', '/probes', self::HEADER_READ, ['name' => 'test']), 403);
        $this->assertEquals(
            201,
            $this->requestV2('POST', '/probes', self::HEADER_WRITE, ['name' => 'test'])->getStatusCode(),
        );

        $path = '/probes/' . Probe::EXISTING_ID;
        $this->assertProblem($this->requestV2('DELETE', $path, self::HEADER_WRITE), 403);
        $this->assertEquals(204, $this->requestV2('DELETE', $path, self::HEADER_ADMIN)->getStatusCode());
    }

    /**
     * Un token back-office n'ouvre ni les opérations publiques de la v2 ni la v1. Les opérations partagées
     * (sessions, infos) restent ouvertes aux deux types
     * @return void
     */
    public function testTokenScope(): void
    {
        $backOffice = $this->backOfficeTokenHeaders();
        $this->assertProblem($this->requestV2('GET', '/probes', headers: $backOffice), 403);
        $this->assertEquals(200, $this->requestV2('GET', '/info', headers: $backOffice)->getStatusCode());
        $this->assertEquals(200, $this->requestV2('GET', '/info', self::HEADER_READ)->getStatusCode());

        $this->client->request(
            'GET',
            '/api/v1/options-systems',
            server: ['HTTP_Accept' => 'application/json', ...$backOffice],
        );
        $this->assertEquals(403, $this->client->getResponse()->getStatusCode());
        $this->client->request('GET', '/api/v1/options-systems', server: $this->getCustomHeaders());
        $this->assertEquals(200, $this->client->getResponse()->getStatusCode());
    }

    /**
     * Chaque opération porte un name explicite, utilisé par la surcharge et le registre des modules
     * @return void
     */
    public function testOperationNames(): void
    {
        $nameFactory = $this->container->get('api_platform.metadata.resource.name_collection_factory');
        $metadataFactory = $this->container->get('api_platform.metadata.resource.metadata_collection_factory');
        foreach ($nameFactory->create() as $resourceClass) {
            foreach ($metadataFactory->create($resourceClass) as $resource) {
                if ($resource instanceof ErrorResource) {
                    continue;
                }
                foreach ($resource->getOperations() ?? [] as $name => $operation) {
                    if ($operation instanceof NotExposed) {
                        continue;
                    }
                    $this->assertStringStartsNotWith('_api_', $name, $resourceClass . ' : name manquant');
                }
            }
        }
    }

    /**
     * Opération anonyme : servie sans token, même API fermée ; un token invalide ou public refusé reste refusé
     * @return void
     */
    public function testAnonymousOperation(): void
    {
        $path = '/anonymous_probes/' . Probe::EXISTING_ID;
        $this->assertEquals(200, $this->requestV2('GET', $path, self::HEADER_NONE)->getStatusCode());
        $this->assertEquals(200, $this->requestV2('GET', $path, self::HEADER_READ)->getStatusCode());
        $this->assertProblem($this->requestV2('GET', $path, self::HEADER_WRONG), 401);

        $this->setSystemOption(SystemOption::API_OPEN, false);
        $this->assertEquals(200, $this->requestV2('GET', $path, self::HEADER_NONE)->getStatusCode());
        $this->assertProblem($this->requestV2('GET', $path, self::HEADER_READ), 403);
        $this->assertProblem($this->requestV2('GET', '/probes/' . Probe::EXISTING_ID, self::HEADER_NONE), 403);
    }

    /**
     * Liste des opérations anonymes : chacune doit avoir ses tests avant d'être ajoutée ici
     * @return void
     */
    public function testAnonymousOperationList(): void
    {
        $nameFactory = $this->container->get('api_platform.metadata.resource.name_collection_factory');
        $metadataFactory = $this->container->get('api_platform.metadata.resource.metadata_collection_factory');
        $anonymous = [];
        foreach ($nameFactory->create() as $resourceClass) {
            foreach ($metadataFactory->create($resourceClass) as $resource) {
                foreach ($resource->getOperations() ?? [] as $name => $operation) {
                    if ($operation instanceof NotExposed) {
                        continue;
                    }
                    $extra = $operation->getExtraProperties();
                    if (($extra[OperationSecurityMetadataFactory::ANONYMOUS] ?? false) === true) {
                        $anonymous[] = $name;
                    }
                }
            }
        }
        sort($anonymous);
        $this->assertSame(
            [
                'background_task_run_post',
                'installation_account_check_post',
                'installation_configuration_post',
                'installation_data_post',
                'installation_database_check_post',
                'installation_demo_post',
                'installation_finish_post',
                'installation_get',
                'installation_schema_post',
                'installation_site_check_post',
                'installation_worker_get',
                'password_reset_post',
                'password_reset_request_post',
                'probe_anonymous_get',
            ],
            $anonymous,
        );
    }

    /**
     * API fermée : 403 sans token ou avec un token public, documentation masquée ; le back-office reste servi
     * @return void
     */
    public function testClosedApi(): void
    {
        $this->setSystemOption(SystemOption::API_OPEN, false);
        $this->assertEquals(
            200,
            $this->requestV2('GET', '/info', headers: $this->backOfficeTokenHeaders())->getStatusCode(),
        );
        $this->assertProblem($this->requestV2('GET', '/info', self::HEADER_READ), 403);

        $translator = $this->container->get(TranslatorInterface::class);
        $content = $this->assertProblem($this->requestV2('GET', '/probes', self::HEADER_READ), 403);
        $this->assertStringContainsString(
            $translator->trans('api_errors.api.not.open', domain: 'api_errors'),
            $content['detail'],
        );
        $this->assertProblem($this->requestV2('GET', '/probes', self::HEADER_NONE), 403);
        foreach (
            ['/errors/404', '/validation_errors/8e179f1b-97aa-4560-a02f-2a8b42e49df7', '/.well-known/genid/1']
            as $path
        ) {
            $this->assertEquals(403, $this->requestV2('GET', $path, self::HEADER_NONE)->getStatusCode(), $path);
        }

        $this->assertEquals(404, $this->requestV2('GET', '/docs.jsonopenapi', self::HEADER_NONE)->getStatusCode());
        $this->assertEquals(404, $this->requestV2('GET', '/', self::HEADER_NONE)->getStatusCode());
    }

    /**
     * JSON-LD / Hydra par défaut, JSON simple sur demande
     * @return void
     */
    public function testFormats(): void
    {
        $response = $this->requestV2('GET', '/probes', accept: '*/*');
        $this->assertStringStartsWith('application/ld+json', (string) $response->headers->get('Content-Type'));
        $content = $this->decode($response);
        $this->assertEquals('/api/v2/contexts/Probe', $content['@context']);
        $this->assertEquals('Collection', $content['@type']);
        $this->assertEquals(1, $content['totalItems']);
        $this->assertEquals('/api/v2/probes/' . Probe::EXISTING_ID, $content['member'][0]['@id']);

        $response = $this->requestV2('GET', '/probes/' . Probe::EXISTING_ID, accept: 'application/json');
        $this->assertStringStartsWith('application/json', (string) $response->headers->get('Content-Type'));
        $this->assertEquals(['id' => Probe::EXISTING_ID, 'name' => 'probe'], $this->decode($response));
    }

    /**
     * Erreurs au format problem+json avec un titre traduit : ressource absente, validation
     * @return void
     */
    public function testErrors(): void
    {
        $translator = $this->container->get(TranslatorInterface::class);
        $content = $this->assertProblem($this->requestV2('GET', '/probes/99'), 404);
        $this->assertEquals($translator->trans('api_errors.title.404', domain: 'api_errors'), $content['title']);
        $this->assertProblem($this->requestV2('GET', '/probes/99', accept: 'application/json'), 404);

        $content = $this->assertProblem($this->requestV2('POST', '/probes', self::HEADER_WRITE, ['name' => '']), 422);
        $this->assertEquals('name', $content['violations'][0]['propertyPath']);
        $this->assertEquals($translator->trans('api_errors.title.422', domain: 'api_errors'), $content['title']);
    }

    /**
     * Documentation OpenAPI publique tant que l'API est ouverte
     * @return void
     */
    public function testDocumentation(): void
    {
        $response = $this->requestV2(
            'GET',
            '/docs.jsonopenapi',
            self::HEADER_NONE,
            accept: 'application/vnd.openapi+json',
        );
        $this->assertEquals(200, $response->getStatusCode());
        $content = $this->decode($response);
        $this->assertArrayHasKey('/api/v2/info', $content['paths']);
        $this->assertArrayHasKey('Bearer', $content['components']['securitySchemes']);
        $this->assertSame([], preg_grep('#^/api/v2/admin/#', array_keys($content['paths'])), 'Administration masquée');
        $this->assertStringNotContainsString('AdminProbe', (string) $response->getContent());
        $this->assertStringNotContainsString('Permissions', (string) $response->getContent());
        $this->assertNotContains('AdminProbe', array_column($content['tags'] ?? [], 'name'));

        $hydra = $this->requestV2('GET', '/docs.jsonld', self::HEADER_NONE);
        $this->assertEquals(200, $hydra->getStatusCode());
        $this->assertStringContainsString('Probe', (string) $hydra->getContent());
        $this->assertStringNotContainsString('AdminProbe', (string) $hydra->getContent());

        foreach ($content['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                if (!is_array($operation) || ($operation['tags'] ?? []) === ['Probe']) {
                    continue;
                }
                $this->assertDoesNotMatchRegularExpression(
                    '/^(Retrieves|Creates|Updates|Replaces|Deletes) /',
                    $operation['summary'],
                    $method . ' ' . $path . ' : résumé OpenAPI manquant',
                );
            }
        }

        $response = $this->requestV2('GET', '/docs', self::HEADER_NONE, accept: 'text/html');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('swagger', strtolower((string) $response->getContent()));
    }
}
