<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Classe de base des tests de l'API v2 (API Platform)
 */

namespace App\Tests\Api\V2;

use ApiPlatform\JsonSchema\BackwardCompatibleSchemaFactory;
use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\Test\Constraint\MatchesJsonSchema;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Global\Token\TokenHasher;
use App\Tests\AppWebTestCase;
use Symfony\Component\HttpFoundation\Response;

class AppApiV2TestCase extends AppWebTestCase
{
    /**
     * Code pour générer un header avec un mauvais token
     * @var int
     */
    protected const int HEADER_WRONG = 1;

    /**
     * Code pour générer un header avec un token accès lecture
     * @var int
     */
    protected const int HEADER_READ = 2;

    /**
     * Code pour générer un header avec un token accès écriture
     * @var int
     */
    protected const int HEADER_WRITE = 3;

    /**
     * Code pour générer un header avec un token accès admin
     * @var int
     */
    protected const int HEADER_ADMIN = 4;

    /**
     * Préfixe des routes de l'API v2
     * @var string
     */
    protected const string PREFIX = '/api/v2';

    /**
     * Code pour générer un header sans token
     * @var int
     */
    protected const int HEADER_NONE = 0;

    public function setUp(): void
    {
        parent::setUp();
        // Le rate limiter est stocké en cache fichier, on repart d'un état vierge à chaque test
        $this->container->get('cache.rate_limiter')->clear();
    }

    /**
     * Génère le header pour tester les APIs
     * @param int $typeHeader
     * @return array
     */
    protected function getCustomHeaders(int $typeHeader = self::HEADER_READ): array
    {
        $role = match ($typeHeader) {
            self::HEADER_READ => 'ROLE_READ_API',
            self::HEADER_WRITE => 'ROLE_WRITE_API',
            self::HEADER_ADMIN => 'ROLE_ADMIN_API',
            default => null,
        };

        $token = $typeHeader === self::HEADER_WRONG ? '123' : '';
        if ($role !== null) {
            $token = self::getFaker()->uuid();
            $this->createApiToken(['token' => TokenHasher::hash($token), 'roles' => [$role], 'disabled' => false]);
        }

        return [
            'HTTP_Accept' => 'application/json',
            'HTTP_Content-Type' => 'application/json',
            'HTTP_Authorization' => 'Bearer ' . $token,
        ];
    }

    /**
     * Génère l'access token d'une session valide pour l'utilisateur du back-office
     * @param User $user
     * @param string $role rôle du token d'API de la session
     * @return string
     */
    protected function createUserToken(User $user, string $role = 'ROLE_WRITE_API'): string
    {
        $accessToken = self::getFaker()->uuid();
        $this->createUserSession([
            'user' => $user,
            'apiToken' => $this->createApiToken(['roles' => [$role], 'disabled' => false]),
            'accessTokenHash' => TokenHasher::hash($accessToken),
        ]);
        return $accessToken;
    }

    /**
     * Envoie une requête à l'API v2 et retourne la réponse
     * @param string $method
     * @param string $path chemin relatif au préfixe /api/v2
     * @param int $typeHeader
     * @param array|null $body
     * @param string $accept
     * @param array<string, string> $headers en-têtes supplémentaires au format $_SERVER (HTTP_…)
     * @return Response
     */
    protected function requestV2(
        string $method,
        string $path,
        int $typeHeader = self::HEADER_READ,
        ?array $body = null,
        string $accept = 'application/ld+json',
        array $headers = [],
    ): Response {
        $server = $typeHeader === self::HEADER_NONE ? [] : $this->getCustomHeaders($typeHeader);
        // Request::create() envoie « en-us » par défaut : sans en-tête, la langue par défaut du site s'applique
        $server = [...$server, 'HTTP_ACCEPT_LANGUAGE' => '', ...$headers];
        $server['HTTP_ACCEPT'] = $accept;
        unset($server['HTTP_Accept'], $server['HTTP_Content-Type']);
        if ($body !== null) {
            $server['CONTENT_TYPE'] = $method === 'PATCH' ? 'application/merge-patch+json' : 'application/ld+json';
        }

        $this->client->request(
            $method,
            self::PREFIX . $path,
            server: $server,
            content: $body === null ? null : json_encode($body),
        );
        return $this->client->getResponse();
    }

    /**
     * En-tête Authorization avec l'access token d'une nouvelle session de l'utilisateur, à passer dans $headers
     * de requestV2()
     * @param User $user
     * @param string $role rôle du token d'API de la session
     * @return array<string, string>
     */
    protected function sessionHeaders(User $user, string $role = 'ROLE_READ_API'): array
    {
        return ['HTTP_Authorization' => 'Bearer ' . $this->createUserToken($user, $role)];
    }

    /**
     * En-tête Authorization avec l'access token d'une nouvelle session de l'utilisateur ouverte par un token
     * back-office, à passer dans $headers de requestV2()
     * @param User $user
     * @return array<string, string>
     */
    protected function adminSessionHeaders(User $user): array
    {
        $accessToken = self::getFaker()->uuid();
        $this->createUserSession([
            'user' => $user,
            'apiToken' => $this->createApiToken([
                'roles' => [],
                'scope' => ApiTokenScope::BACK_OFFICE,
                'disabled' => false,
            ]),
            'accessTokenHash' => TokenHasher::hash($accessToken),
        ]);
        return ['HTTP_Authorization' => 'Bearer ' . $accessToken];
    }

    /**
     * En-tête Authorization avec un token back-office seul, sans session, à passer dans $headers de requestV2()
     * @return array<string, string>
     */
    protected function backOfficeTokenHeaders(): array
    {
        $token = self::getFaker()->uuid();
        $this->createApiToken([
            'token' => TokenHasher::hash($token),
            'roles' => [],
            'scope' => ApiTokenScope::BACK_OFFICE,
            'disabled' => false,
        ]);
        return ['HTTP_Authorization' => 'Bearer ' . $token];
    }

    /**
     * Décode le contenu JSON d'une réponse
     * @param Response $response
     * @return array
     */
    protected function decode(Response $response): array
    {
        $this->assertJson((string) $response->getContent());
        return json_decode((string) $response->getContent(), true);
    }

    /**
     * Vérifie qu'une réponse est une erreur problem+json avec le statut attendu
     * @param Response $response
     * @param int $status
     * @return array
     */
    protected function assertProblem(Response $response, int $status): array
    {
        $this->assertEquals($status, $response->getStatusCode());
        $this->assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));
        $content = $this->decode($response);
        $this->assertEquals($status, $content['status']);
        $this->assertArrayHasKey('detail', $content);
        return $content;
    }

    /**
     * Vérifie la dernière réponse avec le schéma JSON-LD d'une opération d'item de la ressource
     * @param string $resourceClass
     * @param string|null $operationName opération d'item par défaut si null
     * @return void
     */
    protected function assertMatchesResourceItemJsonSchema(string $resourceClass, ?string $operationName = null): void
    {
        $this->assertMatchesResourceJsonSchema($resourceClass, $operationName, false);
    }

    /**
     * Vérifie la dernière réponse avec le schéma JSON-LD d'une opération de collection de la ressource
     * @param string $resourceClass
     * @param string|null $operationName opération de collection par défaut si null
     * @return void
     */
    protected function assertMatchesResourceCollectionJsonSchema(
        string $resourceClass,
        ?string $operationName = null,
    ): void {
        $this->assertMatchesResourceJsonSchema($resourceClass, $operationName, true);
    }

    /**
     * Construit le schéma de sortie de l'opération, comme les assertions d'API Platform, et valide la réponse
     * @param string $resourceClass
     * @param string|null $operationName
     * @param bool $collection
     * @return void
     */
    private function assertMatchesResourceJsonSchema(
        string $resourceClass,
        ?string $operationName,
        bool $collection,
    ): void {
        $operation = $this->container
            ->get('api_platform.metadata.resource.metadata_collection_factory')
            ->create($resourceClass)
            ->getOperation($operationName, $collection);
        $schema = $this->container->get('api_platform.json_schema.schema_factory')->buildSchema(
            $resourceClass,
            'jsonld',
            Schema::TYPE_OUTPUT,
            $operation,
            null,
            ($operation->getNormalizationContext() ?? []) + [
                BackwardCompatibleSchemaFactory::SCHEMA_DRAFT4_VERSION => true,
            ],
        );

        $this->assertThat($this->decode($this->client->getResponse()), new MatchesJsonSchema($schema->getArrayCopy()));
    }
}
