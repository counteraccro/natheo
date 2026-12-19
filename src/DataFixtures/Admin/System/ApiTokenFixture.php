<?php

declare(strict_types=1);

namespace App\DataFixtures\Admin\System;

use App\DataFixtures\AppFixtures;
use App\Entity\Admin\System\ApiToken;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Yaml\Yaml;
use App\Service\Api\Installation\InstallationDataService;
use App\Service\Global\Token\TokenHasher;
use Symfony\Contracts\Service\Attribute\Required;

class ApiTokenFixture extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    const API_TOKEN_FIXTURES_DATA_FILE = 'system' . DIRECTORY_SEPARATOR . 'api_token_fixtures_data.yaml';

    private InstallationDataService $installationDataService;

    /**
     * @param InstallationDataService $installationDataService
     * @return void
     */
    #[Required]
    public function setInstallationDataService(InstallationDataService $installationDataService): void
    {
        $this->installationDataService = $installationDataService;
    }

    /**
     * @param ObjectManager $manager
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function load(ObjectManager $manager): void
    {
        $data = Yaml::parseFile($this->pathDataFixtures . self::API_TOKEN_FIXTURES_DATA_FILE);

        $this->installationDataService->createApiTokens();

        // Tokens d'exemple uniquement en mode debug
        if ((bool) $this->container->get('app.debug_mode')) {
            foreach ($data['api_token'] as $dataApiToken) {
                $manager->persist($this->createApiToken($dataApiToken, $dataApiToken['token']));
            }
        }
        $manager->flush();
    }

    /**
     * Construit un ApiToken à partir des données de fixture, seul le hash du token est stocké
     * @param array $dataApiToken
     * @param string $token token en clair
     * @return ApiToken
     */
    private function createApiToken(array $dataApiToken, string $token): ApiToken
    {
        $apiToken = new ApiToken();
        foreach ($dataApiToken as $key => $value) {
            if ($key === 'roles') {
                $apiToken->setRoles([$value]);
            } elseif ($key !== 'token') {
                $this->setData($key, $value, $apiToken);
            }
        }
        $apiToken->setToken(TokenHasher::hash($token));
        return $apiToken;
    }

    /**
     * @return array|string[]
     */
    public static function getGroups(): array
    {
        return [self::GROUP_SYSTEM, self::GROUP_API_TOKEN];
    }

    /**
     * @return int
     */
    public function getOrder(): int
    {
        return 105;
    }
}
