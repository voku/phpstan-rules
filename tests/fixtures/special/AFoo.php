<?php

namespace voku\PHPStan\Rules\Test\fixtures\special;

class AFoo
{
    /** @var ACoalesceInterface|null */
    private $var;

    public function __construct(
        ?ACoalesceInterface $var
    )
    {
        $this->var = $var;
        $this->var ??= new ACoalesceClass();
    }
    
    public function myMethod(): void
    {
        $this->var ??= new ACoalesceClassChild();
    }
}
