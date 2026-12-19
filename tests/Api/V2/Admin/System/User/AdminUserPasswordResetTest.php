<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/user_password_resets
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Api\V2\Resource\Admin\System\User\AdminUserPasswordReset;
use App\Enum\Admin\System\User\UserDataKey;

class AdminUserPasswordResetTest extends AdminUserTestCase
{
    /**
     * Email envoyé au compte avec une clé de réinitialisation, tracé reset_password
     * @return void
     */
    public function testReset(): void
    {
        $this->generateDefaultMails();
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur(['login' => 'hugo', 'disabled' => false]);

        $response = $this->requestV2(
            'POST',
            '/admin/user_password_resets',
            body: ['user' => '/api/v2/admin/users/' . $user->getId()],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminUserPasswordReset::class);
        $content = $this->decode($response);
        $this->assertSame([$user->getId(), true], [$content['user'], $content['mailSent']]);
        $this->assertCount(1, $this->getMailerMessages());
        $this->assertNotNull($this->reload((int) $user->getId())->getUserDataValue(UserDataKey::RESET_PASSWORD->value));
        $this->assertSame([['reset_password', (string) $user->getId(), 'hugo']], $this->logs());
    }

    /**
     * Refusé sur un compte désactivé ou qu'on ne gère pas, 404 pour un compte inconnu, 422 sans compte
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->superAdminHeaders($me);
        $disabled = $this->createUserContributeur(['disabled' => true]);
        $founder = $this->createUserFounder();

        foreach ([$disabled, $founder, $me] as $user) {
            $this->assertProblem(
                $this->requestV2(
                    'POST',
                    '/admin/user_password_resets',
                    body: ['user' => '/api/v2/admin/users/' . $user->getId()],
                    headers: $headers,
                ),
                403,
            );
        }
        $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/user_password_resets',
                body: ['user' => '/api/v2/admin/users/999999'],
                headers: $headers,
            ),
            404,
        );
        $this->assertProblem($this->requestV2('POST', '/admin/user_password_resets', body: [], headers: $headers), 422);
        $this->assertCount(0, $this->getMailerMessages());
        $this->assertSame([], $this->logs());
    }
}
