---
name: agent-loop-learning-boundary
description: Handle reusable knowledge that surfaces during a task, record honest Recall outcomes, close the governed Run learning decision, and keep findings separate from reviewed durable guidance.
metadata:
  author: Lars Moelleken <lars@moelleken.org>
---

# Agent Loop Learning Boundary

**Trigger Anchor:** Post-implementation / pre-close learning disposition -> log truthful Recall outcomes, validate Learning root, record Run learning decision (`findings_recorded`, `no_durable_learning`, or `follow_up_required`), never treat raw findings as approved guidance.

## Core Boundary

```text
Finding (raw observation)
  -> Proposal (structured candidate)
  -> Reviewed Decision (named human/governed authority)
  -> Durable Guidance (active rules / constraints)
```

Findings are **not** durable memory. A Run learning close-out records what happened; it does not approve future rules or alter guidance without a reviewed decision.

## Learning Disposition Table

| Situation | Status | Command Template | Required Arguments |
|---|---|---|---|
| Reusable lesson discovered | `findings_recorded` | `tools/agent-loop/vendor/bin/agent-loop workflow learn <task-id> --finding <id> --by <actor>` | `--finding <id>`, `--by` |
| One-off fix / already known | `no_durable_learning` | `tools/agent-loop/vendor/bin/agent-loop workflow learn <task-id> --status no_durable_learning --by <actor> [--reason <why>]` | `--status`, `--by`; `--reason` while review observations exist |
| Out-of-scope follow-up | `follow_up_required` | `tools/agent-loop/vendor/bin/agent-loop workflow learn <task-id> --follow-up <ref> --by <actor>` | `--follow-up <ref>`, `--by` |

`--finding` and `--follow-up` already state the decision. `--reason` is optional context: do not write a sentence to say nothing durable was learned. The one exception: `no_durable_learning` while reviews recorded observations needs a reason that says why they need no durable Learning.

## Fast Path Sequence

1. **Recall Close-out:** Log the compiled draft so Recall records the selected guidance as machine evidence. Add outcome rows only for guidance you actually judged; an untouched sparse draft is valid when nothing notable happened. A `helpful` row needs `attribution`: `seen_before_decision` is `false` when you first opened the guidance while filling the draft, and `also_prescribed_by` lists the task prompt, Contract, skill, template, Constraint, or repository docs that already prescribed the same decision (`[]` only if nothing else did). Honest `false`/non-empty answers are valid evidence; do not tune them toward attribution. If `finish` reports `learning_maintenance`, a relevant LearningNote was withheld for evidence drift in files you touched, or the evidence of a note you were given changed since the task started (`message` says which): review it with the named command and republish, repair or retire it only through the Learning owner. Its `note_scope` and `matching_note_scope` (the entries that matched your files) are review context: the withheld note is not active guidance, and its scope entries are not changes this task must make.
   ```bash
   tools/agent-loop/vendor/bin/agent-loop recall log-outcome \
     --draft <recall-root>/<task-id>/recall-log.draft.json \
     --by <actor> \
     --commit <sha>
   ```
2. **Validate Learning Root:**
   ```bash
   tools/agent-loop/vendor/bin/agent-loop learn validate
   ```
3. **Evaluate Reusable Learning, Then Record the Decision:** Before choosing the Learning disposition, decide whether the run exposed an evidence-backed reusable lesson. Finding creation stays sparse, but this evaluation is not optional.
   - First read the observations that reviews recorded: `review_observations` in `tools/agent-loop/vendor/bin/agent-loop pipeline status <task-id> --format=json`, also projected under `learning_disposition` in the `finish` JSON. While any exist, capture the reusable ones as Findings and/or link the issue that tracks the rest with a follow-up reference. `no_durable_learning` stays allowed only with a reason that says why they need no durable Learning (`finish --learning-reason <text>`, `workflow learn --reason <text>`).
   - Reusable lesson: capture it through the Learning owner with the governed Run's session, then reference the resulting Finding. `finish` and `workflow learn` accept only a validated Finding whose task and session match the Run; without `--session` the owner stores `manual:<finding-id>` and both refuse the Finding for this Run. A captured Finding stays a candidate until a human validates it; when the human's validated conclusion is already known at finish time, `finish` records it with the Run's session instead, from one aligned set of `--finding-observation`, `--finding-hypothesis`, `--finding-conclusion`, `--finding-confidence` and `--finding-sensitivity`.
   - A Finding's scope decides where Recall later offers the lesson. `finish --finding-*` gives it the Contract scope, where the fix happened. When the lesson applies elsewhere, capture it with `--scope <where it applies>` (repeatable; the directory when sibling files must receive it).
     ```bash
     tools/agent-loop/vendor/bin/agent-loop workflow status <task-id> --details --format=json  # session id: manifest.references.session.session_id
     tools/agent-loop/vendor/bin/agent-loop learn capture \
       --task <task-id> \
       --session <session-id> \
       --by <actor> \
       --observation "<what happened>" \
       --hypothesis "<why it happened>" \
       --evidence "<where it was observed>" \
       --scope <where the lesson applies>
     ```
     The captured Finding is a candidate, and `workflow learn` refuses a candidate. Ask the human to confirm the conclusion, then run both commands, the first under the name of that human. Without an answer, record `follow_up_required` with a reference instead.
     ```bash
     tools/agent-loop/vendor/bin/agent-loop learn finding-transition <finding-id> validated \
       --by <human> \
       --conclusion "<what they confirmed>"

     tools/agent-loop/vendor/bin/agent-loop workflow learn <task-id> \
       --finding <finding-id> \
       --by <actor>
     ```
   - Concrete out-of-scope work remains: record `follow_up_required` with its real reference.
   - No reusable lesson and no follow-up: explicitly record `no_durable_learning` (add `--reason <why>` while review observations exist):
     ```bash
     tools/agent-loop/vendor/bin/agent-loop workflow learn <task-id> \
       --status no_durable_learning \
       --by <actor>
     ```

   Do not choose `no_durable_learning` merely to make the Run complete.

4. **Optional Post-Close Work:** After `findings_recorded`, a complete `finish` lists optional post-close work in `optional_follow_ups`. Its `finding_classify` entry names the Findings Learning still offers to classify: run its `command_template` for each one with the `agent-learning-consumer` skill. The text output prints that command with the Finding id. Its `learning_note` entry names Findings classified `ADD_LEARNING_NOTE`, for `agent-learning-note`. The Run is already complete, and neither step approves guidance.

5. **Where a Confirmed Lesson Belongs:** Take the first of these that can hold it, as its own change that a human reviews:
   - a test, or a PHPStan or CI rule, when a machine can decide whether the code is right;
   - otherwise, when it is a decision about how the code has to be built: an ADR in the folder the project uses for them (`docs/adr/` or `docs/decisions/`). Correct an existing ADR rather than adding a second one on the same subject. When the project uses `voku/itp-context`, name the ADR in the `refs` of a rule and put `#[Rule(...)]` on the class or method it is about, so the next change to that code finds it;
   - otherwise the Finding or its Learning Note stays the only record.

   Do not write an ADR for a single occurrence that nobody has to decide about again.

### Bad vs Good Learning Disposition

### Bad
Self-approving a finding into durable guidance to bypass human review:
```bash
# Pretending a raw task observation is instantly an approved rule
tools/agent-loop/vendor/bin/agent-loop workflow learn TASK-1 --status findings_recorded --by self --reason "I learned this so it is now a rule"
```

### Good
Separating task close-out from durable promotion:
```bash
# A human confirmed the conclusion and the Finding is validated; now record it for the task Run
tools/agent-loop/vendor/bin/agent-loop workflow learn TASK-1 \
  --status findings_recorded \
  --finding finding.TASK-1.001 \
  --by model-agent \
  --reason "Discovered that Docker container names require explicit prefixing on host."
```

## Guidance & Memory Commands

- **Evaluate Drift:** `tools/agent-loop/vendor/bin/agent-loop learn guidance-evaluate` (read-only audit of existing guidance).
- **Memory Queue:** `tools/agent-loop/vendor/bin/agent-loop memory review --file=MEMORY.md` (inspect candidates without modifying durable memory).
- **Proposal Validation:** `tools/agent-loop/vendor/bin/agent-loop learn proposal-validate --proposal <path>` (structural schema check).

## Validation Check

Before `workflow close --status done`:
- Recall selection events are logged for the compilation; guidance outcomes exist only for items actually judged.
- `tools/agent-loop/vendor/bin/agent-loop learn validate` exits with code 0.
- Exactly one truthful Run learning decision is recorded.
- No synthetic human approvals or unreviewed promotions were fabricated.
