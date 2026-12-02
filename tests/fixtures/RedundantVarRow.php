<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class RedundantVarRow
{
    /**
     * @var positive-int
     */
    public int $id = 1;

    /**
     * @var int<0, 2>
     */
    public int $status = 0;
}
