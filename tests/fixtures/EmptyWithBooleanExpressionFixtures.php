<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\Fixtures\EmptyWithBooleanExpression;

function emptyChecks(?string $a, ?string $b): bool
{
    if (empty($a && $b)) { // ERROR
        return true;
    }

    if (empty($a || $b)) { // ERROR
        return true;
    }

    return empty($a) && empty($b);
}
