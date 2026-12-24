---
id: sim-interaction-record
title: "Interaction Record and Outcome Classes"
category: recording
priority: HIGH
triggers: [recording-a-session, classifying-an-outcome, reporting-friction, overclaiming-usability]
tags: [usability, simulated-user, reproducibility, evidence]
---

# Interaction Record and Outcome Classes

**Trigger Anchor:** Record every step so another person can replay it, classify each goal by what happened, and tie every observation to a step.

## Step record

For each goal, number the steps:

```text
Goal G1: export last month's invoices as CSV (persona: daily CLI user, new to exports)
1. `acme --help` -> lists `report`, `invoice`; no mention of export.
2. `acme invoice --help` -> `list`, `show`; no format option.          [wrong turn]
3. `acme report --help` -> `report export --format csv|json`.
4. `acme report export --format csv --month 2026-11` -> error "invalid period".  [misleading feedback]
5. `acme report export --help` -> `--period YYYY-MM`.
6. `acme report export --format csv --period 2026-11` -> wrote invoices-2026-11.csv (3 synthetic rows).
Outcome: completed with friction (6 steps, 2 avoidable).
```

- Record the exact action and a summary of the observed output. Replace credentials, tokens and personal data with placeholders.
- Mark wrong turns, misleading feedback, dead ends and recoveries where they happen.
- Note the environment (version or commit, synthetic data set) so the sequence can be replayed.

## Outcome classes

| Class | Meaning |
| --- | --- |
| `completed` | Goal reached through allowed surfaces without avoidable detours. |
| `completed with friction` | Goal reached after wrong turns, misleading feedback or unnecessary steps. |
| `failed` | Goal not reached within the step bound, or the user gave up or reached a wrong result. |
| `inconclusive` | Environment broken, surface unavailable (for example no browser capability), leaked brief, or the user left the allowed surfaces. Never reported as a usability defect. |
| `reasoned` | A usability concern not exercised in a session, with the reason. |

A finding cites executed steps (`Evidence: executed G1/2-4`) or says `reasoned (<why>)`. An inconclusive goal produces no finding from that run.

## What to observe

- **Completion:** whether the goal was reached, in how many steps.
- **Discoverability:** where the user looked first and whether the needed feature was findable from there.
- **Feedback:** whether messages helped the next step or pointed the wrong way.
- **Error recovery:** whether the user could recover from a mistake from the information shown.
- **Friction:** repeated input, unclear naming, required knowledge the persona lacks.

## Claims

- Every report starts with "LLM-simulated; not evidence of human usability."
- Describe what this simulated user did ("the simulated user tried `invoice` first"). Never claim what real users will do or how many are affected.
- A clean simulation is not proof that a feature is usable. Recommend real-user testing where the stakes justify it.
