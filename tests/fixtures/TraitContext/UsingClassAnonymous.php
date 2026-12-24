<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

return new class {
    use UsingClassTrait;

    private const TYPE = 3;

    private const VERSION = 2;
};
