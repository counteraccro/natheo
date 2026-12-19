<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du UserDataService
 */

namespace App\Tests\Service\Admin\System\User;

use App\Entity\Admin\System\User;
use App\Service\Admin\System\User\UserDataService;
use App\Tests\AppWebTestCase;
use App\Enum\Admin\System\User\UserDataKey;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class UserDataServiceTest extends AppWebTestCase
{
    /**
     * @var UserDataService
     */
    private UserDataService $userDataService;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->userDataService = $this->container->get(UserDataService::class);
    }

    /**
     * Test update et findKeyAndUser
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testUpdate()
    {
        $user = $this->createUser();
        $text = self::getFaker()->text(15);
        $this->userDataService->update(UserDataKey::RESET_PASSWORD->value, $text, $user);
        $userData = $this->userDataService->findKeyAndUser(UserDataKey::RESET_PASSWORD->value, $user);

        $this->assertEquals($text, $userData->getValue());
        $this->assertEquals($text, $user->getUserDataByKey(UserDataKey::RESET_PASSWORD->value)?->getValue());
    }

    /**
     * Test méthode findKeyAndValue()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testFindKeyAndValue(): void
    {
        $user = $this->createUser();
        $text = self::getFaker()->text(15);
        $this->userDataService->update(UserDataKey::RESET_PASSWORD->value, $text, $user);

        $userData = $this->userDataService->findKeyAndValue(UserDataKey::RESET_PASSWORD->value, $text);

        /** @var User $userCheck */
        $this->assertEquals($text, $userData->getValue());
    }
}
