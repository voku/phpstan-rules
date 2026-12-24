<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class EveryRuleOtherConsumer
{
    use EveryRuleTrait;

    private bool $items = true;

    private string $number = 'foo';

    private string $object = 'foo';
}
