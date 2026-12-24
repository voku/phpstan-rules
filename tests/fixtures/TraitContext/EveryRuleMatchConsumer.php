<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class EveryRuleMatchConsumer
{
    use EveryRuleMatchTrait;

    private \stdClass $object;

    public function __construct(\stdClass $object)
    {
        $this->object = $object;
    }
}
