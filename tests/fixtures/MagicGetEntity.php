<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * Outside of this class `$entity->views` is answered by `__get()`, whose value has another type than the
 * property.
 */
class MagicGetEntity
{
    protected int $views = 0;

    /**
     * @var array<string, string>
     */
    private array $row = ['views' => '17'];

    public function __get(string $name): ?string
    {
        return $this->row[$name] ?? null;
    }

    public function ownViews(): int
    {
        return (int) $this->views;
    }
}
