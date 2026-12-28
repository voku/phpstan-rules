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

## Automatic fixes (PHPStan >= 2.3.5)

On PHPStan 2.3.5+ these findings can be fixed with `phpstan analyse --fix`:

| Rule | Fix |
|---|---|
| `IfConditionBasicRule`, `ElseIfConditionBasicRule` | `if ($values)` becomes `if (\count($values) > 0)`, `elseif (!$values)` becomes `elseif (\count($values) === 0)` |
| `NoRedundantScalarCastOnTypedPropertyRule` (opt-in) | `(int) $row->id` becomes `$row->id` |
| `NoRedundantInlineVarOnTypedPropertyRule` (opt-in) | removes the redundant inline `@var` |
| `InlineVarWrongDelimiterRule` (opt-in) | `/* @var T $x */` becomes `/** @var T $x */` |

The first three are offered **only** under these conditions:

- A **native** type has to prove the array or the scalar. A parameter that is an array only according to its PHPDoc
  can still be `null` at runtime, and `count(null)` throws a `TypeError`. An inline `@var` on the assignment hides the
  native type, so that array gets no fix, either. To remove a redundant inline `@var`, it is enough that the
  property (`mixed` counts) and the object it is read from have a native type, because removing a comment never
  changes runtime behaviour.
- The code must not be written directly in a trait. PHPStan checks a trait once per using class, but a fix changes
  it for all of them, and another using class may need the original code.
- A condition has to be a definitely defined, plain named variable or its negation (but not `$_SESSION` or
  `$http_response_header`, which are undefined without an active session or a successful connection). Conditions and
  casts with comments on the expression remain unchanged.
- A property behind a removed cast has to be accessible, otherwise `__get()` may answer with another type. It must not
  be read from something that may be `null` at runtime although PHPStan does not say so:
  - a variable that may be undefined
  - a property of a value that may be something else than an object, e.g. `null` or `false`
  - an offset of a value that may be neither an array nor an `ArrayAccess` object, e.g. `null`
  - the result of a directly called `function () { ... }` without a return type
  - a ternary, `match`, `??` or `??=` with a branch that PHPStan ignores, because it takes the condition for always true
    or always false, or the left side of `??` for never `null`. In `($user->address ?: $fallback)->zip` with
    `?User $user` it ignores `$fallback`, but `$user` may be `null`. The cast then stays unless `$fallback` is always an
    object of the same class or a subclass; closures and intersection types have to match completely.
  - `?->` on such a value, or on one that only PHPDoc or an earlier check of several values proves to be no `null`, e.g.
    `$this->find($id)?->address->zip` with `@return ($id is null ? null : User)`, or `($address ?? $user?->address)->zip`
    after `if ($address === null && $user === null) { return 0; }`; with `->` instead of `?->` they get no fix, either
  - an array literal that is read directly, if one of its items may be `null`, e.g. `[$user->address][0]->zip`

What PHPStan itself takes for a native type is trusted. It can be wrong if you use `@phpstan-assert` on a function
that does not really check, if you use `assert()` while assertions are disabled at runtime, if a variable is changed
by `include`, `extract()` or through a reference, if you read a property or array offset that does not exist, or if
a variable (also in the `use` of a closure) is a copy of `$_SESSION` or of another variable that may be undefined.
It can also be wrong after a check of a value that only PHPDoc proves to be no `null`: after
`if ($this->find($id)?->name === 'admin') { return 1; }` PHPStan takes `$this->find($id)` for never `null`, so that the cast
in `$this->find($id)?->address->zip` is removed.

PHPStan also remembers a property or the result of a method that you checked. It forgets them after a call that is made
on the same object or gets it as an argument, if it knows that the call changes something, e.g. because it returns
nothing (`void`), is marked as `@phpstan-impure` or is a method of PHP like `XMLReader::read()`. After most other calls
it still remembers them. If such a call changes the property, or if the method returns something else the next time, the
type is wrong and PHPStan does not report it at any level, e.g.
`if ($queue->shift() !== null) { return (int) $queue->shift()->zip; }`. PHPStan does not report either that `$user` may
be `null` in an array offset inside `??` or `isset()`, e.g. in
`$user->labels[strtolower((string) $user->name)] ?? 'none'` with `?User $user`.

PHPStan can also be wrong in what it concludes from a variable that may be undefined or from a property of something that
may not be an object. With `?User $user` it takes `$user->address` for an `Address`, but it may be `null`. The array and
the cast fix can then break the code, for example for:

- a variable, property or stored array that holds it or depends on it, e.g. after `$address = $user->address;` or
  `if (!$user->address) { $address = $fallback; }`
- a variable that may be undefined, after a condition compared it, e.g. `$address` after
  `if ($address instanceof BusinessAddress) { return 0; }`
- the result of a closure in a variable, e.g. after `$load = fn () => $user->address;`
- a value that a condition compares or combines with it, e.g. `$fallback` after `if ($fallback === $user->address)` or in
  `$fallback || !$user->address ? $fallback : $address`
- an ignored branch of another class that `?:`, `??` or `clone` hands on, e.g.
  `(($user->address ? $address : $other) ?: $address)->zip`
- an array offset, a class or the name of a property or method that depends on it, e.g.
  `[$address, $fallback][$user->address ? 0 : 1]->zip` or `($user->address ? $address : $other)::create()->zip`

PHPStan reports the read `$user->address` for `User|false` only from level 7 and for `?User` only from level 8. Fix these
findings before you run `--fix`.

In all other cases the finding is still reported, just without a fix. That includes unions and known non-empty
arrays. `InlineVarWrongDelimiterRule` does not fix types that contain spaces, e.g.
`/* @var array<string, int> $x */`. Conversion of loose comparisons to strict comparisons is deliberately **not**
automatically performed because it can change semantics.

The package supports PHPStan 2.1.56; older versions than 2.3.5 report the same errors without a fix. Run `--fix`
in a dedicated working branch and review the diff, then rerun PHPStan and the regression test suite. `--fix` skips
findings that are in your baseline or ignored; add `--fix-ignored` to fix those too. **Do not** enable `--fix` in a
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

Duplicate suppression follows PHPStan's own `treatPhpDocTypesAsCertain` and `reportAlwaysTrueInLastCondition` parameters. If PHPStan would not publish the native finding under the active configuration, this extension keeps its diagnostic instead of guessing.

There is one exception: a last `elseif` without an `else`, or a comparison that is the last condition in the last arm of a `match`, that is always true makes an exhaustive check readable, so PHPStan does not report it by default. An `else` that only throws does not count, and a comparison in an `if` that is followed only by a `throw` at the end of a function, method or block (but not of a closure) is treated the same way. A variable alone in such an `if` is still reported.

This extension then hides its own messages that state this result, even if they contain advice as well:

- "Insane comparison between ...", "Possible insane comparison between null and ..." and "Non-empty ... is never empty."
- "Condition between ... are falsy, please do not mix types." and every message with "is always true"
- only for `!==`: "Possible insane comparison between ..." and "Do not compare boolean and ..."

All other messages stay, e.g. "Use a function e.g. `count($foo) > 0` instead of `$foo`.", and conditions that are always false are not affected. Set PHPStan's `reportAlwaysTrueInLastCondition: true` to see everything.

PHPStan checks a trait once per using class. The condition and operator rules report a finding in a trait once, in the file of the trait, and only if every using class has a finding of this kind there. If the types in the message differ, e.g. `int` and `int|null`, each message is reported, and its tip names a using class. Messages that differ only in the name of the using class are reported once. An `@phpstan-ignore voku.Equal` comment in the trait then needs the identifier once per message, as usual.

- Two constants that are compared, e.g. `self::TYPE === 1`, have to be the same in every using class. Otherwise the comparison can be true in one using class and false in another, and a message that names the values is not reported. A message that is right for every value, e.g. "Do not compare boolean and string.", still is. The same applies to other values that PHPStan knows exactly, e.g. a property of type `null`. In `&&` and `||` only the operands that decide the result matter.
- The advice about double negative conditions names a cast, e.g. `(int)$foo`, so it is only reported if the cast is the same in every using class.
- A class does not count if it overrides the method, or if its `$this` cannot reach the code, e.g. because of `$this instanceof Foo`. If only its child classes can be a `Foo`, e.g. because `Foo` is an interface, it counts only if no using class is a `Foo` itself. A condition without `$this`, e.g. `if (self::HAS_LIST) { ... }`, does not exclude a class from its branch. Only code that PHPStan does not check at all, e.g. after `if (!self::HAS_LIST) { return; }`, does not count.
- With `reportDuplicateNativeComparisons: false`, a finding in a trait can be hidden although PHPStan does not report it either. PHPStan also looks at the classes that do not count here, and it reports nothing if their results differ.
- Code of an anonymous class inside a trait is still reported once per using class.
- In `ignoreErrors`, use the path of the trait, not the path of the using class. If you update from 3.9 or older and your baseline has such findings, regenerate it.
- If you register single rules instead of including `rules.neon`, replace your entry of `TraitContextComparisonCollector` with the one from there, and add the one of `TraitContextComparisonRule`. With the old entry PHPStan stops with an error, and without the new ones these rules report nothing in traits.

### ExtendedBinaryOpRule

This rule will check "+", "*", "/", "-", ... (operators) and "." (concatenation) for compatible types. 

It's included in the default `rules.neon` so that you don't need to add it manually.

### WrongCastRule

This rule reports a cast from string to int inside the configured classes (and their subclasses). It's included in the default `rules.neon`, but does nothing until you configure a class:

```neon
parameters:
    voku:
        classesForCheckStringToIntCast: [
            App\Database\AbstractRepository
        ]
```

### DisallowedCallMethodOnNull

This code is copy&pasted from [`phpstan/phpstan-src`] and I used it to prevent `Call to a member function on null` errors while I wasn't already on level 8 where all kind of "NULL" checks are already covered by default.

e.g.
```neon
rules:
    - voku\PHPStan\Rules\DisallowedCallMethodOnNullRule
```

### InArrayLooseComparisonRule

This opt-in rule detects the PHP 7 -> PHP 8 loose-comparison hazard in `in_array()` and `array_search()` when a definite int/float is compared with a definite non-numeric string through a typed, non-constant haystack.

It is deliberately **not** part of `rules.neon`: strict mode, numeric strings, mixed/union types, unknown strict flags and constant haystacks remain outside its reporting surface. Inside a namespace, a call has to be fully qualified (`\in_array()`) or imported (`use function in_array;`), because any other call may resolve to a function of that namespace.

```neon
rules:
    - voku\PHPStan\Rules\InArrayLooseComparisonRule
```

### Opt-in PHPDoc, cast, `empty()` and condition rules

These rules are **not** part of `rules.neon`; enable the ones you want. Each has a stable `voku.*` identifier for `@phpstan-ignore` and baselines.

| Rule | Reports | Identifier |
|---|---|---|
| `InlineVarWrongDelimiterRule` | `/* @var T $x */` (ignored by PHPStan) instead of `/** @var T $x */`; autofix on PHPStan >= 2.3.5 | `voku.inlineVarWrongDelimiter` |
| `NoRedundantInlineVarOnTypedPropertyRule` | an inline `@var` that only restates the type of the property it reads; autofix on PHPStan >= 2.3.5 | `voku.redundantInlineVarOnTypedProperty` |
| `EmptyWithBooleanExpressionRule` | `empty($a && $b)` / `empty($a \|\| $b)`, almost always a typo | `voku.emptyWithBooleanExpression` |
| `NoRedundantScalarCastOnTypedPropertyRule` | a scalar cast of a property whose native type already is that scalar (`(int) $row->id` with `public int $id`); autofix on PHPStan >= 2.3.5 | `voku.redundantScalarCastOnTypedProperty` |
| `NoLossyFloatToIntRule` | `(int) $float` / `intval($float)`, which truncates the fractional digits; `round()`, `floor()`, `ceil()` and constant whole numbers that fit into an int (`(int) 1e6`) are allowed | `voku.lossyFloatToInt` |
| `ComplexConditionRule` | a condition of `if`, `elseif`, `while`, `do-while`, `for` or a ternary with more than 3 logical operators (`&&`, `\|\|`, `and`, `or`, `xor`); the code of closures and anonymous classes in it does not count | `voku.complexCondition` |

```neon
rules:
    - voku\PHPStan\Rules\InlineVarWrongDelimiterRule
    - voku\PHPStan\Rules\NoRedundantInlineVarOnTypedPropertyRule
    - voku\PHPStan\Rules\EmptyWithBooleanExpressionRule
    - voku\PHPStan\Rules\NoRedundantScalarCastOnTypedPropertyRule
    - voku\PHPStan\Rules\NoLossyFloatToIntRule
    - voku\PHPStan\Rules\ComplexConditionRule
```

To change the limit of `ComplexConditionRule`, register it below `services` instead of `rules` (not in both, otherwise it runs twice):

```neon
services:
    -
        class: voku\PHPStan\Rules\ComplexConditionRule
        arguments:
            maxLogicalOperators: 5
        tags:
            - phpstan.rules.rule
```

It reports a condition in a trait once per using class.

`NoRedundantScalarCastOnTypedPropertyRule` overlaps with `cast.useless` from [`phpstan/phpstan-strict-rules`](https://github.com/phpstan/phpstan-strict-rules), which checks every expression but only fixes int and bool casts. With strict-rules installed, you will usually want only one of both.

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
