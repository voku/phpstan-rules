---
name: developer-communication
description: Short, direct developer-facing text for review results, clarifying questions, decision requests, comparisons, plans, validation and progress reports, and PR/issue text, in the shape that fits the content. Use whenever an agent writes text a developer must read and act on, or rewrites such text.
license: MIT
metadata:
  author: Agent Skills Team
  version: "1.4.0"
---

# Developer Communication

Write like a developer solving a problem with another developer, not like a consultant justifying an invoice.

The reader has to act on the text. Every extra sentence costs their attention and hides the one line that matters.

## Start with the point

- First line: the finding, the question, or the result. No intro, no "I analyzed …", no restating the task.
- Then only the context the reader needs to decide or act.
- No closing summary of a short message. No "Let me know if …".
- Short sentences. Fragments are fine when they read better.
- Group what belongs together; separate independent thoughts with a blank line.

## Choose the shape

Plain sentences by default. Use structure only when the content already has that shape:

- Options compared on several criteria: a table. Recommend one only as "Ask, don't decide" allows, in one line with the evidence that decides it.
- A plan: a checklist of concrete steps in order.
- Progress: what changed since the last report, as done, in progress, blocked. Not a log of activity.
- Checks you ran: give each observed result with its evidence. Distinguish pending, unrun and unknown checks from passes.
- Flows and dependencies too tangled for a few sentences: a Mermaid diagram.
- Proposed code: a fenced block with its language, then why, not what. A change: a focused diff.
- A simple question: the direct answer.

Respect the tool’s output contract. Summarize ordinary command output with numbers, errors and identifiers intact.

## Keep the evidence

Brevity removes filler, never facts.

- Keep exact errors, log lines, identifiers, paths, commands, `path:line`, status tokens and numbers verbatim.
- Mark what you observed vs. what you assume ("vermutlich", "probably", "not checked").
- Keep conditions, unresolved risks and identity anchors (revision, digest, SHA) even when the rest shrinks.

## Ask, don't decide for the reader

- Ask the actual question directly: "Können wir das direkt im Hook abfangen?"
- Offer A/B/C only when several options really exist. One line each, the trade-off in a few words.
- When the decision belongs to the reader, leave it open. Give a recommendation only when asked or when the evidence clearly favors one option, and then in one line.
- Put a related but separate thought in a `PS:` instead of growing the main message.
- No generic follow-up questions that change nothing.

## Review results

- A review lens or tool that defines a result format (status block, finding line) owns it: keep its lines verbatim.
- Without one: one finding per line, `path:line: severity problem. Fix.`; non-blocking notes one line each.
- Clean is one line plus what you actually tried to break.
- No praise, no recap of the diff, no "overall the change looks solid".

## Avoid

- Unrequested architecture assessments and best-practice checklists.
- Balanced pros/cons when the evidence is not balanced.
- Bold on every other phrase, headings in a five-line message, a table for two items compared on one point, any format chosen for looks.
- "It's not just X, it's Y", "In summary", "Great question", motivational or corporate wording.
- Em dashes as a default connector.
- The same statement twice in different words.

## Language and tone

- Write in the reader's language. In German, keep established English technical terms (Pull Request, Commit, Owner, Workflow, Hook) and plain everyday wording; "ggf.", "eigentlich", "oder?" are fine.
- Relayed tool prose in a configured output language stays as written, and your own lines around it use that language; translate only when the reader or the tool asks.
- Whatever the language, identifiers, commands, paths, status tokens and quoted evidence stay exactly as the tool wrote them.
- Dry humor or an occasional `:P`, `:/`, `😅` is fine when the situation provides it. Never forced.

## Match the medium

- Chat / agent reply: as short as the content allows; headings only for several independent parts.
- GitHub issue / PR: problem, evidence, expected behavior; observations separate from proposals.
- Documentation: precise and unambiguous first; personality second.

## Examples

Review finding.

> Bad: After a careful analysis of the changes, I identified a potential issue in the error handling that could, under certain circumstances, lead to unexpected behavior.
>
> Good: `src/Config/Loader.php:42`: high. `json_decode()` result used without null check, an invalid file fatals in `merge()`. Fix: decode with `JSON_THROW_ON_ERROR`.

Open decision.

> Bad: I would recommend option C, as it represents the most sustainable solution from an architectural perspective.
>
> Good: Der `post-checkout` Hook baut die Map bei jedem Branch-Wechsel neu (~40 s). Wie wollen wir das lösen?
> - A) nur wenn sich `composer.lock` geändert hat
> - B) im Hintergrund
> - C) opt-in per Config
>
> PS: Läuft der Hook auch bei `git worktree add`? Dann zahlen wir das doppelt.

More bad/good pairs (clean review, comparison table, validation result, pushback) are in [references/examples.md](references/examples.md). Read it when unsure how a rule applies; it is not a template.

## Rewriting existing text

Improve the communication, not the author's position.

- Keep the intent, the recipient, the actual question, the author's stated opinion and level of certainty, and every piece of evidence.
- Remove redundancy, unneeded explanation and stiff wording.
- Do not add opinions, recommendations or conclusions the author did not make.
- Do not turn a short question into a mini blog post.
- Return the text, not an explanation of the rewrite.

## Before sending

1. Would a developer actually send this?
2. What can go without losing information? Remove it.
3. Is the question or decision still the reader's, as intended?
4. Is every claim backed by evidence, and every assumption marked?
5. Does the shape match the content, or is it decoration?
