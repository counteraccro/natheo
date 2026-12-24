<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nouvelle valeur d'une option système
 */

namespace App\Api\V2\Input\Admin\System\SystemOption;

use App\Api\V2\Validator\Admin\System\SystemOption\ValidSystemOptionInput;

#[ValidSystemOptionInput]
final class UpdateSystemOptionInput
{
    /**
     * Valeur d'une option non traduisible, booléen pour une option oui / non
     */
    public bool|string|null $value = null;

    /**
     * Textes par langue d'une option traduisible ; une langue absente est vidée
     * @var array<array{locale: string, value: string}>|null
     */
    public ?array $translations = null;
}
