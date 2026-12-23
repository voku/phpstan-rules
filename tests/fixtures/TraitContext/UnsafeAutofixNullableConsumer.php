<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

final class UnsafeAutofixNullableConsumer
{
    use UnsafeAutofixTrait;

    private ?int $id = null;

    /**
     * @var array<int, string>|null
     */
    private ?array $items = null;
}
