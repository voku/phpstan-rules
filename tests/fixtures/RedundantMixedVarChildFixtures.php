<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class RedundantMixedVarChildFixtures extends RedundantMixedVarFixtures
{
    public mixed $extra = null;
}
