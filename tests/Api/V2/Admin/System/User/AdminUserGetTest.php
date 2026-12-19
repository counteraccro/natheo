<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/users/{id}
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Api\V2\Resource\Admin\System\User\AdminUser;

class AdminUserGetTest extends AdminUserTestCase
{
    /**
     * Compte avec ses droits ; un compte anonymisé se lit, sans adresse email et sans droit
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur(['login' => 'redaction', 'firstname' => 'Hugo', 'lastname' => 'Martin']);

        $response = $this->requestV2('GET', '/admin/users/' . $user->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminUser::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['redaction', 'Hugo', 'Martin', 'contributor', $user->getEmail()],
            [$content['login'], $content['firstname'], $content['lastname'], $content['role'], $content['email']],
        );
        $this->assertTrue($content['permissions']['edit']);
        $this->assertNotNull($response->headers->get('ETag'));

        $anonymous = $this->createUser(['anonymous' => true, 'disabled' => true]);
        $content = $this->decode($this->requestV2('GET', '/admin/users/' . $anonymous->getId(), headers: $headers));
        $this->assertNull($content['email']);
        $this->assertFalse($content['permissions']['edit']);
        $this->assertFalse($content['permissions']['delete']);

        $this->assertProblem($this->requestV2('GET', '/admin/users/999999', headers: $headers), 404);
    }
}
