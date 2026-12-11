<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test fixture ApiToken : génération du token du front
 */
namespace App\Tests\DataFixtures\Admin\System;

use App\DataFixtures\Admin\System\ApiTokenFixture;
use App\Entity\Admin\System\ApiToken;
use App\Entity\Admin\System\OptionSystem;
use App\Enum\Admin\System\Option\SystemOption;
use App\Tests\AppWebTestCase;
use Doctrine\Common\DataFixtures\ReferenceRepository;
use App\Service\Global\Token\TokenHasher;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Enum\Admin\System\ApiToken\ApiTokenDefault;
use App\Service\Global\Token\TokenGenerator;

class ApiTokenFixtureTest extends AppWebTestCase
{
    /**
     * Le token du front est généré aléatoirement, en écriture, et enregistré dans l'option front_api_token
     * @return void
     */
    public function testLoadFrontToken(): void
    {
        /** @var ApiTokenFixture $fixture */
        $fixture = $this->container->get(ApiTokenFixture::class);
        $fixture->setReferenceRepository(new ReferenceRepository($this->em));
        $fixture->load($this->em);

        $option = $this->em
            ->getRepository(OptionSystem::class)
            ->findOneBy(['key' => SystemOption::FRONT_API_TOKEN->value]);
        $token = $option->getValue();
        $this->assertMatchesRegularExpression(
            sprintf(
                '/^[A-Za-z0-9]{%1$d}(\.[A-Za-z0-9]{%1$d}){%2$d}$/',
                TokenGenerator::SEGMENT_LENGTH,
                TokenGenerator::SEGMENT_COUNT - 1,
            ),
            $token,
        );
        $this->assertNotContains($token, [
            ApiTokenDefault::READ->value,
            ApiTokenDefault::WRITE->value,
            ApiTokenDefault::ADMIN->value,
        ]);

        $apiToken = $this->em->getRepository(ApiToken::class)->findOneBy(['token' => TokenHasher::hash($token)]);
        $this->assertInstanceOf(ApiToken::class, $apiToken);
        $this->assertFalse($apiToken->isDisabled());
        $this->assertContains(ApiTokenRole::WRITE->value, $apiToken->getRoles());
        $this->assertSame(ApiTokenScope::PUBLIC, $apiToken->getScope());
        $this->assertFalse($apiToken->isInternal());

        $internal = $this->em->getRepository(ApiToken::class)->findBy(['internal' => true]);
        $this->assertCount(1, $internal, 'Un seul token interne du back-office');
        $this->assertSame(ApiTokenScope::BACK_OFFICE, $internal[0]->getScope());
        $this->assertNotContains(ApiTokenRole::ADMIN->value, $internal[0]->getRoles());
        $this->assertFalse($internal[0]->isDisabled());
    }
}
