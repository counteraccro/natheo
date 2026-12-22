<?php

declare(strict_types=1);
/**
 * Test du trait OrderedQueryTrait
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Tests\Repository\Trait;

use App\Repository\Trait\OrderedQueryTrait;
use App\Tests\AppWebTestCase;

class OrderedQueryTraitTest extends AppWebTestCase
{
    /**
     * Test méthode toSortDirection()
     * @return void
     */
    public function testToSortDirection(): void
    {
        $repository = $this->getRepository();

        $this->assertSame(\SortDirection::Ascending, $repository->callToSortDirection('asc'));
        $this->assertSame(\SortDirection::Ascending, $repository->callToSortDirection('ASC'));
        $this->assertSame(\SortDirection::Descending, $repository->callToSortDirection('desc'));
        $this->assertSame(\SortDirection::Descending, $repository->callToSortDirection(null));
        $this->assertSame(\SortDirection::Descending, $repository->callToSortDirection('DESC; DROP TABLE'));
        $this->assertSame(\SortDirection::Ascending, $repository->callToSortDirection('', \SortDirection::Ascending));
    }

    /**
     * Classe utilisant le trait, avec un accès public à toSortDirection() pour le test
     * @return object
     */
    private function getRepository(): object
    {
        return new class {
            use OrderedQueryTrait;

            public function callToSortDirection(
                ?string $order,
                \SortDirection $default = \SortDirection::Descending,
            ): \SortDirection {
                return $this->toSortDirection($order, $default);
            }
        };
    }
}
