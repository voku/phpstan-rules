<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class HasIntegerViews implements HasAnyViews
{
    public int $views = 1;
}
