---
name: agent-loop-solution-triage
description: Determine whether existing repository code, helpers, UI, or tests already satisfy a requirement, ticket, or bug report before writing duplicate code.
metadata:
  author: Lars Moelleken <lars@moelleken.org>
---

# Solution Triage

Use this skill when the primary question is not "how do we implement this?" but "does the repository already do this?"

## Operating Principles

1. **Search Before Designing**: read the tracked task or ticket first. Then inspect the surfaces that own the behavior (the screen or endpoint, its handlers, request templates, menu entries and the tests next to them) before a broad search. Before writing new classes, helpers, or database queries, search existing services, utilities, and tests using `tools/agent-loop/vendor/bin/agent-loop map query`, `map related`, or `rg`.
2. **Classify the Findings**:
   - `already_implemented`: existing code already satisfies the requirement. Report the exact code anchors and stop.
   - `verification_only`: implementation exists, but lacks test proof or browser verification. Write the minimal test command or proof needed.
   - `small_patch_needed`: an existing abstraction or workflow already does 90% of the job; only a localized parameter, guard, or helper call is missing.
   - `new_implementation_required`: verified search proves no existing solution exists; genuine new logic is needed. Cite the owning surfaces, reusable helpers, callers and tests you inspected and the concrete missing behavior. This classification does not authorize implementation.
   - `unclear`: requirements or user intent are underspecified.
3. **Evidence Anchors**: cite exact file paths, line numbers, and symbol identities proving why the classification was chosen.
4. **Read-only**: triage changes no files. Hand off at most one next step: a bounded patch to `agent-loop-surgical-edit`, missing proof to the project's test guidance, a board update to its board owner. For `new_implementation_required`, hand the evidence to the governed workflow for a separate implementation Contract.

## Terminal Contract

```markdown
### Triage: <ticket or topic>
- **Classification**: <already_implemented | verification_only | small_patch_needed | new_implementation_required | unclear>
- **Code Anchors**: `<path>:<line>` — <what already exists>
- **Remaining Gap**: <the concrete missing behavior or check, or "none">
- **Recommended Next Step**: <one exact next action>
```

## Project Overlays

A project keeps its own known reusable building blocks (for example a shared search widget and where its authorization boundary sits) and its board commands in a thin overlay skill that tells the agent to follow this skill first. Keep the generic triage rules here.
