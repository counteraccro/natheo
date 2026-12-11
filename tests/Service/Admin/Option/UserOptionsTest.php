<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test de la lecture et de l'écriture des options utilisateur
 */

namespace App\Tests\Service\Admin\Option;

use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\Option\UserOptions;
use App\Tests\AppWebTestCase;

class UserOptionsTest extends AppWebTestCase
{
    /**
     * Sans choix de l'utilisateur, la valeur suit l'option système de defaultFrom au moment de la lecture
     * @return void
     */
    public function testDefaultFromSystem(): void
    {
        $user = $this->createUser();
        $options = $this->container->get(UserOptions::class);
        $this->assertSame('natheo_studio', $options->get($user, UserOption::ADMIN_THEME));
        $this->assertSame('email', $options->get($user, UserOption::NAME_DISPLAY));
        $this->assertSame(20, $options->int($user, UserOption::ITEMS_PER_PAGE));

        $this->container->get(SystemOptions::class)->set(SystemOption::ITEMS_PER_PAGE, '50');
        $this->assertSame(50, $options->int($user, UserOption::ITEMS_PER_PAGE));
    }

    /**
     * Le choix de l'utilisateur est enregistré sur sa ligne ; une valeur hors des choix est refusée
     * @return void
     */
    public function testSet(): void
    {
        $user = $this->createUser();
        $options = $this->container->get(UserOptions::class);
        $options->set($user, UserOption::ITEMS_PER_PAGE, '10');
        $options->set($user, UserOption::ITEMS_PER_PAGE, '100');
        $this->assertSame('100', $options->get($user, UserOption::ITEMS_PER_PAGE));
        $this->assertSame('100', $user->getOptionUserByKey('items_per_page')?->getValue());

        $this->expectException(\InvalidArgumentException::class);
        $options->set($user, UserOption::LANGUAGE, 'de');
    }
}
