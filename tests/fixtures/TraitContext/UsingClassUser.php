<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class UsingClassUser
{
    use UsingClassTrait;

    private const TYPE = 1;

    private const VERSION = 2;
}
