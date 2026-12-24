<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des validateurs des entrées d'un compte : longueur du login, du prénom et du nom
 */

namespace App\Api\V2\Validator\Admin\System\User;

use App\Api\V2\Input\Admin\System\Account\UpdateAccountInput;
use App\Api\V2\Input\Admin\System\User\CreateUserInput;
use App\Api\V2\Input\Admin\System\User\UpdateUserInput;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use function Symfony\Component\Translation\t;

abstract class AbstractUserInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale du login, du prénom et du nom
     * @var int
     */
    protected const int NAME_MAX_LENGTH = 100;

    /**
     * Une violation par champ trop long parmi le login, le prénom et le nom
     * @param CreateUserInput|UpdateUserInput|UpdateAccountInput $input
     * @return void
     */
    protected function validateNameLengths(CreateUserInput|UpdateUserInput|UpdateAccountInput $input): void
    {
        foreach (
            ['login' => $input->login, 'firstname' => $input->firstname, 'lastname' => $input->lastname]
            as $field => $value
        ) {
            if (mb_strlen(trim((string) $value)) > self::NAME_MAX_LENGTH) {
                $this->addViolation(t('user.error.length', ['{max}' => self::NAME_MAX_LENGTH], 'user'), $field);
            }
        }
    }
}
