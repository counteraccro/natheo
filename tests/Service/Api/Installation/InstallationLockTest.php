<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichier de l'installation en cours et jeton du worker
 */

namespace App\Tests\Service\Api\Installation;

use App\Enum\Installation\InstallationStep;
use App\Service\Api\Installation\InstallationLock;
use App\Service\Api\Installation\InstallationWorkerToken;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Filesystem\Filesystem;

class InstallationLockTest extends TestCase
{
    private string $directory;

    private InstallationLock $lock;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/' . uniqid('natheo_lock_', true);
        $this->lock = new InstallationLock($this->directory . '/installation.lock');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    /**
     * Un seul jeton par installation, gardé sous forme d'empreinte
     * @return void
     */
    public function testToken(): void
    {
        $this->assertFalse($this->lock->accepts(''));
        $this->assertFalse($this->lock->accepts(null));

        $token = (string) $this->lock->create();
        $this->assertNotSame('', $token);
        $this->assertNull($this->lock->create());
        $this->assertTrue($this->lock->accepts($token));
        $this->assertFalse($this->lock->accepts($token . 'x'));
        $this->assertFalse($this->lock->accepts(null));
        $this->assertStringNotContainsString(
            $token,
            (string) file_get_contents($this->directory . '/installation.lock'),
        );

        $this->lock->delete();
        $this->assertFalse($this->lock->exists());
        $this->assertFalse($this->lock->accepts($token));
    }

    /**
     * Étapes terminées gardées pour la même base, oubliées pour une autre ou pour une base vide
     * @return void
     */
    public function testSteps(): void
    {
        $this->lock->create();
        $this->assertFalse($this->lock->isDone(InstallationStep::CONFIGURATION));
        $this->lock->configure('a', true);
        $this->lock->complete(InstallationStep::SCHEMA);
        $this->assertTrue($this->lock->usesDatabase('a'));

        $this->lock->configure('a', false);
        $this->assertTrue($this->lock->isDone(InstallationStep::SCHEMA));

        $this->lock->configure('a', true);
        $this->assertTrue($this->lock->isDone(InstallationStep::CONFIGURATION));
        $this->assertFalse($this->lock->isDone(InstallationStep::SCHEMA));

        $this->lock->complete(InstallationStep::SCHEMA);
        $this->lock->configure('b', false);
        $this->assertTrue($this->lock->isDone(InstallationStep::CONFIGURATION));
        $this->assertFalse($this->lock->isDone(InstallationStep::SCHEMA));
    }

    /**
     * Une seule étape à la fois, libérée même après une erreur
     * @return void
     */
    public function testExclusively(): void
    {
        $this->lock->create();
        $nested = null;
        $first = $this->lock->exclusively(function () use (&$nested): void {
            $nested = $this->lock->exclusively(fn() => $this->fail('Deux étapes en même temps'));
        });
        $this->assertTrue($first);
        $this->assertFalse($nested);

        try {
            $this->lock->exclusively(fn() => throw new \RuntimeException());
            $this->fail('Erreur perdue');
        } catch (\RuntimeException) {
            $this->assertTrue($this->lock->exclusively(fn() => null));
        }
    }

    /**
     * Jeton du worker refusé après une heure, modifié ou signé avec un autre secret
     * @return void
     */
    public function testWorkerToken(): void
    {
        $clock = new MockClock('2026-12-18 10:00:00');
        $workerToken = new InstallationWorkerToken('secret', $clock);
        $token = $workerToken->create();

        $this->assertTrue($workerToken->accepts($token));
        $this->assertFalse((new InstallationWorkerToken('autre', $clock))->accepts($token));
        $this->assertFalse($workerToken->accepts('9' . $token));
        $this->assertFalse($workerToken->accepts(null));
        $this->assertFalse($workerToken->accepts(''));

        $clock->modify('+59 minutes');
        $this->assertTrue($workerToken->accepts($token));
        $clock->modify('+2 minutes');
        $this->assertFalse($workerToken->accepts($token));
    }
}
