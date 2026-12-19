<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/users/{id}
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Service\Admin\System\User\Anonymous;

class AdminUserDeleteTest extends AdminUserTestCase
{
    /**
     * Anonymisation selon les options : le compte reste, sans données personnelles, tracé anonymize
     * @return void
     */
    public function testAnonymize(): void
    {
        $this->setDeletion('anonymize');
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur(['login' => 'hugo', 'description' => 'Présentation']);

        $response = $this->requestV2('DELETE', '/admin/users/' . $user->getId(), headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $reloaded = $this->reload((int) $user->getId());
        $this->assertNotNull($reloaded);
        $this->assertTrue($reloaded->isAnonymous());
        $this->assertSame(Anonymous::LOGIN, $reloaded->getLogin());
        $this->assertNull($reloaded->getDescription());
        $this->assertSame([['anonymize', (string) $user->getId(), 'hugo']], $this->logs());

        $this->assertProblem($this->requestV2('DELETE', '/admin/users/' . $user->getId(), headers: $headers), 403);
    }

    /**
     * Suppression selon les options, tracée delete
     * @return void
     */
    public function testDelete(): void
    {
        $this->setDeletion('delete');
        $headers = $this->superAdminHeaders();
        $user = $this->createUserContributeur(['login' => 'hugo']);
        $id = (int) $user->getId();

        $this->assertEquals(204, $this->requestV2('DELETE', '/admin/users/' . $id, headers: $headers)->getStatusCode());
        $this->assertNull($this->reload($id));
        $this->assertSame([['delete', (string) $id, 'hugo']], $this->logs());
    }

    /**
     * Suppression fermée : 409 ; compte qu'on ne gère pas : 403 avant 409
     * @return void
     */
    public function testRefused(): void
    {
        $this->setDeletion(null);
        $headers = $this->superAdminHeaders($me);
        $user = $this->createUserContributeur();

        $this->assertProblem($this->requestV2('DELETE', '/admin/users/' . $user->getId(), headers: $headers), 409);
        $this->assertProblem($this->requestV2('DELETE', '/admin/users/' . $me->getId(), headers: $headers), 403);
        $this->assertNotNull($this->reload((int) $user->getId()));
        $this->assertSame([], $this->logs());

        $content = $this->decode($this->requestV2('GET', '/admin/users/' . $user->getId(), headers: $headers));
        $this->assertFalse($content['permissions']['delete']);
        $this->assertTrue($content['permissions']['edit']);
    }
}
