# Triage before blocking

For a review outside a governed pipeline review stage. A stage prompt states the same rule itself (`ReviewTriageGuidance`), so do not read it here again. Keep these lines verbatim.

- A finding is not an implementation order. Triage each finding against the approved Contract before you decide whether it blocks.
- A finding blocks only when the candidate misses an approved goal or acceptance criterion, breaks a binding project or security rule, or when this diff introduces or worsens the defect. Name which one, with path:line evidence. A risk that existed before this diff still blocks when it breaks a binding requirement or security rule.
- Every other finding is a non-blocking observation: for example a pre-existing risk, one outside the approved goal, or one no change here can fully remove (a form already open in a browser, a change made outside the system). Say what is known about how often it occurs and its impact, whether a change here can remove it, and the simplest local alternative.
- Missing evidence is unknown, not a pass. When a fact that decides whether a finding blocks (how often it occurs, its business impact, the intended behaviour) is missing and the Contract does not settle it, ask the developer that one question instead of guessing.
- Your analysis may cross module boundaries; a change you ask for must fit the approved change scope.
