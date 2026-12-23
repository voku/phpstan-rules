<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class UnsafeCastFixFixtures80
{
    /**
     * @return list<int>
     */
    public function undefinedVariableIsHandedOn(bool $flag, bool $other, MagicGetPublicEntity $entity): array
    {
        if ($flag) {
            $row = $entity;
        }

        return [
            (int) $row?->next->views,
            (int) $row?->next->same()->views,
            (int) $row?->same()->views,
            (int) (match ($other) { true => $row, false => $entity })->views,
        ];
    }

    private MagicGetPublicEntity|false $current = false;

    public function find(bool $flag): MagicGetPublicEntity|false
    {
        return $flag ? new MagicGetPublicEntity() : false;
    }

    /**
     * @return list<int>
     */
    public function propertyOfSomethingElseThanAnObject(bool $flag, MagicGetPublicEntity|string $entityOrId): array
    {
        $entity = $this->find($flag);

        return [
            (int) $this->find($flag)->next->views,
            (int) $entity->next->views,
            (int) $this->current->next->views,
            (int) $this->find($flag)?->next->views,
            (int) $entityOrId->next->views,
        ];
    }

    /**
     * PHPStan takes this condition for constant and ignores the other arm, but `$parent` may be null.
     */
    public function armThatPhpStanIgnores(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): int
    {
        return (int) (match ($parent->next !== null) { true => $entity, false => $entity->optional })->views;
    }

    /**
     * No branch can be null here.
     *
     * @return list<int>
     */
    public function safeBranches(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity, bool $flag): array
    {
        return [
            (int) ($parent->next ?: $entity)->views,
            (int) ($entity->optional ?: $entity)->views,
            (int) ($entity->optional ?: $entity->next->optional ?: $entity)->views,
            (int) (($entity->optional ?? $entity->next->optional) ?: $entity)->views,
            (int) ($parent !== null ? $parent : $entity)->views,
            (int) ($parent->next ? $entity : new MagicGetPublicEntity())->views,
            (int) ($parent->next ? new MagicGetPublicEntity() : $entity)->views,
            (int) ($parent ?: throw new \LogicException())->views,
            (int) (match ($flag) { true => $entity, false => $entity->next })->views,
            (int) (match (true) { $parent !== null => $parent, default => $entity })->views,
        ];
    }
}
