<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Tests de la ressource SiteOption de l'API v2 : options publiques du site
 */

namespace App\Tests\Api\V2\System\SiteOption;

use App\Api\V2\Resource\System\SiteOption\SiteOption;
use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\OptionRegistry;
use App\Tests\Api\V2\AppApiV2TestCase;

class SiteOptionTest extends AppApiV2TestCase
{
    /**
     * Test GET /api/v2/site_options : options publiques seules, booléens typés
     * @return void
     */
    public function testGetCollection(): void
    {
        $this->assertProblem($this->requestV2('GET', '/site_options', self::HEADER_NONE), 401);

        $this->setSystemOption(SystemOption::SITE_NAME, 'unit-test_site');
        $this->setSystemOption(SystemOption::COMMENTS_OPEN, true);
        $this->setSystemOption(SystemOption::ROBOTS_NOINDEX, false);

        $content = $this->decode($this->requestV2('GET', '/site_options'));
        $this->assertResponseStatusCodeSame(200);
        $this->assertMatchesResourceCollectionJsonSchema(SiteOption::class);

        $public = array_filter(
            $this->container->get(OptionRegistry::class)->getOptions(OptionScope::SYSTEM),
            fn($definition) => $definition->public,
        );
        $this->assertCount(count($public), $content['member']);
        $this->assertArrayNotHasKey('view', $content);

        $values = array_column($content['member'], 'value', 'key');
        $this->assertSame('unit-test_site', $values['site_name']);
        $this->assertTrue($values['comments_open']);
        $this->assertFalse($values['robots_noindex']);
        $this->assertArrayNotHasKey('notifications_enabled', $values);
        $this->assertArrayNotHasKey('front_api_token', $values);
        $this->assertEquals('/api/v2/site_options/site_name', $content['member'][0]['@id']);
    }

    /**
     * Test GET /api/v2/site_options/{key} : 404 pour une option privée, une ancienne clé ou une clé inconnue
     * @return void
     */
    public function testGetItem(): void
    {
        $this->setSystemOption(SystemOption::SITE_NAME, 'unit-test_site');

        $content = $this->decode($this->requestV2('GET', '/site_options/site_name'));
        $this->assertResponseStatusCodeSame(200);
        $this->assertMatchesResourceItemJsonSchema(SiteOption::class);
        $this->assertEquals('SiteOption', $content['@type']);
        $this->assertEquals('site_name', $content['key']);
        $this->assertEquals('unit-test_site', $content['value']);

        $detail = $this->translator->trans('api_errors.find.option.system.not.found', domain: 'api_errors');
        foreach (['notifications_enabled', 'front_api_token', 'OS_SITE_NAME', 'SITE_NAME', 'azerty'] as $key) {
            $content = $this->assertProblem($this->requestV2('GET', '/site_options/' . $key), 404);
            $this->assertEquals($detail, $content['detail']);
        }
    }

    /**
     * Option traduisible : valeur dans la langue de `locale` puis d'`Accept-Language`, repli sur la langue par défaut
     * @return void
     */
    public function testTranslatableValue(): void
    {
        $this->setSystemOption(SystemOption::FOOTER_TEXT, ['fr' => 'Texte FR', 'en' => 'Text EN', 'es' => '']);

        $cases = [
            ['?locale=en', [], 'Text EN'],
            ['', ['HTTP_ACCEPT_LANGUAGE' => 'en-GB,en;q=0.9'], 'Text EN'],
            ['?locale=fr', ['HTTP_ACCEPT_LANGUAGE' => 'en'], 'Texte FR'],
            ['?locale=es', [], 'Texte FR'],
            ['', [], 'Texte FR'],
        ];
        foreach ($cases as [$query, $headers, $expected]) {
            $content = $this->decode($this->requestV2('GET', '/site_options/footer_text' . $query, headers: $headers));
            $this->assertResponseStatusCodeSame(200);
            $this->assertSame($expected, $content['value'], $query . json_encode($headers));

            $content = $this->decode($this->requestV2('GET', '/site_options' . $query, headers: $headers));
            $this->assertMatchesResourceCollectionJsonSchema(SiteOption::class);
            $this->assertSame($expected, array_column($content['member'], 'value', 'key')['footer_text']);
        }

        $this->assertProblem($this->requestV2('GET', '/site_options?locale=de'), 422);
    }

    /**
     * Bandeau de consentement : activation, texte Markdown et libellés dans la langue de la requête
     * @return void
     */
    public function testConsentOptions(): void
    {
        $this->setSystemOption(SystemOption::CONSENT_ENABLED, true);
        $this->setSystemOption(SystemOption::CONSENT_TEXT, ['fr' => 'Texte *FR*', 'en' => 'Text *EN*']);
        $this->setSystemOption(SystemOption::CONSENT_ACCEPT_LABEL, ['fr' => 'Accepter', 'en' => 'Accept']);
        $this->setSystemOption(SystemOption::CONSENT_REFUSE_LABEL, ['fr' => 'Refuser', 'en' => 'Refuse']);

        $content = $this->decode($this->requestV2('GET', '/site_options?locale=en'));
        $this->assertMatchesResourceCollectionJsonSchema(SiteOption::class);
        $values = array_column($content['member'], 'value', 'key');
        $this->assertTrue($values['consent_enabled']);
        $this->assertArrayHasKey('consent_reset_at', $values);
        $this->assertSame('Text *EN*', $values['consent_text']);
        $this->assertSame('Accept', $values['consent_accept_label']);
        $this->assertSame('Refuse', $values['consent_refuse_label']);

        $content = $this->decode($this->requestV2('GET', '/site_options/consent_text?locale=fr'));
        $this->assertSame('Texte *FR*', $content['value']);
    }
}
