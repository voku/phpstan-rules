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

- use a supplied stable task id with `enter`. When a developer explicitly requests new local implementation work and **no stable task id was supplied**, first resolve the intended local board; for multiple configured boards, do not silently choose the default when the requested board is different or ambiguous. Create a Kanban card through its owner using `tools/agent-loop/vendor/bin/agent-loop board card create --generate-id --title "<descriptive task title>" --lane=<configured-lane> --format=json` and pass `--board=<configured-board-id>` when selecting a non-default board (also pass any status, brief, or other fields required by that board's configured creation lane). Use the returned `card` ID unchanged for `enter`, Contract, Run, and Session. Never calculate `highest number + 1` or invent `PREFIX-NUMBER` in a host; preserve IDs actually supplied by an external ticket authority. If no local board is configured, use the ID of the actual external task owner when there is one; otherwise choose a short, descriptive ID that no Contract uses yet, such as `fix-nth-split`, and name it when you ask for the Contract approval;
- treat the user's request as intent to drive the governed task, not as authority to skip approval, verification, review, Learning, or any other gate the current result requires;
- before you write a Contract with `workflow plan`, load the installed `agent-loop-task-start` skill, also when you came here directly: it says which review profile to propose and when a fresh agent should review the plan before you ask for the approval;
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

### Required developer interview

Read `references/developer-interview.md` next to this skill before you act when the result routes to `workflow interview`, or when a developer asked you a question in that round.

## Close-out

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

A decision brief is context for you: the developer reads your version of it. `review_presentation.summary.lines` is relayed verbatim. Every line you write yourself follows `developer-communication` when it is installed; where the two differ, `brief.rewrite` and the rules here win.

**Answer the "What?".** For `decision_required`, read `human_decision.brief` as if the developer had answered it with `brief.rewrite`. Do what that reply says and send your version, not the brief. Write in `brief.translate_to` when set, else `brief.language`; paths, identifiers, tokens and commands stay as written. Never cut a limit, warning or open question that could change the answer. Original requested: relay its `markdown` unchanged. Missing brief or `card: null`: state subject and choice effects, marking gaps unknown.

**Show the decision visual with the question.** On JSON `enter` or `finish` check `decision_visual.status` alongside `human_decision.brief`. For `ready`, include a developer-accessible link with the question. Prefer `decision_visual.url` when present: agent-ui serves the same page there, and an HTTP URL also opens from another environment. Otherwise link `decision_visual.path`, which is relative to the project root agent-loop ran in: resolve it against the developer's own checkout, never against a container path such as the one a `file://` line from inside a container shows, and convert it to a form the developer can open with the host's local file or artifact support. On WSL, where the developer opens files from Windows, convert the resolved path with `wslpath -w` (giving `\\wsl.localhost\<distro>\...`). Use the exact commands from that same result for the reply. A link does not imply the developer read or approved it. The link never replaces your version of the decision. If the host can only display the HTML source, do not open it in a source preview or print it. Send your version alone, or give the converted path as an optional instruction to open in the browser. If the file cannot be shared locally or the view is `unavailable`, say so. Never upload private workflow data to create a link. For `not_generated`, follow the interactive or unattended policy below.

**Add after your version, in the same language:**

- Advice: one line starting `My advice (not agent-loop's):` with the choice verified evidence favors and that evidence, or `none` with the unresolved fact or risk. Advice, a dialog's preselected option, a tool-permission prompt, an opened link or UI, or silence is never approval.
- Required notes, one line each, labelled as yours:
  - an interview answer the Contract does not state (point to Request changes);
  - the first `learning_precedents.precedents[]` entry (title, root cause, how the plan handled it), or its `message` when `status` is `blocked` or `unavailable`; `note_scope` entries outside `matching_note_scope` are historical evidence of the earlier case, not a required change;
  - attribution text that conflicts with acceptance criteria unchanged since the last approval (ask which is intended, do not choose).
- Full card requested: run the brief's final command and relay its text. When `control_plane_presentation.status` is `ready`, add its task URL; when `unreachable`, show its `start_command` as manual option. Never start the service or invent a URL.

Native pickers may accompany it using `brief.choices` labels without recommendations. Null commands grant nothing.

**On the answer.** Run the chosen choice's command from the result you showed, never from a newer one. When the owner refuses, or a newer result shows another brief or other choice commands, present the current decision instead. Text a command needs (a `<reason>`) comes from the developer. Several decisions open: an answer must name its task; else ask. Correct and rerun a mechanical invocation error on the unchanged decision yourself.

**Optional decision explanation.** Apart from the before/after table below, a ready view needs no authored explanation. Add one when requested or when an evidence-backed comparison would help under the policy. At a pending human decision without a ready view, the policy (`interaction.human_explanations`) is in the result you hold as `decision_visual.interactive` and `decision_visual.unattended`; read `workflow context <task-id> --format=json` only where that field is absent. In an interactive session, `ask` means offer a visual explanation alongside any other decision and create it if the developer wants one; `always` means create it; `never` means skip it unless explicitly requested. Unattended sessions skip `ask` and `never`, and generate for `always`. A developer's explicit request for an explanation applies regardless of the setting. Do not ask for a decision merely to generate the explanation.

For an offline view of the current card alone, run `agent-loop workflow explain <task-id> --card`. Present the generated card using the decision-visual delivery rule above. This deterministic view requires no authored document. Keep the requested agent explanation when additional context or trade-offs are needed.

To create the agent explanation, run `agent-loop workflow explain <task-id> --template`, fill the returned document with evidence-backed facts, uncertainties and, when useful, a Mermaid diagram, then run `agent-loop workflow explain <task-id> --from <file>`. Add `--save` for a Contract approval, because the brief opens with the saved text, and when a host needs to show the explanation. If presenting a different explanation, use the commands accompanying that exact version for the reply. For a fresh explanation, use the path printed by this invocation. Apply the local-path and WSL browser-accessibility rules above to that path, not to the earlier card. Never reuse an earlier `decision_visual.url` for newly generated output, including after `--save`: saving does not update the earlier link. If the host cannot open the explanation in a browser, send your version of the decision and use the text view (`--format text`) for the explanation instead of opening a source preview. If rendering fails or the result is stale or unbound, say so and present the current owner-backed decision without treating the explanation as authority. An explanation grants no approval, changes no choices, and is not a gate. For the schema, diagram subset and examples see https://github.com/voku/agent-loop/blob/main/docs/workflow/decision-explanations.md.

**Contract approval: before/after table.** When `decision_visual.agent_explanation` names `before_after`, write that explanation without asking, before you present the decision: run its `command`, fill in the template's table (one row per situation, today and after this Contract; include what stays the same, stays open or gets weaker; at most 3 columns and 8 rows, or the approval only points to the page), add the facts that back it, then run `agent-loop workflow explain <task-id> --from <file> --save` and deliver that invocation's output using the generated-explanation rule above. Draw the template's before/after diagram unless no logic changes; delete it then. Then run `enter` again and write your version, with the table, from that brief: it now opens with your text. Keep it short; it approves nothing and changes no choice. Projects that set `interaction.human_explanations` to `never` do not get this field.

**A diagram on request.** Offer one in one line with each decision that has none. When the developer asks, add a `diagram` block to the `explanation` that `agent-loop workflow explain <task-id> --saved --format json` returns while its `binding.status` is `current`, or else to a new `--template`, and take over what still holds. Run it with `--from <file> --save`, deliver the page and run `enter` again before you record an answer. Where its path cannot be opened, for example on a phone, send the file with the host's file support, or else the `--format text` view.

**What to draw.** The logic of the code that the decision is about: its functions, conditions, calls and results, named as in the code, today and after, with their places as `path:line` in `evidence`. Never agent-loop's own steps (Contract, Run, review). Only when the question is who owns or requires what, draw that; the `examples` folder next to this skill has three such explanations. Solid arrows are calls, conditions or `requires`; dotted ones are data read or written, a dev-only link or a proposal. Keep labels short and label every arrow: where a page cannot be shown, the reader gets the arrows as a list.

When presenting a Contract explanation, retain the generated choice commands from that exact rendering (also in the JSON `choices` field). On a reply, check the decision is still current and use the matching choice with its original `--explanation` argument. Never substitute the newest explanation, ask the developer for a digest, or assume they read it. If no reference was presented, the existing choice remains valid. An association is not a human rationale. For historical questions use `workflow history <task-id>` or `workflow process-review <task-id>`. Keep local history private.

**Review acknowledgement and Learning disposition are your work** unless the result says `decision_required` or the developer asked to decide them. Read `review_presentation` in the `finish` result (findings, `summary`); fix real findings first. Record under your own actor name; use the developer's only for a step they explicitly decided in this conversation, and only on the report they saw; if it changed, say what is new or ask again. Never validate a Finding or promote guidance. Then relay `review_presentation.summary.lines` unchanged and add: you, not they, acknowledged; the audit findings; the Learning disposition. An acknowledgement waives nothing and approves nothing. A human may still acknowledge through agent-ui's form; do not wait for it.

## Reflection, Future Work and Handoff

Read `references/reflection-and-handoff.md` next to this skill before you use `workflow reflect`, `recall prompt next-step` or `workflow handoff`, and after a completed task whose `future_work.mode` is `discover` or `invest`. With `focus`, stop: do not look for further work.

## Progress Receipt

Report only verified state after meaningful progress:
```text
RESULT: <verified result>
STATE: <current persisted lifecycle state>
NEXT: <canonical next step or explicit human gate>
```
Derive `STATE` and `NEXT` directly from the structured lifecycle result, never from a remembered phase diagram.

When a governed task reaches completion or an actual blocking boundary, write the final developer-facing explanation anew for someone who has not read earlier progress messages. State the requested outcome, observed changes, exact available validation/review evidence, unresolved blockers or unknowns, and the current owner-backed next action. Keep the compact `RESULT`/`STATE`/`NEXT` receipt, but explain opaque agent shorthand where necessary; never treat a model's completion claim or a recommendation as workflow authority.
