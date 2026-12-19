<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Clés d'options des tests du registre
 */

namespace App\Tests\Service\Admin\Option;

enum TestOptionKey: string
{
    case A = 'a';

    case B = 'b';

    case C = 'c';
}
