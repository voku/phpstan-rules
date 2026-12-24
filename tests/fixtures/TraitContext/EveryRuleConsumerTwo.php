<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class EveryRuleConsumerTwo
{
    use EveryRuleTrait;

    private array $items = [];

    private int $number = 2;

    private \stdClass $object;

    public function __construct(\stdClass $object)
    {
        $this->object = $object;
    }
}
