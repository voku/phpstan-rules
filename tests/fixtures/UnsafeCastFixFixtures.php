<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * The property has a native type, but this is not what these reads return at runtime.
 */
final class UnsafeCastFixFixtures
{
    public function propertyBehindMagicGet(MagicGetEntity $entity): int
    {
        return (int) $entity->views;
    }

    /**
     * @param MagicGetPublicEntity $entity
     */
    public function propertyReadableOnlyByPhpDoc(MagicGetEntity $entity): int
    {
        return (int) $entity->views;
    }

    public function receiverThatMayBeUndefined(bool $flag, MagicGetPublicEntity $entity): int
    {
        if ($flag) {
            $row = $entity;
        }

        return (int) $row->views;
    }

    /**
     * @return list<int>
     */
    public function undefinedVariableIsHandedOn(bool $flag, bool $other, MagicGetPublicEntity $entity): array
    {
        if ($flag) {
            $row = $entity;
            $rows = [$entity];
        }

        return [
            (int) $rows[0]->views,
            (int) (@$row)->views,
            (int) ($copy = $row)->views,
            (int) ($other ? $row : $entity)->views,
            (int) ($other ? $entity : $row)->views,
            (int) ($entity->next ?? $row)->views,
            (int) ($entity->optional ?: $row)->views,
            (int) ($entity->optional ??= $row)->views,
            (int) (static fn () => $row)()->views,
            (int) (static function () use ($row) { return $row; })()->views,
            (int) ($copy = &$row)->views,
        ];
    }

    public function propertyOfNull(?MagicGetPublicEntity $entity): int
    {
        return (int) $entity->next->views;
    }

    /**
     * @param MagicGetPublicEntity $entity
     */
    public function propertyOfNullDespitePhpDoc(?MagicGetPublicEntity $entity): int
    {
        return (int) $entity->next->views;
    }

    /**
     * Reading a property of `false` returns null, too.
     *
     * @param list<MagicGetPublicEntity> $entities
     */
    public function propertyOfFalse(array $entities): int
    {
        $found = false;
        foreach ($entities as $entity) {
            if ($entity->views > 0) {
                $found = new MagicGetPublicEntity();
            }
        }

        return (int) $found->next->views;
    }

    public function offsetOfFalse(bool $flag): int
    {
        $rows = false;
        if ($flag) {
            $rows = ['first' => new MagicGetPublicEntity()];
        }

        return (int) $rows['first']->views;
    }

    public function offsetOfNull(bool $flag): int
    {
        $rows = null;
        if ($flag) {
            $rows = ['first' => new MagicGetPublicEntity()];
        }

        return (int) $rows['first']->views;
    }

    /**
     * PHPStan takes these conditions for constant and ignores the other branch, but `$parent` may be null.
     *
     * @return list<int>
     */
    public function branchThatPhpStanIgnores(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity, bool $flag): array
    {
        return [
            (int) ($parent->next ?: $entity->optional)->views,
            (int) ($parent->next ?: false)->views,
            (int) ($parent->next ? $entity : $entity->optional)->views,
            (int) (!$parent->next ? $entity->optional : $entity)->views,
            (int) ($parent->next === null ? $entity->optional : $entity)->views,
            (int) ($parent->next instanceof MagicGetPublicEntity ? $entity : null)->views,
            (int) ($flag && !$parent->next ? $entity->optional : $entity)->views,
            (int) (($flag ? $parent->next : $entity) ?: $entity->optional)->views,
        ];
    }

    /**
     * PHPStan takes `$row` for defined behind the first condition.
     */
    public function undefinedInANestedBranch(bool $flag, int $number, MagicGetPublicEntity $entity, MagicGetPublicEntity $other): int
    {
        if ($flag) {
            $row = $entity;
        }

        return (int) ($row === $other ? ($number > 1 ? $entity : $row) : $entity)->views;
    }
}
