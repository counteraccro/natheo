<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /password_reset_requests et /password_resets
 */

namespace App\Tests\Api\V2\System\Auth;

use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Entity\Admin\System\UserData;
use App\Entity\Admin\System\UserSession;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\User\UserDataKey;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\System\User\UserDataService;
use App\Service\Api\System\Auth\ApiPasswordResetService;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class PasswordResetTest extends AppApiV2TestCase
{
    /**
     * Compte actif : email dans la langue demandée avec un lien vers la page de la même langue, sans token et
     * même API fermée
     * @return void
     */
    public function testRequest(): void
    {
        $this->generateDefaultMails();
        $this->setSystemOption(SystemOption::API_OPEN, false);
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);

        $response = $this->request(['email' => $user->getEmail(), 'locale' => 'en']);
        $this->assertEquals(202, $response->getStatusCode());
        $this->assertSame('', (string) $response->getContent());

        $messages = $this->getMailerMessages();
        $this->assertCount(1, $messages);
        /** @var Email $email */
        $email = $messages[0];
        $this->assertSame($user->getEmail(), $email->getTo()[0]->getAddress());
        $this->assertMatchesRegularExpression('#/en/admin/change-password/[A-Za-z0-9]{48}#', $email->getHtmlBody());
        $this->assertSame('Your new password request', $email->getSubject());
        $lifetime = $this->container->get(SystemOptions::class)->string(SystemOption::PASSWORD_RESET_LIFETIME);
        $this->assertStringContainsString('valid for ' . $lifetime . ' minutes', (string) $email->getTextBody());
        $this->assertMatchesRegularExpression(
            '#Choose a new password \(https?://[^)]+/en/admin/change-password/[A-Za-z0-9]{48}\)#',
            (string) $email->getTextBody(),
        );
        $this->assertNotNull($this->findResetKey($user));
    }

    /**
     * Compte inconnu, désactivé ou anonymisé : même réponse, aucun email
     * @return void
     */
    public function testRequestWithoutEmail(): void
    {
        $this->generateDefaultMails();
        $disabled = $this->createUserContributeur(['disabled' => true, 'anonymous' => false]);
        $anonymous = $this->createUserContributeur(['disabled' => false, 'anonymous' => true]);

        foreach ([self::getFaker()->unique()->email(), $disabled->getEmail(), $anonymous->getEmail()] as $email) {
            $this->assertEquals(202, $this->request(['email' => $email])->getStatusCode());
        }
        $this->assertCount(0, $this->getMailerMessages());
        $this->assertNull($this->findResetKey($disabled));
    }

    /**
     * Email absent ou invalide, langue inconnue : 422
     * @return void
     */
    public function testRequestValidation(): void
    {
        foreach ([[], ['email' => 'pas-un-email']] as $body) {
            $content = $this->assertProblem($this->request($body), 422);
            $this->assertSame('email', $content['violations'][0]['propertyPath']);
        }
        $content = $this->assertProblem($this->request(['email' => 'a@natheo.test', 'locale' => 'de']), 422);
        $this->assertSame(['locale'], array_column($content['violations'], 'propertyPath'));
    }

    /**
     * Cinq demandes par email puis 429, sans effet sur un autre email ; cinq par IP
     * @return void
     */
    public function testRequestRateLimit(): void
    {
        $email = self::getFaker()->unique()->email();
        for ($i = 0; $i < 5; $i++) {
            $this->assertEquals(202, $this->request(['email' => $email])->getStatusCode());
        }
        $response = $this->request(['email' => $email]);
        $this->assertProblem($response, 429);
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));

        $ip = self::getFaker()->unique()->ipv4();
        for ($i = 0; $i < 5; $i++) {
            $this->assertEquals(
                202,
                $this->request(['email' => self::getFaker()->unique()->email()], $ip)->getStatusCode(),
            );
        }
        $this->assertProblem($this->request(['email' => self::getFaker()->unique()->email()], $ip), 429);
    }

    /**
     * Clé valable : mot de passe enregistré, clé effacée, sessions fermées, action inscrite au journal
     * @return void
     */
    public function testReset(): void
    {
        $this->setSystemOption(SystemOption::API_OPEN, false);
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $this->createUserSession(['user' => $user]);
        $key = $this->container->get(UserDataService::class)->generateResetPasswordKey($user);

        $response = $this->reset(['key' => $key, 'password' => 'Nouveau456?']);
        $this->assertEquals(204, $response->getStatusCode());

        $this->em->clear();
        $user = $this->em->find(User::class, $user->getId());
        $this->assertTrue(
            $this->container->get(UserPasswordHasherInterface::class)->isPasswordValid($user, 'Nouveau456?'),
        );
        $this->assertNull($this->findResetKey($user));
        $this->assertSame([], $this->em->getRepository(UserSession::class)->findBy(['user' => $user->getId()]));
        $log = $this->em->getRepository(ActionLog::class)->findOneBy([
            'resource' => ApiPasswordResetService::LOG_RESOURCE,
            'resourceId' => (string) $user->getId(),
        ]);
        $this->assertSame(
            [$user->getId(), 'my_account', 'update'],
            [$log?->getUser()?->getId(), $log?->getModule(), $log?->getAction()],
        );

        $this->assertProblem($this->reset(['key' => $key, 'password' => 'Encore789!']), 404);
    }

    /**
     * Clé inconnue ou expirée : 404 ; mot de passe faible : une violation par règle manquante
     * @return void
     */
    public function testResetErrors(): void
    {
        $this->assertProblem($this->reset(['key' => 'inconnue', 'password' => 'Nouveau456?']), 404);

        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $key = $this->container->get(UserDataService::class)->generateResetPasswordKey($user);
        $content = $this->assertProblem($this->reset(['key' => $key, 'password' => 'court']), 422);
        $this->assertSame(
            ['password', 'password', 'password', 'password'],
            array_column($content['violations'], 'propertyPath'),
        );
        $content = $this->assertProblem($this->reset(['password' => 'Nouveau456?']), 422);
        $this->assertSame(['key'], array_column($content['violations'], 'propertyPath'));

        $this->em
            ->createQuery('UPDATE ' . UserData::class . ' d SET d.updateAt = :date WHERE d.id = :id')
            ->execute(['date' => new \DateTimeImmutable('-1 day'), 'id' => $this->findResetKey($user)?->getId()]);
        $this->assertProblem($this->reset(['key' => $key, 'password' => 'Nouveau456?']), 404);
    }

    /**
     * Dix tentatives par IP puis 429
     * @return void
     */
    public function testResetRateLimit(): void
    {
        $ip = self::getFaker()->unique()->ipv4();
        for ($i = 0; $i < 10; $i++) {
            $this->assertProblem($this->reset(['key' => 'inconnue', 'password' => 'Nouveau456?'], $ip), 404);
        }
        $response = $this->reset(['key' => 'inconnue', 'password' => 'Nouveau456?'], $ip);
        $this->assertProblem($response, 429);
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
    }

    /**
     * POST /password_reset_requests sans token, depuis une IP tirée au hasard par défaut
     * @param array $body
     * @param string|null $ip
     * @return Response
     */
    private function request(array $body, ?string $ip = null): Response
    {
        return $this->requestV2(
            'POST',
            '/password_reset_requests',
            self::HEADER_NONE,
            $body,
            headers: ['REMOTE_ADDR' => $ip ?? self::getFaker()->unique()->ipv4()],
        );
    }

    /**
     * POST /password_resets sans token, depuis une IP tirée au hasard par défaut
     * @param array $body
     * @param string|null $ip
     * @return Response
     */
    private function reset(array $body, ?string $ip = null): Response
    {
        return $this->requestV2(
            'POST',
            '/password_resets',
            self::HEADER_NONE,
            $body,
            headers: ['REMOTE_ADDR' => $ip ?? self::getFaker()->unique()->ipv4()],
        );
    }

    /**
     * @param User $user
     * @return UserData|null
     */
    private function findResetKey(User $user): ?UserData
    {
        return $this->em
            ->getRepository(UserData::class)
            ->findOneBy(['user' => $user->getId(), 'key' => UserDataKey::RESET_PASSWORD->value]);
    }
}
