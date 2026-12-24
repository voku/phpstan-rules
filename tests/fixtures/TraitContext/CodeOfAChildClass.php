<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * No using class is \Countable itself, but a child class is.
 */
trait CodeOfAChildClass
{
    // error
    public function countedNames(\stdClass $name): int
    {
        if ($this instanceof \Countable && $name) {
            return $name == 'foo' ? 1 : 2;
        }

        return 0;
    }
}

abstract class CodeOfAChildClassModel
{
    use CodeOfAChildClass;
}

final class CodeOfAChildClassGroup extends CodeOfAChildClassModel implements \Countable
{
    public function count(): int
    {
        return 0;
    }
}
