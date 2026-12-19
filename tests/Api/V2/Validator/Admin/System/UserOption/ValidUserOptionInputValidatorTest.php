<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Test du validateur de la valeur d'une option de l'utilisateur
 */

namespace App\Tests\Api\V2\Validator\Admin\System\UserOption;

use App\Api\V2\Input\Admin\System\UserOption\UpdateUserOptionInput;
use App\Api\V2\Resource\Admin\System\UserOption\AdminUserOption;
use App\Api\V2\Validator\Admin\System\UserOption\ValidUserOptionInput;
use App\Api\V2\Validator\Admin\System\UserOption\ValidUserOptionInputValidator;
use App\Service\Api\Admin\System\UserOption\ApiAdminUserOptionService;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\Validation;

class ValidUserOptionInputValidatorTest extends KernelTestCase
{
    /**
     * Options et valeurs, avec le nombre de violations attendu
     * @return array<string, array{0: string, 1: bool|string|null, 2: int}>
     */
    public static function provideValues(): array
    {
        return [
            'valeur de la liste' => ['admin_theme', 'natheo_atelier', 0],
            'valeur hors liste' => ['admin_theme', 'inconnu', 1],
            'valeur absente' => ['admin_theme', null, 1],
            'booléen pour une liste' => ['admin_theme', true, 1],
            'option inconnue' => ['inconnue', 'natheo_atelier', 1],
        ];
    }

    /**
     * Refuse une valeur hors liste, absente, d'un autre type ou destinée à une option inconnue
     * @param string $id
     * @param bool|string|null $value
     * @param int $violations
     * @return void
     */
    #[DataProvider('provideValues')]
    public function testValidate(string $id, bool|string|null $value, int $violations): void
    {
        self::bootKernel();
        $service = static::getContainer()->get(ApiAdminUserOptionService::class);

        $previous = new AdminUserOption();
        $previous->id = $id;
        $requestStack = new RequestStack();
        $requestStack->push(new Request(attributes: ['previous_data' => $previous]));

        $validator = Validation::createValidatorBuilder()
            ->setConstraintValidatorFactory(
                new ConstraintValidatorFactory([
                    ValidUserOptionInputValidator::class => new ValidUserOptionInputValidator($service, $requestStack),
                ]),
            )
            ->getValidator();
        $input = new UpdateUserOptionInput();
        $input->value = $value;

        $this->assertCount($violations, $validator->validate($input, new ValidUserOptionInput()));
    }
}
