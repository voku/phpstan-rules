<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Each declaration of the class is a using class.
 */
trait ClassDeclaredTwice
{
    // no error: only one declaration compares it with a number
    public function onlyInOne(): array
    {
        return [
            $this->year() == 'foo',
            $this->day() == 'foo',
        ];
    }

    // error
    public function inBoth(): bool
    {
        return $this->month() == 'foo';
    }

    private function month(): int
    {
        return (int) \date('m');
    }
}

if (\PHP_VERSION_ID >= 80000) {
    final class ClassDeclaredTwiceUser
    {
        use ClassDeclaredTwice;

        private function year(): int
        {
            return (int) \date('Y');
        }

        private function day(): string
        {
            return \date('d');
        }
    }
} else {
    final class ClassDeclaredTwiceUser
    {
        use ClassDeclaredTwice;

        private function year(): string
        {
            return \date('Y');
        }

        private function day(): int
        {
            return (int) \date('d');
        }
    }
}
