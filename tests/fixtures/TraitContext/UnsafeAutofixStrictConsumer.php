<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class UnsafeAutofixStrictConsumer
{
    use UnsafeAutofixTrait;

    private int $id = 1;

    /**
     * @var array<int, string>
     */
    private array $items = [];
}
