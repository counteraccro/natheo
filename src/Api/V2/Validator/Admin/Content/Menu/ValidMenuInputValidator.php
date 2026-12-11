<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Validation des entrées d'écriture d'un menu : nom, type de la position, défaut et désactivation
 */

namespace App\Api\V2\Validator\Admin\Content\Menu;

use App\Api\V2\Input\Admin\Content\Menu\CreateMenuInput;
use App\Api\V2\Input\Admin\Content\Menu\UpdateMenuInput;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidMenuInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale du nom d'un menu
     * @var int
     */
    private const int NAME_MAX_LENGTH = 255;

    public function __construct(private readonly RequestStack $requestStack) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidMenuInput)) {
            throw new UnexpectedTypeException($constraint, ValidMenuInput::class);
        }
        if (!($value instanceof CreateMenuInput) && !($value instanceof UpdateMenuInput)) {
            return;
        }

        if ($value->name !== null) {
            $name = trim($value->name);
            if ($name === '') {
                $this->addViolation(t('menu.error.name_blank', domain: 'menu'), 'name');
            } elseif (mb_strlen($name) > self::NAME_MAX_LENGTH) {
                $this->addViolation(t('menu.error.name_length', ['max' => self::NAME_MAX_LENGTH], 'menu'), 'name');
            }
        }

        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        $previous = $previous instanceof AdminMenu ? $previous : null;
        $position = MenuPosition::tryFromSlug($value->position ?? $previous?->position);
        $type = MenuType::tryFromSlug($value->type ?? $previous?->type);
        if ($position !== null && $type !== null && !in_array($type, $position->getTypes(), true)) {
            $this->addViolation(t('menu.error.type_position', domain: 'menu'), 'type');
        }

        if ($value->defaultMenu === true && $value->disabled === true) {
            $this->addViolation(t('menu.error.switch.default.disabled', domain: 'menu'), 'defaultMenu');
        }
    }
}
