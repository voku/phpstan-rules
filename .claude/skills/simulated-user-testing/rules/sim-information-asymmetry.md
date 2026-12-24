---
id: sim-information-asymmetry
title: "Brief and Information Asymmetry"
category: briefing
priority: HIGH
triggers: [writing-a-brief, leaked-implementation, scripted-steps, same-context-simulation]
tags: [usability, simulated-user, information-asymmetry, black-box]
---

# Brief and Information Asymmetry

**Trigger Anchor:** Give the simulated user a goal, a persona and the public surfaces, and nothing that reveals how the software works or which steps succeed.

## The brief contains

- **Goal:** one outcome in the user's words ("rotate the API key for the staging project"). Several goals are separate briefs.
- **Persona:** what this user already knows and does not know ("uses the CLI daily, has never used this subcommand").
- **Allowed surfaces:** the entry points a real user would have ("the `acme` binary on PATH and its help", "the public API docs at docs/api/"), and the synthetic account or data they may use.
- **Step bound:** a maximum number of actions, after which the user gives up and says why.

## The brief never contains

- Command names, flags, endpoints, field names or UI labels the user would have to discover, unless a real user would already know them from the stated persona.
- The expected sequence of steps or the expected output.
- Source code, tests, test names, the diff, commit messages, the issue, the task contract or review notes.
- Hints that the change exists ("try the new --format option").

## Leak check (before every run)

Read the brief against the change. If a word in the brief only makes sense to someone who knows the implementation, remove it or replace it with the user's own term. A run with a leaked brief is not evidence: rewrite the brief and run again, or report the goal as `inconclusive`.

## Context isolation

- Prefer a fresh-context agent that receives only the brief.
- Give it read access only to the allowed surfaces where the host can enforce that, for example a working directory without the source checkout.
- If the simulated user reads source, tests or anything outside its surfaces, stop counting from that step: the goal is `inconclusive`.
- If no fresh context is available, run in the current context and label the report "same-context simulation; lower confidence".
