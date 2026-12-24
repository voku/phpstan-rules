---
name: agent-loop-review-close
description: Review and close a governed agent-loop task through the canonical finish front door while preserving explicit review and Learning inputs.
metadata:
  author: Lars Moelleken <lars@moelleken.org>
---

# Agent Loop Review Close

**Trigger Anchor:** Implementation and validation complete -> execute review commands, present evidence, supply explicit review/learning inputs, and close via `agent-loop finish`.

## Fast Path

When there is no valid governed task id, route directly to the context-light first-draft review instead of invoking task-bound workflow commands:
```bash
tools/agent-loop/vendor/bin/agent-loop review first-draft
```

For a governed task, resolve current state first:
```bash
tools/agent-loop/vendor/bin/agent-loop workflow status <task-id> --format=json
```

1. **Review Correctness & Blindspots:** when every pipeline review stage passed on the accepted candidate, that is the review: do not run `review code` or review the diff again, and go to step 2, where `finish` prepares the blind-spot report itself. Otherwise run:
   ```bash
   tools/agent-loop/vendor/bin/agent-loop review code <task-id>
   tools/agent-loop/vendor/bin/agent-loop review blindspots <task-id>
   ```
2. **Canonical Close Front Door:**
   ```bash
   tools/agent-loop/vendor/bin/agent-loop finish <task-id> --format=json [finish inputs from next_action]
   ```
   Obey the returned `next_action` and `next_action_kind` until `next_action == "none"` and `complete == true`. When a complete `finish` reports `isolated_workspace`, its reviewed change is still uncommitted in that Run worktree: perform its `host_work` (integrate the change, then remove the worktree).
   Finish the changes, commits and Learning records before the first `finish`, and acknowledge only the exact report hash it currently names: the blind-spot report is regenerated whenever the implementation or Learning records change, so a hash acknowledged earlier goes stale and the same gate comes back. Read `review_presentation` (findings and `summary`) before acknowledging; fix real findings first, then finish. Acknowledge under your own actor name and report it to the developer as `agent-loop-workflow`'s Decision & Review Presentation says.

## Learning Disposition Inputs

When only the acknowledgement and the Learning conclusion are open, `finish` returns one template for both. Read `review_presentation` and `verification.learning_disposition`, then fill both in the same call.

Supply exactly one truthful conclusion when `finish` prompts for it:
- `findings_recorded`: reusable evidence-backed findings exist (reference validated IDs).
- `no_durable_learning`: changes are task-local or already covered by authoritative guidance; while passing reviews recorded observations (`review_observations` is non-empty), `finish` also needs `--learning-reason <why they need no durable Learning>`.
- `follow_up_required`: an unresolved item remains that cannot safely be closed in this Contract.

## Optional Reflection

Reflection is not one of the workflow lifecycle phases. It is a read-only prompt primitive that may add scrutiny without becoming alternate close-out choreography.

When the task is ready to close, optional task reflection is:
```bash
tools/agent-loop/vendor/bin/agent-loop workflow reflect <task-id> --scope task
```
If it returns `RETURN_TO_REVIEW`, resolve that concrete review gap and return to `finish`. Do not translate reflection output directly into lifecycle state.

After successful completion, optional project reflection can surface future investment:
```bash
tools/agent-loop/vendor/bin/agent-loop workflow reflect <task-id> --scope project
```
Any resulting follow-up requires its own normal governance and approval.

### Bad vs Good Close-out

### Bad
```bash
# Bypassing finish with manual close and fabricated approvals
tools/agent-loop/vendor/bin/agent-loop workflow close TASK-1 --status done --accept-risk
```

### Good
```bash
# Governed review and finish loop when no pipeline review passed
tools/agent-loop/vendor/bin/agent-loop review code TASK-1
tools/agent-loop/vendor/bin/agent-loop review blindspots TASK-1
tools/agent-loop/vendor/bin/agent-loop finish TASK-1
```
