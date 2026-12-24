<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class EveryRuleNullableConsumer
{
    use EveryRuleTrait;

    private array $items = [];

    private ?int $number = null;

    private \stdClass $object;

    public function __construct(\stdClass $object)
    {
        $this->object = $object;
    }
}
