<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test API option system
 */

namespace Controller\Api\v1\System;

use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Api\System\ApiSiteOptionService;
use App\Tests\Controller\Api\AppApiTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ApiOptionSystemControllerTest extends AppApiTestCase
{
    /**
     * Test méthode listing()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testListing(): void
    {
        $this->client->request(
            'GET',
            $this->router->generate('api_options_systems_listing', ['api_version' => self::API_VERSION]),
            server: $this->getCustomHeaders(),
        );
        $response = $this->client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertJson($response->getContent());
        $content = json_decode($response->getContent(), true);
        $this->assertIsArray($content);
        $this->assertArrayHasKey('data', $content);
        $this->assertIsArray($content['data']);

        // Anciennes clés de la v1
        $this->assertSame(
            array_keys($this->container->get(ApiSiteOptionService::class)->getV1Options()),
            array_keys($content['data']),
        );
        $this->assertArrayHasKey('OS_SITE_NAME', $content['data']);
    }

    /**
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetByKey(): void
    {
        $translator = $this->container->get(TranslatorInterface::class);

        $this->setSystemOption(SystemOption::SITE_NAME, 'unit-test_site');

        $this->client->request(
            'GET',
            $this->router->generate('api_options_systems_get_by_key', [
                'api_version' => self::API_VERSION,
                'key' => 'OS_SITE_NAME',
            ]),
            server: $this->getCustomHeaders(),
        );
        $response = $this->client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertJson($response->getContent());
        $content = json_decode($response->getContent(), true);
        $this->assertIsArray($content);
        $this->assertArrayHasKey('data', $content);
        $this->assertIsArray($content['data']);
        $this->assertArrayHasKey('key', $content['data']);
        $this->assertEquals('OS_SITE_NAME', $content['data']['key']);
        $this->assertArrayHasKey('value', $content['data']);
        $this->assertEquals('unit-test_site', $content['data']['value']);

        // Clé non authorisé
        $this->client->request(
            'GET',
            $this->router->generate('api_options_systems_get_by_key', [
                'api_version' => self::API_VERSION,
                'key' => 'OS_NOTIFICATION',
            ]),
            server: $this->getCustomHeaders(),
        );
        $response = $this->client->getResponse();
        $this->assertEquals(404, $response->getStatusCode());
        $this->assertJson($response->getContent());
        $content = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('errors', $content);
        $this->assertIsArray($content['errors']);
        $this->assertStringContainsString(
            $translator->trans('api_errors.find.option.system.not.found', domain: 'api_errors'),
            $content['errors'][0],
        );

        // Clé qui n'existe pas
        $this->client->request(
            'GET',
            $this->router->generate('api_options_systems_get_by_key', [
                'api_version' => self::API_VERSION,
                'key' => 'AZERTY',
            ]),
            server: $this->getCustomHeaders(),
        );
        $response = $this->client->getResponse();
        $this->assertEquals(404, $response->getStatusCode());
        $this->assertJson($response->getContent());
        $content = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('errors', $content);
        $this->assertIsArray($content['errors']);
        $this->assertStringContainsString(
            $translator->trans('api_errors.find.option.system.not.found', domain: 'api_errors'),
            $content['errors'][0],
        );
    }

    /**
     * Une option traduisible renvoie la valeur de la langue par défaut, au format chaîne de la v1
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testTranslatableValue(): void
    {
        $key = 'OS_FRONT_FOOTER_TEXTE';
        $this->setSystemOption(SystemOption::FOOTER_TEXT, ['fr' => 'Texte FR', 'en' => 'Text EN']);

        $this->client->request(
            'GET',
            $this->router->generate('api_options_systems_listing', ['api_version' => self::API_VERSION]),
            server: $this->getCustomHeaders(),
        );
        $this->assertResponseIsSuccessful();
        $this->assertSame('Texte FR', json_decode($this->client->getResponse()->getContent(), true)['data'][$key]);

        $this->client->request(
            'GET',
            $this->router->generate('api_options_systems_get_by_key', [
                'api_version' => self::API_VERSION,
                'key' => $key,
            ]),
            server: $this->getCustomHeaders(),
        );
        $this->assertResponseIsSuccessful();
        $this->assertSame('Texte FR', json_decode($this->client->getResponse()->getContent(), true)['data']['value']);
    }
}
