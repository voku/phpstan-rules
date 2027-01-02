<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\WithoutBleedingEdge;

final class EmptyArrayAndShapeFixtures
{
    /**
     * @param non-empty-array{a?: string, b?: int} $shape
     */
    public function neverEmpty(array $shape): void
    {
        if ([] == $shape) {
            // ...
        }
    }
}
