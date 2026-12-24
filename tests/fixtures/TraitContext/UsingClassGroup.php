<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class UsingClassGroup implements \Countable
{
    use UsingClassTrait;

    private const TYPE = 2;

    private const VERSION = 2;

    /**
     * @return array<int, UsingClassUser>
     */
    public function members(): array
    {
        return [];
    }

    public function count(): int
    {
        return 0;
    }
}
