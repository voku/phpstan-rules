<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * PHPStan reports a trait once per using class, but a fix changes the trait for all of them. Every
 * condition below is only redundant for UnsafeAutofixStrictConsumer and must stay as it is, because
 * UnsafeAutofixNullableConsumer needs it.
 */
trait UnsafeAutofixTrait
{
    public function hasItems(): bool
    {
        $items = $this->items;
        if ($items) {
            return true;
        }

        return false;
    }

    public function hasItemsOrGate(bool $gate): bool
    {
        $items = $this->items;
        if ($gate) {
            return true;
        } elseif ($items) {
            return true;
        }

        return false;
    }

    public function idAsInt(): int
    {
        return (int) $this->id;
    }

    public function documentedId(): ?int
    {
        /** @var int $id */
        $id = $this->id;

        return $id;
    }
}
