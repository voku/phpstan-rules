<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\Fixtures\RedundantVar;

use voku\PHPStan\Rules\Test\fixtures\RedundantVarRow;

function read(RedundantVarRow $row): int
{
    /** @var positive-int $id */
    $id = $row->id;

    // diagnostic only: the type contains a space, so the single-token autofix pattern does not apply
    /** @var int<0, 2> $status */
    $status = (int)$row->status;

    /** @var 1 $narrowed */
    $narrowed = $row->status;

    /**
     * The id as loaded from the row.
     *
     * @var positive-int $documented
     */
    $documented = $row->id;

    return $id + $status + $narrowed + $documented;
}
