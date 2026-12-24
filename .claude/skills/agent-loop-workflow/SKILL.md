---
name: agent-loop-workflow
description: Operate a governed agent-loop task end to end, including implementation requests, by routing through enter/finish and obeying the lifecycle kernel's structured next step instead of reproducing workflow policy in host prose.
metadata:
  author: Lars Moelleken <lars@moelleken.org>
---

# Agent Loop Workflow

**Trigger Anchor:** Governed lifecycle execution -> route through `enter` and `finish`, obey canonical `next_action_kind` / `next_action`, present exact evidence for human decisions, never reproduce workflow state in chat.

## Ordinary Host Contract

Start or resume through the front door:
```bash
tools/agent-loop/vendor/bin/agent-loop enter <task-id> --format=json
```

Obey `next_action_kind` / `next_action` from that result. `AGENTS.md` already defines how to treat each kind, so this skill does not restate it: a third copy of a rule the router and the result both carry is a second source of truth that can drift from its authority.

A task router may choose a specialist skill, never a lifecycle phase. Only the current result routes task start/progress, Recall or repair, Learning, review, and close.

## End-to-End Implementation Front Door

When this skill is invoked for an end-to-end implementation request, keep the request ergonomic without creating a second workflow:

- use a supplied stable task id with `enter`. When a developer explicitly requests new local implementation work and **no stable task id was supplied**, first resolve the intended local board; for multiple configured boards, do not silently choose the default when the requested board is different or ambiguous. Create a Kanban card through its owner using `tools/agent-loop/vendor/bin/agent-loop board card create --generate-id --title "<descriptive task title>" --lane=<configured-lane> --format=json` and pass `--board=<configured-board-id>` when selecting a non-default board (also pass any status, brief, or other fields required by that board's configured creation lane). Use the returned `card` ID unchanged for `enter`, Contract, Run, and Session. Never calculate `highest number + 1` or invent `PREFIX-NUMBER` in a host; preserve IDs actually supplied by an external ticket authority. If no local board is configured, use the actual external task owner when available; otherwise stop and request a stable task ID or a configured board instead of inventing one;
- treat the user's request as intent to drive the governed task, not as authority to skip approval, verification, review, Learning, or any other gate the current result requires;
- do not predeclare a private sequence such as branch -> specs -> code -> PR -> merge; the current lifecycle result decides the next governed action;
- continue through `enter`, host work, and `finish` until the result reports completion or a real `decision_required` boundary.

This is the implementation front door. Do not add a parallel `implement` skill that copies the same lifecycle semantics.

## Session Question

When `enter` returns `session_question`, ask it once before host work, in prose or with the host's question dialog, and run the chosen `command` unchanged to save the answer. Skip it when no human is attending or the developer already stated how to work. While a decision is pending, ask it only after that decision is answered. It is never blocking, it is not a `decision_required` boundary, and the answer grants no approval. At a Contract approval whose card offers `approve_and_continue`, do not ask it separately: that choice answers it.

## Ambiguous New Work Items

A newly created task/card already supplies durable identity; being new does **not** by itself require an interview. After entering through the normal front door, a task router may select the installed `requirements-interview` specialist only when the card plus the smallest relevant repository evidence still leaves consequential behavior, scope, constraints, edge cases, acceptance criteria, or compatibility decisions unresolved.

When that specialist is useful:

- ground the interview in the durable task/card and repository evidence before asking questions;
- ask only for unresolved decisions that can change implementation or verification;
- hand the resulting implementation-ready contract back to the normal workflow/Contract owner;
- skip the specialist when the task is already implementation-ready.

The specialist clarifies intent only. It must not claim or move the card, approve the Contract, mutate source, perform implementation, or invent lifecycle state. Selecting it is specialist routing, not a new lifecycle phase, and it does not replace deterministic repository evidence such as the bounded discovery work owned separately by `agent-map`.

### Required developer interview (`contract.interview`)

A project can opt in to a developer interview before every Contract approval by committing `"contract": {"interview": "required"}` in `.agent-loop/init.json`. The setting is read as committed at the Contract base commit, so changing the working tree does not switch it off. While it is required, `workflow plan` and `enter` route to the round instead of the approval:

1. Read the evidence pack: `agent-loop workflow interview <task-id> --format=json`. It contains:
   - the Contract's gaps (`gap:<code>`);
   - passages of the project's rule documents such as MEMORY.md, AGENTS.md and ADRs (`path:line`), with the documents it skipped;
   - the answers already recorded in this round (`recorded_interview`);
   - the Map/Search leads.

   Every source is language-neutral. A recorded human answer settles its rule. A skipped document is unknown evidence, not missing evidence. How the code behaves now is not an intended business rule.
2. Compose the questions with the Recall recipe the pack renders under `clarification_prompt` (`developer-interview`, L2), inside its envelope. Ask about the business rules that no accepted evidence states, and about contradictions. Ask one decision per question, and give each question its `why` and the evidence it rests on. Do not ask what the evidence already settles. Record them with the returned `command_template`: `agent-loop workflow interview <task-id> --questions-file <file> --by <actor>`. If the evidence settles every rule, record no filler question. Instead, present the developer with the decision to waive the round, naming the VERIFIED anchors: `agent-loop workflow interview <task-id> --waive all --reason <reason> --by <named-actor>`. Never waive it on your own; once the developer chooses the waiver, run it as any decision (see Decision & Review Presentation).
3. The developer answers each question, or waives it with a reason, through the `decision_required` card. Present it as any human decision. Never answer or waive for the developer.
4. Approval opens once every question is answered or waived. The answers are recorded with the Contract, shown on the approval card and included in `workflow context`. Only what the approved Contract states binds: an answer becomes binding when a revised revision states it, for example as an `--acceptance` criterion derived from it, and the developer approves that revision. An answer the Contract leaves out stays non-binding and does not reach the execution or review briefing; leaving it out is not necessarily a deliberate exclusion. Before you relay the approval brief, compare the answers with the proposed goal, scope and acceptance criteria; each consequential answer the Contract does not state is a required note (Decision & Review Presentation). Never adopt, exclude or approve for the developer.

The round reports documentation gaps but writes no Learning proposal and no document. An interview record that exists but cannot be read blocks approval under any policy: repair it as the returned `host_work` says. If `workflow interview` reports `run_projection.status: failed`, your interview change is still recorded. Repair the Run as the returned `host_work` says, and do not record the change again.

The developer may ask you too, with or without the policy (`--ask-agent`). While one of their questions is open, the run policy routes to `agent-loop workflow interview <task-id> --respond <id> --text <response> --evidence <evidence-ref> --by <actor>`, and approval waits. Answer from what you actually read, and repeat `--evidence` once for each `path:line`, `gap:<code>` or scope path. When nothing you read settles the question, say so and name `unknown`. Never guess a business rule. Your response is evidence, not a decision.

When host-native mutation is complete, reconcile deterministic close-out through:
```bash
tools/agent-loop/vendor/bin/agent-loop finish <task-id> --format=json
```

Then obey the returned `next_action_kind` / `next_action` until `none` / complete. When a complete `finish` reports `isolated_workspace`, its reviewed change is still uncommitted in that Run worktree: perform its `host_work` (integrate the change, then remove the worktree).

## Commit preparation

Apply the router's commit-motivation rule to the actual commit selection
(including partial staging). The diff can show what changed; the task/card,
Contract, explicit decision, reproduced failure or documented constraint must
support why it was wanted. Distinguish the developer's intent from the agent's
implementation choice and planned from observed evidence.

When the reason is still missing, ask one specific question in the configured
developer-facing language, identifying what changed, what is known and what is
missing. For example: "The change removes the legacy fallback. Was the old
client retired, or must compatibility remain?" Do not infer retirement. Wait
for the real answer before the affected commit; record the answer through the
existing task/decision owner where appropriate and reuse it when still
applicable. Keep unrelated work moving. If the uncertainty affects product
intent or scope, stop the affected implementation earlier. Clarification is not
additional approval, nor proof of a technical assertion. A necessary recovery
checkpoint must describe its real purpose, not claim completed product work.

Use the repository's commit language, not a transient interaction-language
override. Keep private session details and sensitive evidence out of Git history.
Where a commit-msg hook is configured, it checks message structure, not semantic truth.

## Decision & Review Presentation

Two layers: what agent-loop generates (the decision brief, `review_presentation.summary.lines`) is relayed verbatim, and every line you write yourself follows `developer-communication`.

**Relay the brief.** For `decision_required`, relay available `human_decision.brief.markdown` unchanged if supporting `brief.render`. Otherwise print `human_decision.brief.lines` unchanged in one fenced text block and write no card of your own. Only when `brief.translate_to` is set, translate the prose (not paths, identifiers, state tokens or commands) and say the translation is yours. `developer-communication` shapes only your own lines; it never shortens the brief. Missing brief or `card: null`: state exact subject and choice effects, marking gaps unknown.

**Show the decision visual with the question.** On JSON `enter` or `finish` check `decision_visual.status` alongside `human_decision.brief`. For `ready`, include a developer-accessible link with the question. Prefer `decision_visual.url` when present: agent-ui serves the same page there, and an HTTP URL also opens from another environment. Otherwise link `decision_visual.path`, which is relative to the project root agent-loop ran in: resolve it against the developer's own checkout, never against a container path such as the one a `file://` line from inside a container shows, and convert it to a form the developer can open with the host's local file or artifact support. On WSL, where the developer opens files from Windows, convert the resolved path with `wslpath -w` (giving `\\wsl.localhost\<distro>\...`). Use the exact commands from that same result for the reply. A link does not imply the developer read or approved it. The link never replaces the brief. If the host can only display the HTML source, do not open it in a source preview or print it. Relay the brief alone, or give the converted path as an optional instruction to open in the browser. If the file cannot be shared locally or the view is `unavailable`, say so. Never upload private workflow data to create a link. For `not_generated`, follow the interactive or unattended policy below.

**Your lines come after the block, in the language you relayed it in.**

- Advice: one line starting `My advice (not agent-loop's):` with the choice verified evidence favors and that evidence, or `none` with the unresolved fact or risk. Advice, a dialog's preselected option, a tool-permission prompt, an opened link or UI, or silence is never approval.
- Required notes, one line each, labelled as yours:
  - an interview answer the Contract does not state (point to Request changes);
  - the first `learning_precedents.precedents[]` entry (title, root cause, how the plan handled it), or its `message` when `status` is `blocked` or `unavailable`; `note_scope` entries outside `matching_note_scope` are historical evidence of the earlier case, not a required change;
  - attribution text that conflicts with acceptance criteria unchanged since the last approval (ask which is intended, do not choose).
- Full card requested: run the brief's final command and relay its text. When `control_plane_presentation.status` is `ready`, add its task URL; when `unreachable`, show its `start_command` as a manual option. Never start the service or invent a URL.

Native pickers may accompany the brief using `brief.choices` labels without recommendations. Null commands grant nothing.

**On the answer.** Run the chosen choice's command from the result you showed, never from a newer one. When the owner refuses, or a newer result shows other brief lines or choice commands, present the current decision instead. Text a command needs (a `<reason>`) comes from the developer. Several decisions open: an answer must name its task, otherwise ask which one. Correct and rerun a mechanical invocation error on the unchanged decision yourself.

**Optional decision explanation.** Apart from the before/after diagram below, a ready view needs no authored explanation. Add one when requested or when an evidence-backed comparison would help under the policy. At a pending human decision without a ready view, the policy (`interaction.human_explanations`) is in the result you hold as `decision_visual.interactive` and `decision_visual.unattended`; read `workflow context <task-id> --format=json` only where that field is absent. In an interactive session, `ask` means offer a visual explanation alongside any other decision and create it if the developer wants one; `always` means create it; `never` means skip it unless explicitly requested. Unattended sessions skip `ask` and `never`, and generate for `always`. A developer's explicit request for an explanation applies regardless of the setting. Do not ask for a decision merely to generate the explanation.

For an offline view of the current card alone, run `agent-loop workflow explain <task-id> --card` or use `agent-loop enter <task-id> --visual` at entry. Present the generated card using the decision-visual delivery rule above. This deterministic view requires no authored document. Keep the requested agent explanation when additional context or trade-offs are needed.

To create the agent explanation, run `agent-loop workflow explain <task-id> --template`, fill the returned document with evidence-backed facts, uncertainties and, when useful, a Mermaid diagram, then run `agent-loop workflow explain <task-id> --from <file>`. Add `--save` only when a host needs to show the explanation. If presenting a different explanation, use the commands accompanying that exact version for the reply. For a fresh explanation, use the path printed by this invocation. Apply the local-path and WSL browser-accessibility rules above to that path, not to the earlier card. Never reuse an earlier `decision_visual.url` for newly generated output, including after `--save`: saving does not update the earlier link. If the host cannot open the explanation in a browser, relay the brief and use the text view (`--format text`) for the explanation instead of opening a source preview. If rendering fails or the result is stale or unbound, say so and present the current owner-backed decision without treating the explanation as authority. An explanation grants no approval, changes no choices, and is not a gate. For the schema, diagram subset and examples see https://github.com/voku/agent-loop/blob/main/docs/workflow/decision-explanations.md.

**Contract approval: before/after diagram.** When `decision_visual.agent_explanation` names `before_after`, write that explanation without asking, before you present the decision: run its `command`, keep the template's before/after diagram and draw in it the code or behavior today and after this Contract, add the facts that back it, then run `agent-loop workflow explain <task-id> --from <file> --save` and deliver that invocation's output using the generated-explanation rule above. Keep it short; it approves nothing and changes no choice. Projects that set `interaction.human_explanations` to `never` do not get this field.

**Diagram examples.** The `examples` folder next to this skill holds reviewed explanations of real, already decided decisions: a gate, an ownership boundary and a dependency direction. Read the one closest to your question before you draw. They show the shape, not the answer; check every claim of your own against the current repositories. Keep one arrow convention: solid arrows are calls, gates, ownership or `requires`; dotted arrows are data read or written, a dev-only link or a proposal; say so in the caption, and label every arrow.

Draw for two readers. The HTML page draws grouped, branching diagrams faithfully. The terminal draws neither groups nor anything wider than itself and prints the text version instead, a list of every arrow. So put groups and detail in the diagram, keep node labels short and every arrow labelled so that list reads on its own, and let the facts and alternatives carry what a diagram cannot. When browser delivery is unavailable, the text view and the brief must stand on their own.

When presenting a Contract explanation, retain the generated choice commands from that exact rendering (also in the JSON `choices` field). On a reply, check the decision is still current and use the matching choice with its original `--explanation` argument. Never substitute the newest explanation, ask the developer for a digest, or assume they read it. If no reference was presented, the existing choice remains valid. An association is not a human rationale. For historical questions use `workflow history <task-id>` or `workflow process-review <task-id>`. Keep local history private.

**Review acknowledgement and Learning disposition are your work** unless the result says `decision_required` or the developer asked to decide them. Read `review_presentation` in the `finish` result (findings, `summary`); fix real findings first. Record under your own actor name; use the developer's only for a step they explicitly decided in this conversation, and only on the report they saw; if it changed, say what is new or ask again. Never validate a Finding or promote guidance. Then relay `review_presentation.summary.lines` unchanged, like a brief, and add: you, not they, acknowledged; the audit findings; the Learning disposition. An acknowledgement waives nothing and approves nothing. A human may still acknowledge through agent-ui's form; do not wait for it.

## Prompt Controls & Reflection

- **Controls:** `checkpoint-autonomy` and `momentum` tune execution behavior without changing lifecycle authority.
- **Review Loop:** `RETURN_TO_REVIEW` routes identified review defects back through the lifecycle kernel.
- **Reflection:** Reflection is deliberately **not** another lifecycle phase. Use it only when additional scrutiny is useful:
  ```bash
  tools/agent-loop/vendor/bin/agent-loop workflow reflect <task-id> --scope task
  tools/agent-loop/vendor/bin/agent-loop workflow reflect <task-id> --scope project
  ```

### Outcome-aware next-step prompt

When an agent has evidence of completion, a stalled approach, or an inconclusive
investigation and would benefit from a fresh direction, optionally render:

```bash
tools/agent-loop/vendor/bin/agent-loop recall prompt next-step
```

This is a context-light, Recall-owned recommendation primitive, not a new phase
or permission to execute a proposed follow-up. Unlike governed `workflow reflect`,
it does not assume `ready_to_close` or `complete`. The host must still re-ground
current authority and follow the canonical `enter`/`finish` result. Do not
automatically repeat it after every step or manufacture work on a clean stop.

## Reflection Eligibility and Post-completion Future Work

Reflection eligibility depends on its scope:

- `task` reflection is allowed at `ready_to_close` or `complete` to inspect the current task. If it returns `RETURN_TO_REVIEW`, resolve the concrete gap and return to the normal review flow.
- `project` reflection is allowed only after the current task is `complete`; it is blocked at `ready_to_close`.

Apply `future_work.mode` to post-completion project reflection exactly:

- `focus` — stop. Do not proactively search for adjacent future work.
- `discover` — run one bounded project reflection with `tools/agent-loop/vendor/bin/agent-loop workflow reflect <task-id> --scope project`, report the strongest evidence-backed direction (or explicitly report that no worthwhile investment direction was found), and do not prepare or execute follow-up work.
- `invest` — run the same bounded project reflection. When it identifies an evidence-backed direction worth preparing, use the repository's existing task/Kanban owner to prepare at most `future_work.max_follow_up_slices` independent follow-up candidates. Take each candidate's identity from the owner, exactly as projected in `future_work.follow_up_task_identity` (`agent-loop board card create --generate-id ...`), and use the returned card ID unchanged as its task id; never pick "highest number + 1", which independent branches compute identically. Do not approve or execute them automatically.

Follow-up execution requires its own normal governance/approval.

## Durable Handoff

When preserving bounded conversation context for a future agent in a task/card:
```bash
tools/agent-loop/vendor/bin/agent-loop workflow handoff <task-id> --context '<bounded handoff notes>'
```
This binds notes to the governed Run/Session and compiles Recall's `todo-card-handoff` recipe into `system.md`.

### Bad vs Good Workflow Execution

### Bad
```text
# Chat-based lifecycle invention: skipping enter/finish, fabricating approvals
"I'll skip agent-loop enter and just edit the code directly, then close the ticket."
```

### Good
```text
# Canonical lifecycle routing: enter -> host work -> finish -> complete
RESULT: Parser updated to handle multiline docblocks.
STATE: ready_to_close TASK-1 rev 1
NEXT: tools/agent-loop/vendor/bin/agent-loop finish TASK-1 --format=json
```

## Progress Receipt

Report only verified state after meaningful progress:
```text
RESULT: <verified result>
STATE: <current persisted lifecycle state>
NEXT: <canonical next step or explicit human gate>
```
Derive `STATE` and `NEXT` directly from the structured lifecycle result, never from a remembered phase diagram.

When a governed task reaches completion or an actual blocking boundary, write the final developer-facing explanation anew for someone who has not read earlier progress messages. State the requested outcome, observed changes, exact available validation/review evidence, unresolved blockers or unknowns, and the current owner-backed next action. Keep the compact `RESULT`/`STATE`/`NEXT` receipt, but explain opaque agent shorthand where necessary; never treat a model's completion claim or a recommendation as workflow authority.
