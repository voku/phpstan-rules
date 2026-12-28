# Changelog

### unreleased
- add the opt-in rule `ComplexConditionRule` (`voku.complexCondition`): it reports conditions with more than 3 logical operators, e.g. `if ($a && $b && ($c || $d) && $e)`; the README shows how to change the limit

### 3.10.2 (2026-12-24)
- say that a loose comparison with an array shape is "always true" or "always false" only if that is so for every value. Update baselines and `ignoreErrors` entries that have one of the old texts, and remove `@phpstan-ignore` comments for messages that are gone
  - a shape that can be empty, e.g. `array{a?: string}`, has the same messages as `array<string, string>` now: "Condition between false and array{a?: string} are falsy, please do not mix types." replaces "Condition between array{a?: string} and false is always false, because only empty arrays are loosely equal to false. ..."; the same for `true` and `null`, and `switch ($shape)` with `case 1 != 1` has no message about it
  - a shape that is known to be non-empty, e.g. `array{a?: string, b?: int}` after `if ($shape === []) { return; }`, is always equal to `true`; before it was "always false"
  - two arrays that can be equal, e.g. `$x == ['a' => 'x']` for `array{a: string} $x`, are no longer reported with "... is always false, please do not mix types." (or "always true" for `!=`), and neither are an array and a `callable`. This message stays if one side is always empty and the other one never, e.g. `$x == []`. PHPStan reports most shapes that are never equal itself from level 4 (`equal.alwaysFalse`), but not a shape and e.g. a `list<string>`
  - a trait has such an "always" message only if it is true in every using class. That can also add one, e.g. for `$this->x == true` if the shape is non-empty in every class, but has only optional keys in one of them

### 3.10.1 (2026-12-24)
- describe how `switch` and `match` really compare an arm with the subject: an operator in the arm does not change that. Some texts are new, so update baselines and `ignoreErrors` entries that have an old one
  - `switch ($items)` with `case null` or `case false`: "Use a function e.g. `count($foo) === 0` instead of `$foo == null`." (or `$foo == false`) replaces "Use a function e.g. `count($foo) > 0` instead of `$foo`.", because an empty array matches
  - `switch ($items)` with `case !$flag`: "Use a function e.g. `count($foo) > 0` instead of `$foo`." replaces "Use a function e.g. `count($foo) === 0` instead of `!$foo`.", because the arm is negated and not the array
  - in a trait, `switch ($items)` with `case self::FLAG` now has two messages if the constant is true in one using class and false in another; a `@phpstan-ignore` comment then needs the identifier twice
  - an arm with `!=`, e.g. `match (false) { $a != 'x' => ... }`, is no longer called a double negative condition
  - `match (['foo']) { 1 == 1 => ... }` no longer gets a message about loosely equal arrays, and `switch (['foo'])` with `case 1 != 1` now says "always false" instead of "always true"
  - new findings: an arm like `$a ?? 'x'` is now compared with an object subject, as it was already the case for `$a ??= 'x'`, e.g. "Do not compare objects directly, ..." or, for `classesNotInIfConditions`, "Use a method to check the condition ..."
- do not report two constants in a trait as the same if they differ only in bytes that are not valid UTF-8, e.g. `self::LETTER === "\xE9"` with `"\xE9"` in one using class and `"\xE8"` in another one

### 3.10.0 (2026-12-24)
- do not report an array that `match` or `switch` compares with an arm as if it was used as a truth value, e.g. `match ($items) { [] => ... }`; `switch` keeps the hint for an arm of type `bool` or `null`, because `$items == true` checks the truth value
- do not report `??` and `??=` as comparisons any more, e.g. "Coalesce: Do not compare objects directly" for `$this->logger ??= new Logger()` or "Do not compare boolean and string." for `$options['debug'] ?? 'default'`; `@phpstan-ignore` comments and baseline entries for these messages have to be removed
  - an arm of `switch` or `match` is still compared with the subject, e.g. `case $a ?? 'x':`
  - the message was wrong for `"\0" === $key[0] ?? ''`, too, but this code means `("\0" === $key[0]) ?? ''`; PHPStan reports such a left side from level 4
- do not offer the scalar cast autofix in more expressions that may read `null` although PHPStan does not say so: the right side of `??` and `??=`, a directly called choice between closures, a branch that has only a part of an intersection type, `?->` on a value that is only according to PHPDoc not `null`, and an array literal that is read directly
- report a finding of the ternary, `match`, `switch`, boolean and basic `if` / `elseif` rules in a trait only once, and only if every using class has a finding of this kind, as it was already the case for binary and assignment operators
  - the finding now belongs to the file of the trait: **regenerate your baseline** if it has such findings, and use the path of the trait instead of the using class in `ignoreErrors`; a `@phpstan-ignore` comment in the trait needs the identifier once per message
  - findings are no longer lost if the messages of the using classes differ only in their types, or if one using class cannot reach the code because of `$this instanceof Foo`; if the types differ, the tip of the message names a using class; only the advice about double negative conditions, which names a cast, still has to be the same everywhere
  - two compared constants, e.g. `self::TYPE === 1`, have to be the same in every using class, or a message that names their values is not reported
  - if you register single rules without `rules.neon`, replace your entry of `TraitContextComparisonCollector` with the one from there (its arguments changed), and add the one of `TraitContextComparisonRule`; `TraitContextAssignOpCollector` is no longer used and deprecated
  - for own rules that use the helper: `IfConditionHelper::processNestedObjectComparisons()` is now `nestedObjectComparisons()` and returns the findings of each comparison
- fix the internal error "File ... does not exist" in `TraitContextComparisonRule` if PHPStan reuses its result cache after the project was moved to another directory

### 3.9.0 (2026-12-23)
- do not offer the array-truthiness, scalar cast and inline `@var` autofixes inside a trait or when only PHPDoc proves the type, because `--fix` could turn working code into a `TypeError`; the findings themselves are still reported
- do not offer the array-truthiness autofix for `$_SESSION` and `$http_response_header`, and the scalar cast autofix for a property that `__get()` may answer for or that is read from an undefined variable, from a property of `null`, `false` or anything else that is not an object, from an offset of anything that is neither an array nor an `ArrayAccess` object, or from a directly called `function () { ... }` without a return type
- do not offer the scalar cast autofix behind a ternary or `match` if PHPStan ignores a branch that may be `null`, e.g. `(int) ($user->address ?: $fallback)->zip` with `?User $user` and `?Address $fallback`
- do not report PHP 8.5 pipes (`$value |> $callable`) and `and` / `or` / `xor` as comparisons
- follow PHPStan's `reportAlwaysTrueInLastCondition` for every message that states that a last `elseif`, a comparison that is the last condition in the last arm of a `match` or that stands in an `if` before a final `throw` is always true, e.g. "Insane comparison between X and X" or "Non-empty array is never empty.": they are no longer reported by default; the README lists the messages
- `NoLossyFloatToIntRule`: allow constant whole numbers that fit into an int, e.g. `(int) 1e6`, and rounding in a pipe, e.g. `$price |> round(...) |> intval(...)`
- test against PHPStan 2.4.1, PHP 8.5 and (without blocking) PHP 8.6
- document all autofixes and their limits, the trait behaviour and `voku.classesForCheckStringToIntCast`

### 3.8.1 (2026-12-03)
- keep agent tooling (`.agent-loop/`, `.claude/`, `AGENTS.md`, `CLAUDE.md`), the `Makefile` and `tools/` out of the dist archive

### 3.8.0 (2026-12-02)
- add opt-in `NoRedundantScalarCastOnTypedPropertyRule` (autofix) and `NoLossyFloatToIntRule`
- add opt-in `InlineVarWrongDelimiterRule` (autofix), `NoRedundantInlineVarOnTypedPropertyRule` (autofix) and `EmptyWithBooleanExpressionRule`
- test against PHPStan 2.3.7 on PHP 8.4 and expect the `match` / `switch` findings that PHPStan >= 2.3.6 adds for loose comparisons it folds to a constant
- keep documented `non-empty-array` truthiness conditions advisory and prevent unsafe `count()` autofixes in `if` and `elseif`
- initialize nullable typed properties where uninitialized
- support PHPStan 2.3.5 auto-fix for proven array-variable truthiness in `if` / `elseif`, preserving old diagnostics on PHPStan 2.1.56
- pin the PHPStan 2.3.5 fixer test on PHP 8.4 and retain the PHP 7.4 / PHPStan 2.1.56 regression job
- raise the supported PHPStan floor to 2.1.56 and exercise that exact lower bound in CI
- restore clean self-analysis for the comparison policy, make PHPStan analysis blocking in CI, and propagate duplicate-native suppression through ternary, match, switch and boolean condition rules
- propagate `checkYodaConditions` to ternary, match and switch rules, and fix definite array/non-array checks in binary and assignment operators
- add opt-in `InArrayLooseComparisonRule` for PHP 7/8 loose-comparison surprises in `in_array()` and `array_search()`
- add `voku.reportDuplicateNativeComparisons` to suppress proven PHPStan-native comparison overlap while preserving extension-specific advice and PHPStan last-condition/PHPDoc-certainty behavior
- defer trait-body comparison diagnostics across using-class contexts to avoid per-use duplicates and suppress context-specific false positives

### 3.7.0 (2026-04-28)
- detect disguised constant ternary conditions and dedupe duplicate diagnostics
- allow enum `$this` in `match` expressions without direct-object-comparison errors
- report missed loose constant-array comparisons in `IfConditionRule`

### 3.6.0 (2025-01-05)
- support for phpstan 2.x

### 3.5.0 (2024-08-30)
- check more mix types e.g. integer-range in `==` and `!=` conditions

### 3.4.0 (2024-07-20)
- add check for mix types e.g. integer-range in `==` and `!=` conditions

### 3.3.1 (2024-07-17)
- add check for `switch-case` and `match` conditions v2

### 3.3.0 (2024-07-16)
- add check for `switch-case` and `match` conditions
- changed the error message for "Insane comparison ..."

### 3.2.0 (2023-06-09)
- add check for `array ==(=) bool` conditions

### 3.1.12 (2023-03-21)
- do not report possible insane comparison between e.g. 'NULL' and 'NULL'|int|null

### 3.1.11 (2023-01-18)
- allow "Yoda"-conditions for more cases

### 3.1.10 (2023-01-18)
- allow "Yoda"-conditions for concat

### 3.1.9 (2023-01-18)
- allow "Yoda"-conditions for "Ternary"-conditions

### 3.1.8 (2023-01-18)
- "rules.neon" -> add missing config

### 3.1.7 (2023-01-17)
- "rules.neon" -> fix typo only

### 3.1.6 (2023-01-17)
- add check for "assignments" 
- add check for "Yoda conditions"

### 3.1.5 (2022-11-21)
- fix for PhpStan >= 1.9.x (v2)

### 3.1.4 (2022-11-21)
- fix for PhpStan >= 1.9.x

### 3.1.3 (2022-09-05)
- "Do not compare objects directly" -> but allow compare with interfaces / extends v2

### 3.1.2 (2022-09-05)
- "Do not compare objects directly" -> but allow compare with interfaces

### 3.1.1 (2022-08-31)
- fix for "double negative integer conditions"

### 3.1.0 (2022-08-31)
- check array vs. non-array usage 
- add new error message: "Do not cast objects magically, please use `__toString` here ..."

### 3.0.0 (2022-07-29)
- check more insane comparisons e.g. `false && true`
- add "ExtendedBinaryOpRule": This rule will check "+", "*", "/", "-", ... (operators) and "." (concatenation) for compatible types.

### 2.0.0 (2022-07-22)
- add a prefix for the error messages
- check for more non-typical "if"-conditions

### 1.10.0 (2022-07-21)
- check possible insane comparisons. e.g. `0 == '0foo'`, the behavior was changed in PHP 8, https://3v4l.org/BJ6b8

### 1.9.0 (2022-07-20)
- PHP8: check empty string checks on 0 values: https://3v4l.org/lBFHI

### 1.8.2 (2022-07-18)
- fix for `count($a) === 0` instead of something like `if (!$a)`

### 1.8.1 (2022-07-18)
- use `count($a) === 0` instead of something like `elseif (!$a)`

### 1.8.0 (2022-07-18)
- use `count($a) === 0` instead of something like `if (!$a)`

### 1.7.0 (2022-07-07)
- use `count($a) > 0` instead of something like `if ($a)`
- check non-empty array is never empty

### 1.6.3 (2022-05-11)
- do not compare objects with another type: fix false-positive errors

### 1.6.2 (2022-05-11)
- do not compare objects with another type: allow AND && OR conditions

### 1.6.1 (2022-05-11)
- do not compare objects with another type: allow NULL and BOOLEAN checks

### 1.6.0 (2022-05-11)
- check more conditions (left <-> right) | thanks @Slamdunk
- check DateTime/DateTimeImmutable conditions | thanks @Slamdunk

### 1.5.2 (2022-05-09)
- do not compare objects with another type: allow UnionType with the same ObjectType and NULL

### 1.5.1 (2022-05-09)
- do not compare objects with another type: allow NULL checks

### 1.5.0 (2022-05-09)
- inspect all binary operations regardless within or without if/else statement | thanks @Slamdunk
- do not compare objects with another type: allow $this object type comparison | thanks @Slamdunk
- do not compare objects with another type: allow object strict comparison for ENUM types | thanks @Slamdunk

### 1.4.0 (2022-04-13)
- fix ternary checks
- re-add the "Non-empty string is always non-empty." check
- add tests and ci config

### 1.3.0 (2022-04-11)
- add checks for boolean <> string conditions
- add checks for non-nullable object conditions
- use the same checks for "left <-> right" and "right <-> left" 

### 1.2.1 (2022-04-06)
- add check for boolean <> integer conditions

### 1.2.0 (2022-02-23)
- add check for call method on NULL before level 8

### 1.1.0 (2022-02-17)
- check also for "Non-empty string is always empty."

### 1.0.0 (2022-02-17)
- Initial release with checks for "conditions"
