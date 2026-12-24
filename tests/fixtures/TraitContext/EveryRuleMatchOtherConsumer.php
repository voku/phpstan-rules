<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class EveryRuleMatchOtherConsumer
{
    use EveryRuleMatchTrait;

    private string $object = 'foo';
}
