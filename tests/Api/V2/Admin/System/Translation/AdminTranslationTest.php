<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/translation_domains et /admin/translation_sets (lot, messages, modifications)
 */

namespace App\Tests\Api\V2\Admin\System\Translation;

use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationDomain;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationMessage;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationOverride;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationSet;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\TranslationOverride;
use App\Entity\Admin\System\User;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Yaml\Yaml;

class AdminTranslationTest extends AppApiV2TestCase
{
    private User $admin;

    private array $headers;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->createUserAdmin(['login' => 'camille', 'disabled' => false]);
        $this->headers = $this->adminSessionHeaders($this->admin);
    }

    /**
     * Les catalogues compilés pendant le test gardent ses modifications, annulées avec la base
     * @return void
     */
    protected function tearDown(): void
    {
        static::getContainer()->get(ApiAdminTranslationService::class)->clearTranslationCache();
        parent::tearDown();
    }

    /**
     * Liste des domaines : domaines servis sans security ni validators, compteurs par langue
     * @return void
     */
    public function testGetDomains(): void
    {
        $this->createTranslationOverride();
        $this->createTranslationOverride(['key' => 'tag.removed.key', 'value' => 'Gone']);

        $response = $this->get('/admin/translation_domains');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminTranslationDomain::class);
        $domains = array_column($this->decode($response)['member'], null, 'domain');
        $this->assertArrayHasKey('tag', $domains);
        $this->assertArrayNotHasKey('security', $domains);
        $this->assertArrayNotHasKey('validators', $domains);

        $total = count($this->shipped('tag', 'fr'));
        $this->assertSame(
            [
                ['locale' => 'fr', 'total' => $total, 'untranslated' => 0, 'overridden' => 0, 'orphan' => 0],
                ['locale' => 'en', 'total' => $total, 'untranslated' => 0, 'overridden' => 1, 'orphan' => 1],
                ['locale' => 'es', 'total' => $total, 'untranslated' => 0, 'overridden' => 0, 'orphan' => 0],
            ],
            array_map(
                fn(array $statistic) => array_diff_key($statistic, ['@type' => true]),
                $domains['tag']['locales'],
            ),
        );
    }

    /**
     * Un domaine ; 404 pour un domaine inconnu ou exclu
     * @return void
     */
    public function testGetDomain(): void
    {
        $response = $this->get('/admin/translation_domains/tag');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminTranslationDomain::class);
        $this->assertSame(['fr', 'en', 'es'], array_column($this->decode($response)['locales'], 'locale'));

        $this->assertProblem($this->get('/admin/translation_domains/unknown'), 404);
        $this->assertProblem($this->get('/admin/translation_domains/security'), 404);
    }

    /**
     * Lot d'un domaine dans une langue : compteurs, date de la dernière modification et ETag ; 404 pour une
     * langue du site inconnue
     * @return void
     */
    public function testGetSet(): void
    {
        $response = $this->get('/admin/translation_sets/tag/en');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminTranslationSet::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['fr', 0, null],
            [$content['referenceLocale'], $content['overridden'], $content['updatedAt']],
        );
        $etag = $response->headers->get('ETag');
        $this->assertNotNull($etag);

        $this->createTranslationOverride();
        $response = $this->get('/admin/translation_sets/tag/en');
        $this->assertSame(1, $this->decode($response)['overridden']);
        $this->assertNotNull($this->decode($response)['updatedAt']);
        $this->assertNotSame($etag, $response->headers->get('ETag'));

        $this->assertProblem($this->get('/admin/translation_sets/tag/de'), 404);
        $this->assertProblem($this->get('/admin/translation_sets/unknown/en'), 404);
    }

    /**
     * Messages : ordre du fichier de référence, valeurs servie, livrée et française, paramètres à garder,
     * modification avec son auteur, orpheline en dernier, recherche et filtre d'état
     * @return void
     */
    public function testGetMessages(): void
    {
        $this->createTranslationOverride(['updatedBy' => $this->admin]);
        $this->createTranslationOverride(['key' => 'tag.removed.key', 'value' => 'Gone']);
        $fr = $this->shipped('tag', 'fr');
        $en = $this->shipped('tag', 'en');

        $response = $this->get('/admin/translation_sets/tag/en/messages?itemsPerPage=100');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminTranslationMessage::class);
        $content = $this->decode($response);
        $this->assertSame(count($fr) + 1, $content['totalItems']);
        $keys = array_column($content['member'], 'key');
        $this->assertSame([...array_keys($fr), 'tag.removed.key'], $keys);

        $messages = array_column($content['member'], null, 'key');
        $notFound = $messages['tag.error.not_found'];
        $this->assertSame(
            ['This tag is gone.', $en['tag.error.not_found'], $fr['tag.error.not_found'], true, false],
            [
                $notFound['value'],
                $notFound['sourceValue'],
                $notFound['referenceValue'],
                $notFound['overridden'],
                $notFound['orphan'],
            ],
        );
        $this->assertSame('camille', $notFound['updatedBy']['login']);
        $this->assertSame(['count'], $messages['tag.error.delete_used']['parameters']);
        $this->assertSame(
            [true, null, null],
            [
                $messages['tag.removed.key']['orphan'],
                $messages['tag.removed.key']['sourceValue'],
                $messages['tag.removed.key']['referenceValue'],
            ],
        );

        $content = $this->decode($this->get('/admin/translation_sets/tag/en/messages?state=overridden'));
        $this->assertSame(['tag.error.not_found'], array_column($content['member'], 'key'));
        $content = $this->decode($this->get('/admin/translation_sets/tag/en/messages?state=orphan'));
        $this->assertSame(['tag.removed.key'], array_column($content['member'], 'key'));
        $content = $this->decode($this->get('/admin/translation_sets/tag/en/messages?search=IS%20GONE'));
        $this->assertSame(['tag.error.not_found'], array_column($content['member'], 'key'));

        $content = $this->decode($this->get('/admin/translation_sets/tag/en/messages?itemsPerPage=5&page=2'));
        $this->assertSame(array_slice($keys, 5, 5), array_column($content['member'], 'key'));

        $this->assertProblem($this->get('/admin/translation_sets/tag/en/messages?state=other'), 422);
        $this->assertProblem($this->get('/admin/translation_sets/unknown/en/messages'), 404);
    }

    /**
     * Un message ; 404 pour une clé ni livrée ni modifiée
     * @return void
     */
    public function testGetMessage(): void
    {
        $response = $this->get('/admin/translation_sets/tag/es/messages/tag.error.delete_used');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminTranslationMessage::class);
        $content = $this->decode($response);
        $this->assertSame($this->shipped('tag', 'es')['tag.error.delete_used'], $content['value']);
        $this->assertSame(['count'], $content['parameters']);

        $this->assertProblem($this->get('/admin/translation_sets/tag/es/messages/tag.unknown.key'), 404);
    }

    /**
     * Modification groupée : valeurs enregistrées sans toucher aux fichiers, valeur livrée qui retire la
     * modification, catalogue servi à jour, journal, 412 sur une version dépassée
     * @return void
     */
    public function testPatch(): void
    {
        $this->createTranslationOverride(['key' => 'tag.error.color', 'value' => 'Bad colour']);
        $file = $this->getTranslationPath() . '/tag+intl-icu.en.yaml';
        $before = (string) file_get_contents($file);
        $shipped = $this->shipped('tag', 'en');
        $path = '/admin/translation_sets/tag/en';
        $etag = (string) $this->get($path)->headers->get('ETag');

        $response = $this->patch(
            $path,
            [
                'messages' => [
                    ['key' => 'tag.error.not_found', 'value' => 'This tag is gone.'],
                    [
                        'key' => 'tag.error.delete_used',
                        'value' => 'Used by {count, plural, one {# page} other {# pages}}',
                    ],
                    ['key' => 'tag.error.color', 'value' => $shipped['tag.error.color']],
                ],
            ],
            ['HTTP_IF_MATCH' => $etag],
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminTranslationSet::class);
        $this->assertSame(2, $this->decode($response)['overridden']);
        $this->assertSame($before, file_get_contents($file));

        $overrides = $this->em
            ->getRepository(TranslationOverride::class)
            ->findBy(['domain' => 'tag'], ['key' => 'ASC']);
        $this->assertSame(
            ['tag.error.delete_used', 'tag.error.not_found'],
            array_map(fn(TranslationOverride $override) => $override->getKey(), $overrides),
        );
        $this->assertSame($this->admin->getId(), $overrides[0]->getUpdatedBy()?->getId());

        $catalogue = $this->decode($this->get('/admin/translations/tag?locale=en'));
        $this->assertSame('This tag is gone.', $catalogue['messages']['tag.error.not_found']);
        $this->assertSame($shipped['tag.error.color'], $catalogue['messages']['tag.error.color']);

        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'translation']);
        $this->assertSame(['update', 'tag.en'], [$log?->getAction(), $log?->getResourceId()]);
        $this->assertSame(['tag.error.not_found', 'tag.error.delete_used', 'tag.error.color'], $log?->getChanges());

        $this->assertProblem(
            $this->patch(
                $path,
                ['messages' => [['key' => 'tag.error.not_found', 'value' => 'Again']]],
                ['HTTP_IF_MATCH' => $etag],
            ),
            412,
        );
    }

    /**
     * Données invalides : lot vide, clé inconnue ou en double, valeur vide, ICU invalide, paramètre perdu ou ajouté ;
     * rien n'est enregistré
     * @return void
     */
    public function testPatchValidation(): void
    {
        $path = '/admin/translation_sets/tag/en';
        $content = $this->assertProblem($this->patch($path, ['messages' => []]), 422);
        $this->assertSame(['messages'], array_column($content['violations'], 'propertyPath'));

        $content = $this->assertProblem(
            $this->patch($path, [
                'messages' => [
                    ['key' => 'tag.error.not_found', 'value' => 'Valid'],
                    ['key' => 'tag.unknown.key', 'value' => 'x'],
                    ['key' => 'tag.error.not_found', 'value' => 'Twice'],
                    ['key' => 'tag.error.color', 'value' => ' '],
                    ['key' => 'tag.error.locale', 'value' => 'Unsupported {locale'],
                    ['key' => 'tag.error.locale_duplicate', 'value' => 'Language sent twice.'],
                    ['key' => 'tag.dialog.confirm_delete', 'value' => 'Delete {label} {name}?'],
                ],
            ]),
            422,
        );
        $this->assertSame(
            [
                'messages[1].key',
                'messages[2].key',
                'messages[3].value',
                'messages[4].value',
                'messages[5].value',
                'messages[6].value',
            ],
            array_column($content['violations'], 'propertyPath'),
        );
        $this->assertStringContainsString('{locale}', $content['violations'][4]['message']);
        $this->assertStringContainsString('{name}', $content['violations'][5]['message']);
        $this->assertSame(0, $this->em->getRepository(TranslationOverride::class)->count([]));
    }

    /**
     * Retour à la valeur livrée et suppression d'une orpheline ; 404 sans modification
     * @return void
     */
    public function testDeleteOverride(): void
    {
        $this->createTranslationOverride(['updatedBy' => $this->admin]);
        $this->createTranslationOverride(['key' => 'tag.removed.key', 'value' => 'Gone']);
        $path = '/admin/translation_sets/tag/en/overrides/tag.error.not_found';

        $response = $this->get($path);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminTranslationOverride::class);
        $this->assertSame('This tag is gone.', $this->decode($response)['value']);

        $this->assertEquals(204, $this->delete($path)->getStatusCode());
        $this->assertProblem($this->get($path), 404);
        $this->assertProblem($this->delete($path), 404);
        $catalogue = $this->decode($this->get('/admin/translations/tag?locale=en'));
        $this->assertSame(
            $this->shipped('tag', 'en')['tag.error.not_found'],
            $catalogue['messages']['tag.error.not_found'],
        );

        $this->assertEquals(
            204,
            $this->delete('/admin/translation_sets/tag/en/overrides/tag.removed.key')->getStatusCode(),
        );
        $this->assertSame(0, $this->em->getRepository(TranslationOverride::class)->count([]));

        $logs = $this->em
            ->getRepository(ActionLog::class)
            ->findBy(['module' => 'translation', 'action' => 'delete'], ['id' => 'ASC']);
        $this->assertSame(
            ['tag.en.tag.error.not_found', 'tag.en.tag.removed.key'],
            array_map(fn(ActionLog $log) => $log->getResourceId(), $logs),
        );
    }

    /**
     * Module réservé aux administrateurs
     * @return void
     */
    public function testRights(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserContributeur(['disabled' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/translation_domains', headers: $headers), 403);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/translation_sets/tag/en',
                body: ['messages' => [['key' => 'tag.error.not_found', 'value' => 'x']]],
                headers: $headers,
            ),
            403,
        );
    }

    /**
     * Valeurs d'un fichier livré
     * @param string $domain
     * @param string $locale
     * @return array<string, string>
     */
    private function shipped(string $domain, string $locale): array
    {
        return Yaml::parseFile($this->getTranslationPath() . '/' . $domain . '+intl-icu.' . $locale . '.yaml');
    }

    /**
     * @return string
     */
    private function getTranslationPath(): string
    {
        return (string) static::getContainer()->getParameter('translator.default_path');
    }

    /**
     * @param string $path
     * @return Response
     */
    private function get(string $path): Response
    {
        return $this->requestV2('GET', $path, headers: $this->headers);
    }

    /**
     * @param string $path
     * @param array $body
     * @param array $headers
     * @return Response
     */
    private function patch(string $path, array $body, array $headers = []): Response
    {
        return $this->requestV2('PATCH', $path, body: $body, headers: [...$this->headers, ...$headers]);
    }

    /**
     * @param string $path
     * @return Response
     */
    private function delete(string $path): Response
    {
        return $this->requestV2('DELETE', $path, headers: $this->headers);
    }
}
