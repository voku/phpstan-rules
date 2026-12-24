---
name: simulated-user-testing
description: Advisory, goal-based usability testing with an LLM-simulated user who sees only public interfaces (CLI help, API docs, UI affordances) and no implementation knowledge. Use to check whether someone can discover, understand and complete a real goal; not a correctness, security or performance review. Results are LLM-simulated, not evidence of human usability.
license: MIT
metadata:
  author: agent-skills
  version: "1.0.0"
---

# Simulated User Testing

Primary question: **can someone discover, understand and use this to complete a real goal?**

| Lens | Primary question |
| --- | --- |
| Correctness review | Does it work as specified? |
| Security review | Can its trust boundaries be violated? |
| Performance review | Does it behave acceptably under realistic workloads? |
| **Simulated user** | Can someone discover, understand and successfully use it? |

Do not turn this into another technical review. Defects in behaviour, trust boundaries or cost belong to the matching `code-review-*` lens.

## Quick Reference

| Rule | Focus |
| --- | --- |
| [`sim-information-asymmetry`](rules/sim-information-asymmetry.md) | The brief: a realistic goal and persona, allowed public surfaces, withheld implementation knowledge, leak check, context isolation |
| [`sim-interaction-record`](rules/sim-interaction-record.md) | Reproducible step records, outcome classes, observations, sanitizing |

## Roles

- **Orchestrator.** Knows the repository. Prepares an authorized, isolated environment with synthetic data, writes the brief, runs or hosts the session, and judges the record afterwards.
- **Simulated user.** Gets only the brief and the public surfaces it names. Where the host can start a fresh-context agent (a subagent, a new session), run the simulated user there. Where it cannot, say so in the report and treat the result as lower confidence: a context that has seen the implementation is not a naive user.

Information asymmetry is the point. A simulated user who already knows the implementation and the right sequence is a developer running a scripted test.

## Surfaces

- **CLI:** `--help` and subcommand help, error and status messages, man pages, the README and published docs.
- **API:** public documentation, published types, schemas or specs, and responses. Never the source.
- **Graphical interfaces:** only through a browser or screen capability the host actually has. Without one, a GUI goal is `inconclusive`, or a `reasoned` concern based on what a user would see (for example rendered HTML). Never add a browser dependency for this skill.

## Procedure

1. Pick one to three real user goals the change should serve. Write each as an outcome ("export last month's invoices as CSV"), never as steps.
2. Write the brief and run the leak check (`sim-information-asymmetry`).
3. Let the simulated user pursue the goal through the allowed surfaces only, within a bounded number of steps.
4. Record every step and its observed output (`sim-interaction-record`).
5. Classify the outcome and list observations: completion, wrong turns, misleading feedback, discoverability gaps, error recovery, unnecessary friction.
6. Check that the reviewed candidate is unchanged.

## Boundaries (always)

- Authorized, isolated environments and synthetic data only. No live systems, real accounts or real user data.
- No project-defined commands beyond the authority the surrounding workflow already grants.
- Never edit the implementation, docs or fixtures under review to make a goal succeed. Disposable setup lives outside the candidate.
- Sanitize records: no credentials, tokens or personal data.
- Advisory and optional. Never a gate, a required reviewer or a substitute for testing with real people.

## Terminal Contract

Every report starts with this line:

```text
LLM-simulated; not evidence of human usability.
```

```text
STATUS: findings
<path>:<line>|<surface>: <HIGH|MEDIUM|LOW> <problem>. <suggested change>. Evidence: executed <goal>/<steps> | reasoned (<why not executed>).
```

```text
STATUS: clean
```

```text
STATUS: blocked
UNKNOWN: <exact missing environment or surface>.
```

Use `<path>:<line>` when the responsible help text, message or doc is known; otherwise name the surface (for example `cli:export --help`). After the status block, list each goal with its outcome class and its step record.

`STATUS` is this skill's judgment only. The caller owns merge, precedence, approval, persistence and workflow progression.

## Severity

- **HIGH**: the goal cannot be completed through public surfaces, or feedback actively misleads the user into a wrong or harmful result.
- **MEDIUM**: the goal is completed only after wrong turns caused by naming, missing help or unclear errors, or recovery from a common error is not discoverable.
- **LOW**: avoidable friction on a successful path.

Severity describes impact on the goal in this simulation. It never claims how many real users are affected.
