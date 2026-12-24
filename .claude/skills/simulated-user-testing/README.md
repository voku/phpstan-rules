# Simulated User Testing

Advisory, goal-based usability testing with an LLM-simulated user who sees only public interfaces.

## Canonical source

`SKILL.md` and `rules/` are the canonical contract for this skill. This README is a summary projection and must not introduce an independent rule inventory.

## Rules

| Rule | Primary focus |
|------|---------------|
| `sim-information-asymmetry` | Goal-based brief, withheld implementation knowledge, leak check, context isolation |
| `sim-interaction-record` | Reproducible step records, outcome classes, sanitized observations |

## Usage

Use when the question is whether someone can discover, understand and complete a real goal. Results are LLM-simulated and are not evidence of human usability. Correctness, security and performance belong to the `code-review-*` lenses.
