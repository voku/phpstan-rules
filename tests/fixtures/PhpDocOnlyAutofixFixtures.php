<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * Only PHPDoc says that these values are arrays, or that the receiver is a RedundantVarRow. At runtime
 * they may be anything (null, a stdClass row, ...), so a fix that relies on the type is not safe.
 */
final class PhpDocOnlyAutofixFixtures
{
    /**
     * @var array<int, string>
     */
    private $items = [];

    /**
     * @param array<int, string> $filter
     */
    public function ifOnPhpDocParameter($filter): string
    {
        if ($filter) {
            return 'filtered';
        }

        return 'all';
    }

    public function ifOnPhpDocProperty(): bool
    {
        $items = $this->items;
        if (!$items) {
            return false;
        }

        return true;
    }

    /**
     * @param array<int, string> $filter
     */
    public function elseIfOnPhpDocParameter(bool $gate, $filter): string
    {
        if ($gate) {
            return 'gate';
        } elseif ($filter) {
            return 'filtered';
        }

        return 'all';
    }

    /**
     * @param RedundantVarRow $row
     */
    public function castOnPhpDocReceiver($row): int
    {
        return (int) $row->id;
    }

    /**
     * @param RedundantVarRow $row
     */
    public function inlineVarOnPhpDocReceiver($row): int
    {
        /** @var positive-int $id */
        $id = $row->id;

        return $id;
    }
}
