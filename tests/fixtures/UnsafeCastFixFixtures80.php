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
     * The same for a choice between closures, `?->`, `??`, `??=` and an array literal.
     *
     * @return list<int>
     */
    public function ignoredBranchBehindOtherExpressions(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): array
    {
        $found = $parent->next;

        return [
            (int) ($parent->next ? fn () => $entity : fn () => $entity->optional)()->views,
            (int) (match ($parent->next !== null) { true => fn () => $entity, false => fn () => $entity->optional })()->views,
            (int) (is_null($parent->next) ? $other : $entity)?->next->views,
            (int) ((@$parent->next) ?? $entity->optional)->views,
            (int) ($found ??= $entity->optional)->views,
            (int) [$parent->next][0]->views,
            (int) [...[$parent->next]][0]->views,
        ];
    }

    /**
     * `$countable` shares only one part of the type, so it may have no property `next`.
     */
    public function branchWithAPartOfTheType(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity, \Countable $countable): int
    {
        if (!$entity instanceof \Countable) {
            return 0;
        }

        return (int) ($parent->next ? $entity : $countable)->next->views;
    }

    /**
     * The whole expression was checked before, but it may still be null.
     *
     * @return list<int>
     */
    public function ignoredBranchAfterCheck(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): array
    {
        if (($parent->next ?: $other) === null) {
            \error_log('not found');
        }
        if (((@$parent->next) ?? $entity->optional) instanceof \Countable) {
            return [];
        }
        if ((is_null($parent->next) ? $other : $entity)?->next instanceof \Countable) {
            return [];
        }

        return [
            (int) ($parent->next ?: $other)->views,
            (int) ((@$parent->next) ?? $entity->optional)->views,
            (int) (is_null($parent->next) ? $other : $entity)?->next->views,
        ];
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
            (int) ($parent ? fn () => $entity : fn () => throw new \LogicException())()->views,
            (int) (match ($flag) { true => $entity, false => $entity->next })->views,
            (int) (match (true) { $parent !== null => $parent, default => $entity })->views,
            (int) ($flag ? fn () => $entity : fn () => $entity->next)()->views,
            (int) ($parent?->next ?? $entity)->views,
            (int) ($entity->optional ?? $entity)->views,
            (int) ($parent ??= $entity)->views,
            (int) [$entity, $entity->next][0]->views,
        ];
    }

    /**
     * PHPStan knows that `?->` hands null on, or there is no null.
     *
     * @return list<int>
     */
    public function safeNullsafe(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): array
    {
        return [
            (int) ($parent?->optional ?? $entity)->views,
            (int) $entity?->next->views,
            (int) [$parent?->next, $entity][1]->views,
        ];
    }

    /**
     * The whole expression was checked before.
     */
    public function safeAfterCheck(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): int
    {
        if (($entity->optional ?? $other) === null) {
            return 0;
        }

        $next = $parent?->next;
        if ($next === null) {
            return (int) ($entity->optional ?? $other)->views;
        }

        return (int) $parent?->next->views;
    }

    /**
     * PHPStan only knows the result of `is_null()` together with PHPDoc, and the whole expression was checked before.
     *
     * @return list<int>
     */
    public function branchThatOnlyPhpDocIgnores(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity, ?MagicGetPublicEntity $default): array
    {
        /** @var MagicGetPublicEntity $documented */
        $documented = $default;
        if ((is_null($parent->next) ? fn () => $other : fn () => $entity)() === null) {
            \error_log('not found');
        }
        if (((is_null($parent->next) ? $other : $entity) ?? $default) === null) {
            \error_log('not found');
        }
        if ([is_null($parent->next) ? $other : $entity][0] === null) {
            \error_log('not found');
        }

        return [
            (int) (is_null($parent->next) ? fn () => $other : fn () => $entity)()->views,
            (int) ((is_null($parent->next) ? $other : $entity) ?? $default)->views,
            (int) [is_null($parent->next) ? $other : $entity][0]->views,
            (int) (($other ?? $parent->next) ?? $other)->views,
            (int) ($parent->next ?: $documented)->views,
            (int) (($other = $parent->next) ? fn () => $entity : fn () => $other)()->views,
        ];
    }

    private MagicGetPublicEntity $uninitialized;

    /**
     * The left side may be missing, and the whole expression was checked before.
     *
     * @param array<string, MagicGetPublicEntity> $entities
     *
     * @return list<int>
     */
    public function safeAfterCheckOfAMissingValue(bool $flag, array $entities, MagicGetPublicEntity $entity, ?MagicGetPublicEntity $other): array
    {
        if ($flag) {
            $found = $entity;
        }
        $known = ['foo' => $entity, 'bar' => $entity->next];
        $key = (string) \array_key_first($entities);
        if (($this->uninitialized ?? $other) === null || ($known[$key] ?? $other) === null || ($found ?? $other) === null) {
            return [];
        }

        return [
            (int) ($this->uninitialized ?? $other)->views,
            (int) ($known[$key] ?? $other)->views,
            (int) ($found ?? $other)->views,
        ];
    }

    /**
     * PHPStan ignores one of the two methods, but `$parent` may be null.
     *
     * @return list<int>
     */
    public function ignoredMethod(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity, bool $flag): array
    {
        return [
            (int) (is_null($parent->next) ? $this->loadOrNull(...) : $entity->same(...))()->views,
            (int) (match ($parent->next !== null) { true => $entity->same(...), false => $this->loadOrNull(...) })()->views,
            // both methods return an object
            (int) ($flag ? $entity->same(...) : $entity->next->same(...))()->views,
        ];
    }

    private function loadOrNull(): ?MagicGetPublicEntity
    {
        return null;
    }

    /**
     * `$event` has this type only in the branch, and the argument only in the arrow function.
     *
     * @return list<int>
     */
    public function ignoredBranchInABranch(object $event, MagicGetPublicEntity $entity, ?MagicGetPublicEntity $other): array
    {
        return [
            (int) ($event instanceof MagicGetPublicEntity ? (@$event->optional->next) ?? $other : $entity)->views,
            (int) (match (true) { $event instanceof MagicGetPublicEntity => (@$event->optional->next) ?? $other, default => $entity })->views,
            (int) (fn (MagicGetPublicEntity $parent) => (@$parent->optional->next) ?? $other)($entity)->views,
        ];
    }

    /**
     * Only PHPDoc says that there is no null.
     */
    public function documentedAsNotNull(?MagicGetPublicEntity $parent): int
    {
        /** @var MagicGetPublicEntity $parent */
        return (int) $parent?->next->views;
    }

    /**
     * @return ($id is null ? null : MagicGetPublicEntity)
     */
    private function findById(?int $id): ?MagicGetPublicEntity
    {
        return $id === 1 ? new MagicGetPublicEntity() : null;
    }

    /**
     * Only PHPDoc says that findById() returns an object, and only for an integer.
     *
     * @return list<int>
     */
    public function documentedAsNotNullInABranch(?int $id, ?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): array
    {
        return [
            (int) $this->findById(2)?->next->views,
            (int) ($id !== null ? $this->findById($id)?->next : $entity)->views,
            (int) (match (true) { $id !== null => $this->findById($id)?->next, default => $entity })->views,
            (int) (fn (int $id) => $this->findById($id)?->next)(2)->views,
            (int) (($parent = $this->findById(2)) === $entity ? $entity : $parent?->next)->views,
        ];
    }

    /**
     * There is no null, but PHPStan does not know the native type, as for `$other->next`.
     */
    public function checkOfTheParts(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other): int
    {
        if ($parent === null && $other === null) {
            return 0;
        }

        return (int) ($parent ?? $other?->next)->views;
    }

    /**
     * The condition checks the whole branch.
     */
    public function safeCheckInATernary(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): int
    {
        return (int) (($parent ?? $other) !== null ? $parent ?? $other : $entity)->views;
    }

    public function safeCheckBeforeElse(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): int
    {
        return (int) (($parent ?? $other) === null ? $entity : ($parent ?? $other)->next)->views;
    }

    public function safeCheckInAnArm(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): int
    {
        return (int) (match (true) { ($parent ?? $other) !== null => $parent ?? $other, default => $entity })->views;
    }

    public function safeCheckInTheArmBefore(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): int
    {
        return (int) (match (true) { ($parent ?? $other) === null => $entity, default => ($parent ?? $other)->next })->views;
    }

    /**
     * The first arm runs if `$row` is not set, the second one also if only `$flag` is true.
     *
     * @return list<int>
     */
    public function armThatChecksNothing(bool $flag, ?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): array
    {
        if ($entity->views > 1) {
            $row = $entity;
        }

        return [
            (int) (match ($flag) { isset($row) => $row, default => $entity })->views,
            (int) (match (true) { $parent !== null, $flag => $parent->next, default => $entity })->views,
        ];
    }

    /**
     * PHPStan takes `$row` for defined behind every condition that compares it.
     */
    public function undefinedInATernary(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): int
    {
        if ($entity->views > 1) {
            $row = $entity;
        }

        return (int) ($row === $parent ? $row : $entity)->views;
    }

    public function undefinedInElse(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): int
    {
        if ($entity->views > 1) {
            $row = $entity;
        }

        return (int) ($row instanceof \Countable ? $entity : $row)->views;
    }

    public function undefinedInAnArm(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): int
    {
        if ($entity->views > 1) {
            $row = $entity;
        }

        return (int) (match (true) { $row instanceof \Countable => $entity, default => $row })->views;
    }

    public function undefinedInAClosure(?MagicGetPublicEntity $parent, MagicGetPublicEntity $entity): int
    {
        if ($entity->views > 1) {
            $row = $entity;
        }

        return (int) ($row === $parent ? fn () => $row : fn () => $entity)()->views;
    }

    /**
     * PHPStan takes the subject for always true, but `$parent` may be null.
     */
    public function matchThatOnlySeemsTrue(?MagicGetPublicEntity $parent, ?MagicGetPublicEntity $other, MagicGetPublicEntity $entity): int
    {
        return (int) (match ($parent->next !== null) { ($entity->optional ?? $other) !== null => $entity->optional ?? $other, default => $entity })->views;
    }

    public function documentedMethodAsNotNull(): int
    {
        return (int) $this->findById(2)?->same()->views;
    }
}
