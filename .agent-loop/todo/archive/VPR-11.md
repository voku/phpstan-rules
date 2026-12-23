# VPR-11: Cast autofix: handle the condition of a short ternary, and complete the README

- **Ticket:** VPR-11
- **Lane:** READY
- **Status:** open
- **Created:** 2026-12-23T01:10:35+00:00
- **Updated:** 2026-12-23T17:31:50+00:00
- **Summary:** Left open by the VPR-10 reviews, not a regression. RuleFixSupport::valueSources() returns only the else part for a ?: b. With ?User $user and ?Address $fallback, --fix turns (int) ($user->address ?: $this->fallback)->zip from 0 into a TypeError if both are null. The README names only a last match (true) arm, although an always-true comparison in the last arm of any match is hidden. It also does not say that an inline @var on the assignment withholds the array fix, nor that the cast fix is withheld for an array offset of null or a non-array and for a closure without a return type.
- **Next:** Add a failing fixture for the short ternary, return [cond, else] for it, and correct the README and CHANGELOG wording.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Archive disposition:** completed

## Agent Task Brief
Test first. Return the condition and the else part as value sources of a short ternary in RuleFixSupport::valueSources(). Known cost: safe shapes such as ($n->next ?: $self)->id lose their fix. Then complete the README section Automatic fixes and say 'the last arm of a match'.
