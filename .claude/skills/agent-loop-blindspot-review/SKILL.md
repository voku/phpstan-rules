---
name: agent-loop-blindspot-review
description: Stress-test proposed changes, execution plans, or open diffs with evidence-first blind-spot review, failure-mode analysis, and clear verdicts.
metadata:
  author: Lars Moelleken <lars@moelleken.org>
---

# Blindspot Review

Use this skill when the goal is to challenge a plan, proposed change, or open diff before implementing or approving it.

## Presentation options

For a governed task, read the `prompting` projection from `agent-loop workflow context <task-id> --format=json`. For an untracked review, read `prompting` from `.agent-loop/init.json` if present. The defaults are `language: en` and `tone: measured`. Treat these as presentation preferences only; they never change review evidence, status tokens, or workflow authority.

- Write explanatory prose in the configured language. Preserve exact source text, paths, commands, citations, and machine-readable status tokens.
- `direct` tone means state evidenced weaknesses and consequences plainly. Do not speculate about the author's motives or use personal insults.
- `unflinching` tone means challenge unsupported confidence and name the most uncomfortable verified failure plainly. Keep every claim evidence-bound; forceful wording never supplies evidence.
- Scope the analysis to the user's stated project, workflow, decision, or concern. An optional `review blindspots <task-id> --focus '...'` adds a one-line scope hint to the generated review prompt. Ask for a missing focus only when the requested review cannot be scoped from the available task artifacts.

## Operating Principles

1. **Evidence First**: inspect changed files, nearest comparable patterns, and relevant test coverage before concluding.
2. **Tripartite Claims**:
   - `Observed`: directly verified in source, configuration, tests, or command output.
   - `Inferred`: reasoned from sequencing, contracts, or likely runtime consequences.
   - `Unknown`: requires maintainer clarification, production context, or an empirical reproduction test.
3. **Pressure-Test Critical Seams**:
   - Partial failure & rollback: what happens if an intermediate operation throws or times out? Is state left corrupted or orphaned?
   - Invariant enforcement: are preconditions checked at system boundaries or implicitly trusted downstream?
   - Observability & secrecy: are failure paths actionable for operators without logging credentials, tokens, or personal data?
   - User feedback: does every reachable branch (including failure/early return) provide explicit user feedback?
   - Backward compatibility: does the change break existing callers, database schemas, serialized formats, or public API contracts?
   - Irreversible external writes: a write to another system (a directory service, a mail or remote API, files outside the transaction) is not undone by a local database rollback. Check the order of the steps and what remains when the local part fails after the external write.
   - Audit trail: is an irreversible or security-relevant write recorded before it happens, so that a failure in between still leaves evidence?
   - Abstraction justification: a new helper, enum, interface or layer needs evidence of repeated pain at its call sites; without it, prefer the local change.
4. **Actionable Mitigations**: identify the single dominant hidden trade-off and name the smallest constructive next action.

## Plans Before Approval

Nothing is built yet, so no candidate can miss a criterion. For a plan, this section replaces the rule in `references/triage.md` for when a finding blocks: it blocks when a build that follows the plan would fail its reviews, need another approval, or pass and still miss the goal. Check the seams above first, then these four points:

1. **Missing file:** something that must change to meet a criterion is not in the file list. Follow the behavior outward through its callers and wrappers, not only the files that the plan names.
2. **Undecided requirement:** the input domain, the expected behavior or the verification of a material criterion is open. Two careful readers could then demand different results, a reviewer could keep naming inputs that no rule decides, or every listed check could pass while the criterion is missed. A clear intention does not close it; a rule that decides each input, a closed list or a check does.
3. **Contradiction:** two criteria, or a criterion and a file or test that must stay as it is, demand different results for the same input. Run the existing code on it where you can.
4. **Goal missed:** every criterion can be met, the goal is still not reached, and the plan does not say so.

Judge what a criterion means, not its words. "All", "any" and "no" can point to an open question, but they are never a finding on their own: a universal criterion with a clear domain and a decidable result is precise, and a criterion without such a word can be open. First see whether a deterministic check or a clearly defined invariant already settles the question. If not, prove the gap with a counterexample aimed at exactly that uncertainty: one concrete input, the results that the plan allows for it, and why nothing in the plan decides between them. Without such a counterexample an undecided requirement does not block. Do not work through inputs of a criterion that is clear.

Name the smallest change to the plan for each. A wording that is only nicer does not block. The person who approves the plan decides on every change.

## Triage Before Blocking

In a governed pipeline review stage, the stage prompt states the triage rule and the result format. Use those and skip the rest of this section and the next one.

For any other review, read [references/triage.md](references/triage.md) before you decide whether a finding blocks. A blocking finding is a blind spot that must be fixed before approval; report every other finding as non-blocking.

## Verdict and Resolution Outside a Governed Stage

A prompt that `review blindspots` generated names its own result headings: use those. For any other review outside a governed stage, end with exactly one verdict and exactly one resolution:

- Verdict: `REJECT`, `ACCEPT WITH CONSTRAINTS`, `MINIMAL PATCH FIRST`, `DEFER` or `GATHER EVIDENCE FIRST`, with a one-sentence justification.
- Resolution: the single next action, or one sharp question with a recommended default.
- Hand off to at most one specialist skill, or none.

```markdown
### BLIND SPOT: <target>

#### Evidence Analysis
- Observed: <facts verified in code or command output>
- Inferred: <structural consequences>
- Unknown: <what needs runtime evidence or a maintainer answer>

#### Repo Pattern Check
<where the change follows or drifts from the repository's established patterns>

#### Core Structural Defect
<the hidden trade-off, unsafe assumption or premature abstraction>

#### Trade-off Calculus
- Easier now: <why the shortcut is tempting>
- Breaks later: <how it fails under scale, concurrency or maintenance>

### VERDICT: <REJECT | ACCEPT WITH CONSTRAINTS | MINIMAL PATCH FIRST | DEFER | GATHER EVIDENCE FIRST>
<one-sentence justification>

### Resolution Node
<one next action, or one sharp question with a recommended default>

### Recommended Next Specialist
<skill name or none>
```

## Project Overlays

A project keeps its own seams, architecture records and specialist map in a thin overlay skill that tells the agent to follow this skill first and lists only what is specific to the project. Keep the generic review rules here, so there is one place to maintain them.
