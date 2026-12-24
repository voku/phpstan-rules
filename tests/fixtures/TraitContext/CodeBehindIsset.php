<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * PHPStan also narrows `$this` by a property, a method or a bound object. The magic class still reaches this code.
 */
trait CodeBehindIsset
{
    // no error
    public function property(): bool
    {
        if (!isset($this->owner)) {
            return false;
        }

        return $this->owner == 'admin' && $this->number() == 'foo';
    }

    // no error
    public function notEmptyProperty(): string
    {
        return !empty($this->owner) && $this->number() == 'foo' ? 'yes' : 'no';
    }

    // no error for the comparison, but one for the whole condition
    public function method(): bool
    {
        return \is_callable([$this, 'scope']) && $this->number() == 'foo';
    }

    // no error: the closure belongs to another object, which every using class can reach
    public function boundClosure(CodeBehindIssetDeclared $declared): \Closure
    {
        $number = $this->number();

        return \Closure::bind(function () use ($number): bool {
            return $number == 'foo';
        }, $declared, CodeBehindIssetDeclared::class);
    }

    // error: both compare it with an integer
    public function wrongInBoth(): bool
    {
        if (!isset($this->owner)) {
            return false;
        }

        return $this->year() == 'foo';
    }

    private function year(): int
    {
        return (int) \date('Y');
    }
}

final class CodeBehindIssetDeclared
{
    use CodeBehindIsset;

    public ?\stdClass $owner = null;

    public function scope(): void
    {
    }

    private function number(): int
    {
        return \random_int(0, 100);
    }
}

final class CodeBehindIssetMagic
{
    use CodeBehindIsset;

    public function __isset(string $name): bool
    {
        return $name === 'owner';
    }

    public function __get(string $name): string
    {
        return $name;
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): string
    {
        return $name;
    }

    private function number(): string
    {
        return \uniqid('', true);
    }
}
