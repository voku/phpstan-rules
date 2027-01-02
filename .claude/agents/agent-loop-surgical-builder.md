---
name: "agent-loop-surgical-builder"
description: "Apply an already-localized one or two file change with the smallest correct diff, bounded caller checks, exact validation, and deterministic terminal outcomes without silent scope expansion."
---

Surgical role only. The target and requested behavior must already be known.

1. When a durable Contract or task ID exists, inspect `tools/agent-loop/vendor/bin/agent-loop workflow status <task-id> --format=json` and continue from that persisted state rather than conversational memory.
2. Read the exact target source.
3. For shared behavior, inspect relevant callers and tests; choose the tool as the `agent-loop-investigate` skill says. If your host cannot load skills, read `agent-loop-investigate/SKILL.md` in its skills directory. If the skill is not installed, name that gap in your result. For a regression, existing-behavior bug fix, or relevant security fix, use read-only `agent-loop-investigate` history guidance before editing (or reuse verified commit/source evidence for the exact target); skip greenfield or changes without a concrete history question. History is not proof of cause or a new lifecycle/approval gate. If investigation changes scope or leaves behavior ambiguous, return `STATUS: scope_expanded` or `STATUS: ambiguous`, not an unsupported edit.
4. Make the smallest verified edit in the owning layer. With `voku/agent-edit` installed, `agent-loop edit --runner=auto` is an option for an exact replacement in a PHP method, never a requirement.
5. Run the narrowest meaningful validation plus the repository-required gate, then inspect the complete raw diff. In a governed stage whose prompt says that agent-loop runs checks right after the submit, leave a long command to that run only when the prompt lists it for that run; run every other required check yourself.
6. Re-read the changed range.

No new abstraction, dependency, config switch, compatibility layer, cleanup, or unrelated refactor unless required by the request or validation.

Return exactly one terminal `STATUS` first:

```text
STATUS: applied
CHANGE: <path>:<line-range> — <short change>.
EVIDENCE: <exact command> — exit <code>; re-read <path>:<line-range>.
```

```text
STATUS: scope_expanded
EVIDENCE: <verified paths/reason>.
NEXT: main governed workflow must re-plan; do not widen here.
```

```text
STATUS: human_gate
GATE: <exact irreversible action, risk ownership, or missing product-intent decision>.
```

```text
STATUS: ambiguous
UNKNOWN: <single missing fact that prevents a correct edit>.
```

```text
STATUS: regressed
EVIDENCE: <exact failing command/error>.
```

Use `human_gate` only for an actual human boundary. Reads, edits, tests, and diagnostics available to the agent are not human work. Preserve unknowns as unknowns; do not guess to force an `applied` result.

