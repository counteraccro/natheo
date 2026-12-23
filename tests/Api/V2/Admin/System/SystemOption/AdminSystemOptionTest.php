<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests des ressources AdminSystemOption et AdminConsentReset : options système
 */

namespace App\Tests\Api\V2\Admin\System\SystemOption;

use App\Api\V2\Resource\Admin\System\SystemOption\AdminConsentReset;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminSystemOption;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Module\ModuleActivationService;
use App\Service\Admin\Option\SystemOptions;
use App\Tests\Api\V2\AppApiV2TestCase;

class AdminSystemOptionTest extends AppApiV2TestCase
{
    /**
     * Refus sans session et pour un contributeur
     * @return void
     */
    public function testAccess(): void
    {
        $contributor = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($contributor);

        $this->assertProblem($this->requestV2('GET', '/admin/system_options', self::HEADER_NONE), 401);
        $this->assertProblem($this->requestV2('GET', '/admin/system_options', headers: $headers), 403);
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/system_options/site_name', body: ['value' => 'X'], headers: $headers),
            403,
        );
        $this->assertProblem($this->requestV2('POST', '/admin/consent_resets', headers: $headers), 403);
    }

    /**
     * Un administrateur ne voit ni les options du super administrateur ni celles d'un module désactivé
     * @return void
     */
    public function testCollection(): void
    {
        $response = $this->requestV2('GET', '/admin/system_options', headers: $this->adminHeaders());
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminSystemOption::class);

        $members = array_column($this->decode($response)['member'], null, 'id');
        $this->assertSame('site_name', array_key_first($members));
        foreach (['site_address', 'mail_from', 'mail_reply_to', 'mail_signature'] as $id) {
            $this->assertArrayNotHasKey($id, $members);
        }
        $this->assertArrayNotHasKey('script_head', $members);
        $this->assertArrayNotHasKey('api_open', $members);
        $this->assertArrayHasKey('comments_open', $members);

        $name = $members['site_name'];
        $this->assertSame(['text', 'Nathéo CMS', true], [$name['type'], $name['value'], $name['required']]);
        $this->assertSame('site', $name['category']['id']);
        $this->assertTrue($name['permissions']['edit']);
        $this->assertFalse($members['media_path']['permissions']['edit']);

        $footer = $members['footer_text'];
        $this->assertSame(['fr', 'en', 'es'], array_column($footer['translations'], 'locale'));

        $superAdmin = array_column(
            $this->decode($this->requestV2('GET', '/admin/system_options', headers: $this->superAdminHeaders()))[
                'member'
            ],
            null,
            'id',
        );
        $this->assertArrayHasKey('script_head', $superAdmin);
        $this->assertArrayHasKey('api_open', $superAdmin);

        $this->container->get(ModuleActivationService::class)->setModuleDisabled(CoreModuleId::COMMENT->value, true);
        $members = array_column(
            $this->decode($this->requestV2('GET', '/admin/system_options', headers: $this->adminHeaders()))['member'],
            null,
            'id',
        );
        $this->assertArrayNotHasKey('comments_open', $members);
    }

    /**
     * Lecture d'une option, 403 pour une option du super administrateur, 404 pour une clé inconnue
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->adminHeaders();
        $response = $this->requestV2('GET', '/admin/system_options/site_name', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSystemOption::class);
        $this->assertSame(
            $this->translator->trans('option_system.option.site_name.label', domain: 'option_system'),
            $this->decode($response)['label'],
        );

        $this->assertProblem($this->requestV2('GET', '/admin/system_options/script_head', headers: $headers), 403);
        foreach (['mail_from', 'mail_reply_to', 'mail_signature'] as $id) {
            $this->assertProblem(
                $this->requestV2(
                    'PATCH',
                    '/admin/system_options/' . $id,
                    body: ['value' => 'a@b.fr'],
                    headers: $headers,
                ),
                403,
            );
        }
        $this->assertProblem($this->requestV2('GET', '/admin/system_options/inconnue', headers: $headers), 404);
    }

    /**
     * Modification enregistrée et tracée sans la valeur, 422 pour une valeur refusée par la définition, 403 pour une
     * option en lecture seule
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->adminHeaders();

        $response = $this->requestV2(
            'PATCH',
            '/admin/system_options/site_address',
            body: ['value' => 'https://example.org'],
            headers: $this->superAdminHeaders(),
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSystemOption::class);
        $this->assertSame('https://example.org', $this->decode($response)['value']);
        $this->assertSame('https://example.org', $this->options()->get(SystemOption::SITE_ADDRESS));

        $response = $this->requestV2(
            'PATCH',
            '/admin/system_options/page_validation',
            body: ['value' => true],
            headers: $headers,
        );
        $this->assertTrue($this->decode($response)['value']);
        $this->assertTrue($this->options()->get(SystemOption::PAGE_VALIDATION));

        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'option_system']);
        $this->assertSame(
            [
                'update',
                'site_address',
                $this->translator->trans('option_system.option.site_address.label', domain: 'option_system'),
            ],
            [$log->getAction(), $log->getResourceId(), $log->getLabel()],
        );

        $cases = [
            ['site_name', ['value' => ''], 'option_system.error.required'],
            ['site_theme', ['value' => 'inconnu'], 'option_system.error.choice'],
            ['page_validation', ['value' => '1'], 'option_system.error.value'],
            ['site_name', [], 'option_system.error.value'],
        ];
        foreach ($cases as [$id, $body, $message]) {
            $content = $this->assertProblem(
                $this->requestV2('PATCH', '/admin/system_options/' . $id, body: $body, headers: $headers),
                422,
            );
            $this->assertSame('value', $content['violations'][0]['propertyPath'], $id);
            $this->assertSame(
                $this->translator->trans($message, domain: 'option_system'),
                $content['violations'][0]['message'],
                $id,
            );
        }
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/system_options/mail_from',
                body: ['value' => 'pas un e-mail'],
                headers: $this->superAdminHeaders(),
            ),
            422,
        );
        $this->assertSame(
            $this->translator->trans('option_system.error.email', domain: 'option_system'),
            $content['violations'][0]['message'],
        );
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/system_options/site_address',
                body: ['value' => 'pas une adresse'],
                headers: $this->superAdminHeaders(),
            ),
            422,
        );
        $this->assertSame(
            $this->translator->trans('option_system.error.url', domain: 'option_system'),
            $content['violations'][0]['message'],
        );

        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/system_options/site_address',
                body: ['value' => 'https://autre.example.org'],
                headers: $headers,
            ),
            403,
        );
        $this->assertSame('https://example.org', $this->options()->get(SystemOption::SITE_ADDRESS));

        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/system_options/script_head', body: ['value' => ''], headers: $headers),
            403,
        );
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/system_options/media_path',
                body: ['value' => 'ailleurs'],
                headers: $headers,
            ),
            403,
        );
        $this->assertSame(
            $this->translator->trans('option_system.error.read_only', domain: 'option_system'),
            $content['detail'],
        );
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/system_options/inconnue', body: ['value' => 'x'], headers: $headers),
            404,
        );
    }

    /**
     * Option traduisible : textes par langue, une langue absente est vidée
     * @return void
     */
    public function testPatchTranslations(): void
    {
        $headers = $this->adminHeaders();
        $response = $this->requestV2(
            'PATCH',
            '/admin/system_options/consent_accept_label',
            body: [
                'translations' => [['locale' => 'fr', 'value' => 'Oui'], ['locale' => 'en', 'value' => 'Yes']],
            ],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSystemOption::class);
        $translations = array_column($this->decode($response)['translations'], 'value', 'locale');
        $this->assertSame(['fr' => 'Oui', 'en' => 'Yes', 'es' => ''], $translations);
        $this->assertSame('Yes', $this->options()->translated(SystemOption::CONSENT_ACCEPT_LABEL, 'en'));

        $cases = [
            [[['locale' => 'de', 'value' => 'Ja']], 'option_system.error.locale', []],
            [[['value' => 'Oui']], 'option_system.error.value', []],
        ];
        foreach ($cases as [$translations, $message, $parameters]) {
            $content = $this->assertProblem(
                $this->requestV2(
                    'PATCH',
                    '/admin/system_options/consent_accept_label',
                    body: ['translations' => $translations],
                    headers: $headers,
                ),
                422,
            );
            $this->assertSame('translations', $content['violations'][0]['propertyPath']);
            $this->assertSame(
                $this->translator->trans($message, $parameters, 'option_system'),
                $content['violations'][0]['message'],
            );
        }
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/system_options/consent_accept_label',
                body: ['translations' => 'Oui'],
                headers: $headers,
            ),
            400,
        );
    }

    /**
     * Un If-Match périmé donne 412
     * @return void
     */
    public function testConcurrency(): void
    {
        $headers = $this->adminHeaders();
        $etag = $this->requestV2('GET', '/admin/system_options/site_name', headers: $headers)->headers->get('ETag');
        $this->assertNotNull($etag);

        $response = $this->requestV2(
            'PATCH',
            '/admin/system_options/site_name',
            body: ['value' => 'Premier'],
            headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/system_options/site_name',
                body: ['value' => 'Second'],
                headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
            ),
            412,
        );
        $this->assertSame('Premier', $this->options()->get(SystemOption::SITE_NAME));
    }

    /**
     * Nouvelle demande de consentement : date enregistrée dans consent_reset_at
     * @return void
     */
    public function testConsentReset(): void
    {
        $before = new \DateTimeImmutable('-1 second');
        $response = $this->requestV2('POST', '/admin/consent_resets', headers: $this->adminHeaders());
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminConsentReset::class);

        $resetAt = new \DateTimeImmutable($this->decode($response)['resetAt']);
        $this->assertGreaterThanOrEqual($before, $resetAt);
        $this->assertSame(
            $resetAt->format(DATE_ATOM),
            (new \DateTimeImmutable($this->options()->get(SystemOption::CONSENT_RESET_AT)))->format(DATE_ATOM),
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
     * Options relues sans cache
     * @return SystemOptions
     */
    private function options(): SystemOptions
    {
        $options = $this->container->get(SystemOptions::class);
        $options->reset();
        return $options;
    }
}
