<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/mails, /admin/mail_tests et /admin/mail_previews
 */

namespace App\Tests\Api\V2\Admin\System\Mail;

use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Api\V2\Resource\Admin\System\Mail\AdminMailPreview;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Mail\MailKey;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

class AdminMailTest extends AppApiV2TestCase
{
    private User $admin;

    private array $headers;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->generateDefaultMails();
        $this->admin = $this->createUserAdmin(['login' => 'camille', 'disabled' => false]);
        $this->headers = $this->adminSessionHeaders($this->admin);
    }

    /**
     * Liste : les 8 emails, titre et description traduits, recherche et tri
     * @return void
     */
    public function testGetCollection(): void
    {
        $response = $this->get('/admin/mails?locale=fr');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMail::class);
        $content = $this->decode($response);
        $this->assertSame(8, $content['totalItems']);
        $first = $content['member'][0];
        $this->assertSame(
            ['change_password', 'Changement de mot de passe', 'user'],
            [$first['key'], $first['title'], $first['recipients']],
        );
        $this->assertArrayNotHasKey('translations', $first);

        $content = $this->decode($this->get('/admin/mails?locale=fr&search=super%20administrateurs'));
        $this->assertSame(
            ['self_disabled_account', 'self_delete_account', 'self_anonymous_account'],
            array_column($content['member'], 'key'),
        );
        $this->assertSame(['super_admins'], array_values(array_unique(array_column($content['member'], 'recipients'))));

        $content = $this->decode($this->get('/admin/mails?locale=en&order[title]=asc'));
        $titles = array_column($content['member'], 'title');
        $sorted = $titles;
        sort($sorted);
        $this->assertSame($sorted, $titles);
    }

    /**
     * Lecture : mots-clés de l'email et chaque langue ; 404 pour un identifiant inconnu
     * @return void
     */
    public function testGet(): void
    {
        $mail = $this->findMail(MailKey::CHANGE_PASSWORD);
        $response = $this->get('/admin/mails/' . $mail->getId() . '?locale=fr');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMail::class);
        $content = $this->decode($response);
        $keyWords = array_column($content['keyWords'], 'label', 'key');
        $this->assertSame('Délai de validité du lien', $keyWords['url.time'] ?? null);
        $this->assertArrayNotHasKey('admin.login', $keyWords);
        $this->assertSame(['fr', 'en', 'es'], array_column($content['translations'], 'locale'));
        $this->assertSame('Votre demande de nouveau mot de passe', $content['translations'][0]['title']);

        $this->assertProblem($this->get('/admin/mails/999999'), 404);
    }

    /**
     * Modification : langues envoyées seules modifiées, journal, 412 sur une version dépassée
     * @return void
     */
    public function testPatch(): void
    {
        $mail = $this->findMail(MailKey::ACCOUNT_ADM_ENABLE);
        $path = '/admin/mails/' . $mail->getId();
        $etag = (string) $this->get($path)->headers->get('ETag');

        $response = $this->patch(
            $path,
            [
                'translations' => [['locale' => 'en', 'title' => ' Welcome back ', 'content' => 'Hi [[user.login]]']],
            ],
            ['HTTP_IF_MATCH' => $etag],
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMail::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['Welcome back', 'Hi [[user.login]]'],
            [$content['translations'][1]['title'], $content['translations'][1]['content']],
        );
        $this->assertSame('Votre compte a été réactivé', $content['translations'][0]['title']);

        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'mail']);
        $this->assertSame(['update', (string) $mail->getId()], [$log?->getAction(), $log?->getResourceId()]);

        $this->assertProblem(
            $this->patch(
                $path,
                ['translations' => [['locale' => 'fr', 'title' => 'x', 'content' => 'y']]],
                [
                    'HTTP_IF_MATCH' => $etag,
                ],
            ),
            412,
        );
    }

    /**
     * Email avec le lien de choix du mot de passe : lu par un administrateur, modifié par un super administrateur
     * @return void
     */
    public function testPatchPasswordLink(): void
    {
        $body = ['translations' => [['locale' => 'fr', 'title' => 'Objet', 'content' => 'Texte']]];
        $superAdmin = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false]));

        foreach ([MailKey::CHANGE_PASSWORD, MailKey::RESET_PASSWORD, MailKey::CREATE_ACCOUNT_ADM] as $key) {
            $path = '/admin/mails/' . $this->findMail($key)->getId();
            $initial = $this->decode($this->get($path));
            $this->assertFalse($initial['permissions']['edit'], $key->value);
            $this->assertProblem($this->patch($path, $body), 403);
            $this->assertSame($initial['translations'], $this->decode($this->get($path))['translations']);

            $response = $this->requestV2('PATCH', $path, body: $body, headers: $superAdmin);
            $this->assertEquals(200, $response->getStatusCode());
            $content = $this->decode($response);
            $this->assertTrue($content['permissions']['edit']);
            $this->assertSame('Objet', $content['translations'][0]['title']);
        }

        $editable = array_column($this->decode($this->get('/admin/mails'))['member'], 'permissions', 'key');
        $this->assertFalse($editable['change_password']['edit']);
        $this->assertTrue($editable['account_adm_enable']['edit']);
    }

    /**
     * Données invalides : langue, doublon, objet et texte vides, mot-clé d'un autre email
     * @return void
     */
    public function testPatchValidation(): void
    {
        $path = '/admin/mails/' . $this->findMail(MailKey::ACCOUNT_ADM_DISABLE)->getId();
        $content = $this->assertProblem(
            $this->patch($path, [
                'translations' => [
                    ['locale' => 'de', 'title' => 'x', 'content' => 'y'],
                    ['locale' => 'fr', 'title' => ' ', 'content' => ' '],
                    ['locale' => 'fr', 'title' => 'x', 'content' => 'y'],
                    ['locale' => 'en', 'title' => 'Hi', 'content' => 'Link [[global.url_change_psw]] [[admin.login]]'],
                ],
            ]),
            422,
        );
        $this->assertSame(
            [
                'translations[0].locale',
                'translations[1].title',
                'translations[1].content',
                'translations[2].locale',
                'translations[3].content',
            ],
            array_column($content['violations'], 'propertyPath'),
        );
        $this->assertStringContainsString('[[global.url_change_psw]]', $content['violations'][4]['message']);
    }

    /**
     * Module réservé aux administrateurs
     * @return void
     */
    public function testRights(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserContributeur(['disabled' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/mails', headers: $headers), 403);
    }

    /**
     * Envoi de test à l'utilisateur de la session, avec un objet et un texte non enregistrés
     * @return void
     */
    public function testSendTest(): void
    {
        $mail = $this->findMail(MailKey::RESET_PASSWORD);
        $response = $this->post('/admin/mail_tests', [
            'mail' => self::PREFIX . '/admin/mails/' . $mail->getId(),
            'locale' => 'es',
            'title' => 'Prueba [[user.login]]',
            'content' => 'Hola [[user.login]], [[admin.login]]',
        ]);
        $this->assertEquals(202, $response->getStatusCode());
        $messages = $this->getMailerMessages();
        $this->assertCount(1, $messages);
        $this->assertSame($this->admin->getEmail(), $messages[0]->getTo()[0]->getAddress());
        $this->assertSame('Prueba camille', $messages[0]->getSubject());
        $this->assertStringContainsString('Hola camille, camille', (string) $messages[0]->getTextBody());

        $content = $this->assertProblem(
            $this->post('/admin/mail_tests', [
                'mail' => self::PREFIX . '/admin/mails/' . $mail->getId(),
                'locale' => 'de',
                'content' => '[[inconnu]]',
            ]),
            422,
        );
        $this->assertSame(['locale', 'content'], array_column($content['violations'], 'propertyPath'));
        $response = $this->post('/admin/mail_tests', [
            'mail' => self::PREFIX . '/admin/mails/999999',
            'locale' => 'fr',
        ]);
        $this->assertProblem($response, 404);
    }

    /**
     * Envoi de test refusé par le transport : 502
     * @return void
     */
    public function testSendTestTransportFailure(): void
    {
        $this->client->disableReboot();
        static::getContainer()->set(
            'mailer.transports',
            new class implements TransportInterface {
                public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
                {
                    throw new TransportException('Connexion refusée');
                }

                public function __toString(): string
                {
                    return 'refus://';
                }

                // Appelée par kernel.reset à l'arrêt du kernel, comme sur mailer.transports
                public function close(): void {}
            },
        );

        $mail = $this->findMail(MailKey::RESET_PASSWORD);
        $response = $this->post('/admin/mail_tests', [
            'mail' => self::PREFIX . '/admin/mails/' . $mail->getId(),
            'locale' => 'fr',
        ]);
        $this->assertProblem($response, 502);
    }

    /**
     * Aperçu : email rendu dans le gabarit, sans envoi
     * @return void
     */
    public function testPreview(): void
    {
        $mail = $this->findMail(MailKey::CREATE_ACCOUNT_ADM);
        $response = $this->post('/admin/mail_previews', [
            'mail' => self::PREFIX . '/admin/mails/' . $mail->getId(),
            'locale' => 'fr',
            'title' => '[[global.site_name]] : compte de [[user.login]]',
        ]);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMailPreview::class);
        $content = $this->decode($response);
        $this->assertStringEndsWith(' : compte de camille', $content['subject']);
        $this->assertStringNotContainsString('[[', $content['subject']);
        $this->assertStringContainsString('<h1 class="email-title"', $content['html']);
        $this->assertStringContainsString('Bonjour camille', $content['html']);
        $this->assertStringContainsString('email-action-link', $content['html']);
        $this->assertCount(0, $this->getMailerMessages());
    }

    /**
     * @param MailKey $key
     * @return Mail
     */
    private function findMail(MailKey $key): Mail
    {
        return $this->em->getRepository(Mail::class)->findOneBy(['key' => $key->value]);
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
     * @param array $body
     * @return Response
     */
    private function post(string $path, array $body): Response
    {
        return $this->requestV2('POST', $path, body: $body, headers: $this->headers);
    }
}
