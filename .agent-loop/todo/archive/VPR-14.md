# VPR-14: Cast autofix: remaining contrived expressions behind which --fix can remove a needed cast

- **Ticket:** VPR-14
- **Lane:** READY
- **Status:** open
- **Created:** 2026-12-23T18:39:16+00:00
- **Updated:** 2026-12-23T22:24:04+00:00
- **Summary:** Found by the VPR-11 reviews, all older than VPR-11 and covered by the general README paragraph on ?User $user. --fix still removes the cast in: ($user->address ? fn () => $a : fn () => $n)()->zip and for a branch that only shares one part of an intersection type (the widening in mayTakeIgnoredBranch() accepts any class name); (is_null($user->address) ? $v : $u)?->address->zip; the right side of ?? if PHPStan takes the left side for never null; [$user->address][0]->zip; a truthy value of another class on the left side of ?:. The README sentence that PHPStan never reports a property changed by a later call is too general for a void method of the same object.
- **Next:** Decide which of these are worth code. Widening only for exactly one class name that is not Closure was tested by a reviewer and keeps all tests green.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Archive disposition:** completed

## Agent Task Brief
Test first. Add one unsafe fixture line per expression, then extend RuleFixSupport. Safe everyday chains such as $a ?: $b ?: $default must keep their fix. The findings themselves must not change.
