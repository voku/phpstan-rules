# VPR-12: Report trait findings of the ternary, match, switch, boolean and basic if rules only when all using classes agree

- **Ticket:** VPR-12
- **Lane:** READY
- **Status:** open
- **Created:** 2026-12-23T01:10:35+00:00
- **Updated:** 2026-12-24T01:01:12+00:00
- **Summary:** PHPStan checks a trait once per using class. Findings on binary and assignment operators are already deferred until all using classes agree; the other rules still report once per using class. With reportDuplicateNativeComparisons: false the ternary, match, switch and boolean rules can also hide a finding that PHPStan does not report either. VPR-10 left this out on purpose (non-goal).
- **Next:** Decide whether the existing trait collector can carry these rules without losing findings.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Archive disposition:** completed

## Agent Task Brief
Extend the existing trait deferral to IfConditionTernaryOperatorRule, IfConditionMatchRule, IfConditionSwitchCaseRule, the boolean rules and the basic if / elseif rules. Cover two using classes that agree and two that disagree, with reportDuplicateNativeComparisons on and off.
