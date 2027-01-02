---
name: agent-loop-task-start
description: Define durable task intent for a governed agent-loop task, then route startup through the lifecycle kernel instead of reproducing preparation or discovery choreography in host guidance.
metadata:
  author: Lars Moelleken <lars@moelleken.org>
---

# Agent Loop Task Start

**Trigger Anchor:** Starting a task or defining durable Contract intent -> recover reversible bootstrap, route through `enter`, define durable scope and validation, obtain the Contract approval the lifecycle asks for before mutating code.

## Pre-Lifecycle Workspace Bootstrap

A fresh or isolated checkout may lack `vendor/`, the public remote, a sibling checkout, `gh`, push credentials or a preferred PR helper. None of these alone blocks a task. Restore only what the repository's declared workflow needs to run: inspect the worktree and remotes, fetch or add the public repository remote, install the already-declared Composer dependencies, get required public sibling checkouts, find out which host/GitHub capabilities there are without printing credentials, and create an isolated branch or worktree.

This bootstrap creates or approves no owner state (Contract, Session, Recall, Finding, proposal) and authorizes no product-code change. As soon as the lifecycle CLI runs and an isolated workspace exists, continue with the front door below. When remote mutation stays unavailable, continue all local inspection, implementation, validation and commits that current authority permits.

## Start Through The Front Door

Start or resume with:
```bash
tools/agent-loop/vendor/bin/agent-loop enter <task-id> --format=json
```

For a new task, the kernel returns a `command_template` PLAN command. Fill missing Contract inputs from the request and repository evidence, execute without extra human confirmation, then call `enter` again and obey the structured `next_action_kind` / `next_action`.

Approval records authority for the exact Contract revision; Run, Session and Recall preparation happens deterministically behind `enter`. Never fabricate an approval actor. Approve a Contract yourself only when the lifecycle returns `workflow approve ... --delegated` as a `command_template`; use your own agent name in `--by`, never a person's, and never add `--delegated` to a `decision_required` approval. After a delegated approval, do not select another profile or reviewers unless the developer asked; the one exception is a committed `prose_review_profile` for a confirmed pure-prose task (see below). When you record a named human's explicit decision for them, keep their name in `--by` and pass `--recorded-by <your agent name>`; both are self-asserted attribution, not authenticated identity.

For one small fix, `tools/agent-loop/vendor/bin/agent-loop quick "<goal>" --file=<path> --verify="<test command>"` replaces plan, approval and pipeline. Without `--verify`, a PHP file is only syntax-checked. `quick` approves its own Contract and has no independent review, so use it only when the developer asked for exactly this change in this conversation and all of this holds: at most two existing files and the CHANGELOG, 60 lines added plus removed, nothing left to decide, no change, even if requested, to a public interface (names, parameters, types), dependency, persisted data or what a safeguard enforces, and the fix keeps security, compatibility requirements and unrelated results, exceptions and side effects. Leave `--actor` out, so the record names no person who approved nothing. When one point is missing or unclear, or `quick` refuses, use `workflow plan`.

When you present a Contract for approval, propose an execution profile with its reason. Select one (`workflow execution-profile`, before the first `enter`) only on the developer's word. Choose by what the change can break, not by its size:

- `surgical` (one fresh review): a localized correction or addition with a regression test, such as one condition, one output field or a wording fix.
- `standard` (independent correctness and blindspot reviews; the default): work across several components, and every change to what a safeguard enforces (review prompts and reviewer instructions, approval, commit authority, evidence acceptance). Such a change keeps two independent reviews.
- `hardened` (adds architecture review, a hardening stage and independent verification): when the developer asks for it, or when a failure of the change would be hard to notice or to undo.

Before you ask for the approval, look for what a build could misunderstand and for what it could harm by doing exactly what the plan says. Have a fresh agent review the plan first when a material requirement has at least one of these:

- an ambiguous input domain: it is open which inputs, callers, states or people it covers;
- undefined expected behavior: for something it covers, careful readers could expect different results;
- conflicting constraints: another requirement, or something that must stay as it is, demands a different result for the same input;
- insufficient verification: every listed check could pass and the requirement still be missed;
- significant consequences: it gives or restores access, shows personal data, moves money, deletes something or takes another step that is hard to undo. This counts for a clear requirement too: a precise plan can be unsafe, and a passing test only shows that the build follows it.

Decide by meaning, not by words. "All", "any" and "no" can point to an open question, but never justify a review on their own. "`composer.json` gets no new dependency" is universal and precise: a diff decides it. "Reject unusual orders" has no such word and is open: nothing says which orders are unusual. If you are unsure, look for one counterexample aimed at the uncertainty: a concrete input for which the plan allows two results. A deterministic check or a clearly defined invariant may already settle an open question; then this question needs no review. If you can close the gap yourself from the request or the repository, do that first.

Use the `agent-loop-blindspot-reviewer` subagent, or a fresh agent with the `agent-loop-blindspot-review` skill. Give it the Contract and the repository, not your reasoning. Check each blocking finding yourself, put the confirmed ones into the Contract with `workflow plan --supersede`, and then ask once for the approval of that revision and say what the review changed. One review of a plan is enough. This is advice, not a lifecycle stage: never count it as one of the independent reviews of the finished change.

When `enter` returned `references.project_planning`, the project committed planning choices. Use them for this proposal:

- `prose_review_profile`: for a task whose actual changes are confirmed pure prose, propose this profile with its reason in the approval message (it can be `manual`, which runs no review), then select it after approval and before the next `enter`. The developer's approval of the message that names the profile is the word to select it. Under delegated approval the committed value counts as the developer's word for a confirmed pure-prose task and for nothing else. If the finished diff is no longer pure prose, supersede the Contract and use the normal profile.
- `blindspot_policy: when_evidence`: for any other task, propose the correctness review alone (`--profile standard --reviewers correctness`; `--reviewers` replaces a configured `review.reviewers` list, so name its other reviewers too) unless concrete evidence (a concrete risk, a cross-component effect, a recurrence, a relevant finding) calls for the blind-spot reviewer too. `hardened` still applies where the list above calls for it.
- `project_default`: propose nothing because of this setting.

Keep the normal choice above when the classification is uncertain, or when the change touches templates, commands, agent instructions or what a safeguard enforces. Required reviewers always stay.

When `enter` returned `references.external_ci`, the project's external CI runs those checks and a task finishes without waiting for them. Leave them out of `--validation` and list the focused commands that prove this change; list such a check only when the task needs its result before it finishes. When the reference names `prepare` commands, list the needed one before a command from a Git-ignored path such as `vendor/bin`. Never report it as passed: Loop did not verify it.

## Contract Intent & Scope

A PLAN must carry enough durable intent that future agents do not need the chat context:
- **Task ID:** Reuse a supplied stable external identifier (e.g. `ISSUE-123`). For an explicitly requested new local card without one, follow `agent-loop-workflow` to obtain the Kanban owner's generated card ID and reuse it unchanged. Never derive an ID by incrementing a branch-local maximum.
- **Scope (`--file` / `--scope`):** Smallest stable boundary containing the change (single file or cohesive component directory plus tests; never the entire repo root).
Before requesting Contract approval, identify the behavior being changed and inspect existing tests that assert it, including CLI inputs, persisted fields, outputs and error cases. Include affected test files and directly required companion files, such as the translation catalog for changed user-facing text, in the proposed scope. Inspect the owning integration rather than waiting for a test failure to reveal an obvious companion. Treat filename matches and search hits as leads, not proof of affected behavior.

With `enter TASK --request '<task description>' --format=json`, inspect the ranked Map candidates, structural slices and blind spots before proposing scope. Also inspect behavior assertions, CLI, browser, JavaScript/TypeScript, build, deployment and runtime integration when relevant. Only grounded dependencies belong in the proposed scope.

Before planning, name the callers and tests that the change affects, and any other reader of a persisted field it changes, and read those tests' assertions before choosing scope. Choose the tool as `agent-loop-investigate` says. With a current Map, one way is `tools/agent-loop/vendor/bin/agent-loop enter <task-id> --target '<Class>::$property' --target '<Class>::method' --format=json`: it returns the declaring file and the test/source files that reference it under `references.target_evidence` (authority `none`, bounded, never scope). Name the persisted field or method whose behavior changes, not only the class.

Stale or unavailable Map evidence, an abstention, an empty list or `references: not_indexed_for_language` (for example TypeScript) is missing evidence, not "no affected tests". Then search the repository by hand (for example `git grep` for the symbol) and read the matching tests before choosing scope.

When the optional developer tool `itp-context-source-hints` is installed, run it on the relevant PHP files, before the plan and, when useful, on the files of the approved Contract (`vendor/bin/itp-context-source-hints --root=. --file=src/Ui/View.php`). It prints `#[Rule]` identifiers and source digests. Read the source of the rule enum for `verifiedBy` tests, `refs` (including ADRs) and `changeGuidance`. This is low-authority context: it never changes Contract authority, and a missing tool or a file without rules proves nothing.

For a required **scope-only** expansion after approval, add all paths in one command:
`tools/agent-loop/vendor/bin/agent-loop workflow plan TASK --by ACTOR --supersede --add-scope PATH --format=json` (repeat `--add-scope` for each path). Goal, validation, acceptance and other Contract intent stay. When a review or a clarification shows that one acceptance criterion claims more than was meant, supersede with that criterion reworded and nothing else changed. It is a new revision that needs its own approval, never a new reading of the approved one.

When every added path matches the project's `contract.focused_test_paths`, the new revision carries the current approval as long as the approved revision and its Run allow it. Decide from the `workflow plan` result, not from the file names:

- `approval.state: "carried"`: no new human approval is needed. Continue with `enter`: `run_transition` says whether it continues the open Run at its current stage or replaces it, for example because its Session was dropped.
- Any other result routes to `decision_required`: it is an unapproved revision and drops the active working Session. Present the revised scope for named human approval before resuming. A `[WARN]` line, when there is one, says why the approval was not carried.

Never exempt scripts, documentation or tests from scope authority automatically.

- **Validation (`--validation`):** Real executable command (`composer ci` or focused test), one command per flag. `finish` needs passing evidence for each entry on its own, so a `;`, `&&` or `||` chain is a single all-or-nothing obligation that tends to fail late and force a new Contract revision with a new approval; `workflow plan` warns about it.
- **Acceptance:** Specific outcome criteria that must hold. With the PLAN template, `enter` returns Recall's `acceptance-criteria` recipe under `references.acceptance_criteria_prompt` (text output prints it): apply it to every criterion before `workflow plan`.

### Bad vs Good Contract Plan

### Bad
```bash
# Vague placeholders, repository-wide scope, unexecutable validation
tools/agent-loop/vendor/bin/agent-loop workflow plan TASK-1 --by model --file . --goal "<goal>" --validation "make sure tests pass"
```

### Good
```bash
# Focused file owners, explicit goal, executable test gate
tools/agent-loop/vendor/bin/agent-loop workflow plan TASK-1 \
  --by model-agent \
  --file src/Parser.php \
  --file tests/ParserTest.php \
  --goal "Fix handling of multiline docblocks in Parser" \
  --validation "vendor/bin/phpunit tests/ParserTest.php"
```

## Existing Work Preflight

Inspect overlap before invention. For non-trivial work, inspect bounded relevant current/recent work when the host can do so cheaply. An open PR is not correctness evidence. Classify useful candidates as landed, active, superseded, abandoned, or independent, then try to **falsify it** against current task intent before creating a competing implementation.

When evidence shows an existing candidate already owns the same change, close superseded work instead of creating a competing implementation. If external history is unavailable, continue from current repository evidence and state the limitation.

Do not turn this preflight into a new lifecycle state. It informs Contract intent; the lifecycle kernel still owns what happens next.

## External Reference Preflight

Use this preflight **only** when the task is explicitly defined relative to an upstream implementation, specification, prior version, or other external authority. Before running `workflow plan` or sealing scope for approval:
- state what is included, excluded, and still unknown;
- distinguish a direct port from an adaptation (`adapt upstream checks` must not silently become `port upstream checks wholesale`);
- do not claim parity from a partial inventory;
- intentionally scope to one rule or behavior when reference is too broad;
- record that surface as unknown if evidence cannot establish it.

This is evidence for choosing Contract intent, not a new lifecycle state. Do not turn it into a parallel discovery workflow.

## Operating Prompts

Recall owns the recipe semantics. Do not restate RED/GREEN/REFACTOR here; the selected Recall recipe owns those constraints.

- For behavior-changing work with a meaningful automated test seam, select `test-driven-development` using the Recall-owned manifest:
  ```bash
  tools/agent-loop/vendor/bin/agent-loop workflow plan <task-id> \
    --by <actor> \
    --file <path> \
    --goal <goal> \
    --validation <validation> \
    --operating-prompt-manifest tools/agent-loop/vendor/voku/agent-recall-compiler/resources/skills/agent-recall-consumer/operating-prompts.json \
    --operating-prompt '{"id":"test-driven-development","arguments":{}}'
  ```
- For a specific bug claim that first needs proof, select `reproduce-before-fix`. Do not stack both recipes.

## After PLAN

When the PLAN output carries `learning_precedents` (in text: "Learning precedent"), weigh them before you return to `enter`: each entry of `learning_precedents.precedents[]` is a LearningNote whose earlier case matched this candidate's files or tags. When its `status` is `blocked` or `unavailable`, the list is empty: relay its `message` with the approval request instead. Read each note's guidance and root cause, then check against the current repository whether that root cause applies to this change, for example whether a file the guidance couples with yours exists and would have to change. Revise the candidate with `workflow plan --supersede` (`--add-scope`) only where that evidence justifies it, and leave the scope as it is when the precedent does not apply. This needs no human and is no acknowledgement step: nothing is recorded per note, and an unrelated precedent costs one look. After a `--supersede`, a note already weighed for this candidate needs no second look; weigh only the new ones.

Return to:
```bash
tools/agent-loop/vendor/bin/agent-loop enter <task-id> --format=json
```
For `decision_required`, follow the decision presentation guidance in `agent-loop-workflow`.
Obey the canonical next step from `next_action`. Lower-level tools (`map`, `session`, `recall`) are diagnostics/recovery tools, not mandatory startup choreography.
