<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

trait EveryRuleMatchTrait
{
    public function matchArm(): int
    {
        return match (true) {
            $this->object == 'foo' => 1,
            default => 2,
        };
    }
}
