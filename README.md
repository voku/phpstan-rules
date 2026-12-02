[![Build Status](https://github.com/voku/phpstan-rules/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/voku/phpstan-rules/actions)
[![codecov.io](https://codecov.io/github/voku/phpstan-rules/coverage.svg?branch=master)](https://codecov.io/github/voku/phpstan-rules?branch=master)
[![Latest Stable Version](https://poser.pugx.org/voku/phpstan-rules/v/stable)](https://packagist.org/packages/voku/phpstan-rules)
[![License](https://poser.pugx.org/voku/phpstan-rules/license)](https://packagist.org/packages/voku/phpstan-rules)
[![Donate to this project using Paypal](https://img.shields.io/badge/paypal-donate-yellow.svg)](https://www.paypal.me/moelleken)
[![Donate to this project using Patreon](https://img.shields.io/badge/patreon-donate-yellow.svg)](https://www.patreon.com/voku)

# phpstan-rules

Provides additional rules for [`phpstan/phpstan`](https://github.com/phpstan/phpstan).

## Installation

Run

```sh
$ composer require --dev voku/phpstan-rules
```

## Usage

All the [rules](https://github.com/voku/phpstan-rules#rules) provided (and used) by this library are included in [`rules.neon`](rules.neon).

When you are using [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer), `rules.neon` will be automatically included.

Otherwise, you need to include `rules.neon` in your `phpstan.neon`:

```neon
includes:
	- vendor/voku/phpstan-rules/rules.neon
```

## PHPStan 2.3.5 automatic fixes

On PHPStan 2.3.5+, selected array-condition diagnostics from
`IfConditionBasicRule` and `ElseIfConditionBasicRule` are auto-fixable with
`phpstan analyse --fix`:

- `if ($values)` becomes `if (\count($values) > 0)`.
- `elseif (!$values)` becomes `elseif (\count($values) === 0)`.

A fix is offered **only** when PHPStan can prove the whole expression type is
an array and the condition is a definitely defined, plain named variable or its
negation. Conditions with comments on the expression remain unchanged. The current
diagnostics for unions, unknown types and known non-empty arrays remain
read-only. Conversion of loose comparisons to strict comparisons is
deliberately **not** automatically performed because it can change semantics.

The package keeps `rules.neon` registration and supports PHPStan 2.1.56;
older versions continue reporting the same errors without auto-fix metadata.
Run `--fix` in a dedicated working branch and review the diff, then rerun
PHPStan and the regression test suite. **Do not** enable `--fix` in a
read-only reporting or approval workflow.

## Rules

### IfConditionHelper

This helper is used by different "condition"-rules: if - and - or - not - ternary

:bulb: We use this "hack" (helper) to run the check for all kind of conditions.

- double negative string conditions. e.g. `(string)$foo != ''` is the same as `(string)$foo`
  - https://3v4l.org/oDMie
- double negative integer conditions. e.g. `(int)$foo != 0` is the same as `(int)$foo`
  - https://3v4l.org/OWhrc
- double negative boolean conditions. e.g. `(bool)$foo != false` is the same as `(bool)$foo`
  - https://3v4l.org/SHoQP
- double negative null conditions. Use "!==" instead if needed
  - https://3v4l.org/a4VdC
- check 0 vs '' conditions, the behavior was changed in PHP 8
  - https://3v4l.org/lBFHI
- check possible insane comparisons. e.g. `0 == '0foo'`, the behavior was changed in PHP 8
  - https://3v4l.org/BJ6b8
- check insane comparisons. e.g. `0 === '0'` or `false && true`
- check non-empty string is never empty
- check non-empty string is always empty
- check non-empty array is never empty
- do not compare objects with another type
- do not use magic string-concat for objects with "__toString()"
- do not allow assignments. e.g. `if ($a = 0)` (see "checkForAssignments")
- do not allow Yoda conditions. e.g. `ìf (0 == $a)` (see "checkYodaConditions")

#### Configuration

If you want to configure a list of classes / subclasses that can NOT be used in conditions directly:

e.g.:
- ok: `if ($emailValueObject->isValid())`
- error: `if ($emailValueObject != '')`

```neon
parameters:
    voku:
        classesNotInIfConditions: [
            AbstractValueObject
        ]
```

If you want to check assignments e.g. in "if"-conditions you can use this:

```neon
parameters:
    voku:
        checkForAssignments: true
```

If you want to check Yoda conditions can use this:

```neon
parameters:
    voku:
        checkYodaConditions: true
```

The default keeps this extension's historical comparison output. If your PHPStan level already reports constant loose comparisons, you can suppress only the duplicated generic truth claim while keeping the extension-specific PHP 7/8 and style advice:

```neon
parameters:
    voku:
        reportDuplicateNativeComparisons: false
```

Duplicate suppression follows PHPStan's own `treatPhpDocTypesAsCertain` and `reportAlwaysTrueInLastCondition` parameters. If PHPStan would not publish the native finding under the active configuration, this extension keeps its diagnostic instead of guessing. Trait contexts also fail open until the contextual trait follow-up in issue #74 is resolved.

### ExtendedBinaryOpRule

This rule will check "+", "*", "/", "-", ... (operators) and "." (concatenation) for compatible types. 

It's included in the default `rules.neon` so that you don't need to add it manually.

### DisallowedCallMethodOnNull

This code is copy&pasted from [`phpstan/phpstan-src`] and I used it to prevent `Call to a member function on null` errors while I wasn't already on level 8 where all kind of "NULL" checks are already covered by default.

e.g.
```neon
rules:
    - voku\PHPStan\Rules\DisallowedCallMethodOnNullRule
```

### InArrayLooseComparisonRule

This opt-in rule detects the PHP 7 -> PHP 8 loose-comparison hazard in `in_array()` and `array_search()` when a definite int/float is compared with a definite non-numeric string through a typed, non-constant haystack.

It is deliberately **not** part of `rules.neon`: strict mode, numeric strings, mixed/union types, unknown strict flags and constant haystacks remain outside its reporting surface.

```neon
rules:
    - voku\PHPStan\Rules\InArrayLooseComparisonRule
```

### Opt-in PHPDoc, cast and `empty()` rules

These rules are **not** part of `rules.neon`; enable the ones you want. Each has a stable `voku.*` identifier for `@phpstan-ignore` and baselines.

| Rule | Reports | Identifier |
|---|---|---|
| `InlineVarWrongDelimiterRule` | `/* @var T $x */` (ignored by PHPStan) instead of `/** @var T $x */`; autofix on PHPStan >= 2.3.5 | `voku.inlineVarWrongDelimiter` |
| `NoRedundantInlineVarOnTypedPropertyRule` | an inline `@var` that only restates the type of the property it reads; autofix on PHPStan >= 2.3.5 | `voku.redundantInlineVarOnTypedProperty` |
| `EmptyWithBooleanExpressionRule` | `empty($a && $b)` / `empty($a \|\| $b)`, almost always a typo | `voku.emptyWithBooleanExpression` |
| `NoRedundantScalarCastOnTypedPropertyRule` | a scalar cast of a property whose native type already is that scalar (`(int) $row->id` with `public int $id`); autofix on PHPStan >= 2.3.5 | `voku.redundantScalarCastOnTypedProperty` |
| `NoLossyFloatToIntRule` | `(int) $float` / `intval($float)`, which truncates the fractional digits; `round()`, `floor()` and `ceil()` are allowed | `voku.lossyFloatToInt` |

```neon
rules:
    - voku\PHPStan\Rules\InlineVarWrongDelimiterRule
    - voku\PHPStan\Rules\NoRedundantInlineVarOnTypedPropertyRule
    - voku\PHPStan\Rules\EmptyWithBooleanExpressionRule
    - voku\PHPStan\Rules\NoRedundantScalarCastOnTypedPropertyRule
    - voku\PHPStan\Rules\NoLossyFloatToIntRule
```

### Support

For support and donations please visit [Github](https://github.com/voku/phpstan-rules/) | [Issues](https://github.com/voku/phpstan-rules/issues) | [PayPal](https://paypal.me/moelleken) | [Patreon](https://www.patreon.com/voku).

For status updates and release announcements please visit [Releases](https://github.com/voku/phpstan-rules/releases) | [Twitter](https://twitter.com/suckup_de) | [Patreon](https://www.patreon.com/voku/posts).

For professional support please contact [me](https://about.me/voku).

### Thanks

- Thanks to [GitHub](https://github.com) (Microsoft) for hosting the code and a good infrastructure including Issues-Managment, etc.
- Thanks to [IntelliJ](https://www.jetbrains.com) as they make the best IDEs for PHP and they gave me an open source license for PhpStorm!
- Thanks to [Travis CI](https://travis-ci.com/) for being the most awesome, easiest continous integration tool out there!
- Thanks to [StyleCI](https://styleci.io/) for the simple but powerfull code style check.
- Thanks to [PHPStan](https://github.com/phpstan/phpstan) && [Psalm](https://github.com/vimeo/psalm) for relly great Static analysis tools and for discover bugs in the code!
