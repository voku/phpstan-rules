---
id: sec-adversarial-verification
title: "Executable Adversarial Verification"
category: verification
priority: HIGH
triggers: [suspected-vulnerability, untested-trust-boundary, reasoned-only-finding, auth-change, injection-sink-change]
tags: [security, verification, counterexample, negative-control, isolation]
---

# Executable Adversarial Verification

**Trigger Anchor:** When a suspected vulnerability can be exercised safely, build the smallest executable counterexample against one trust boundary, run it in an authorized isolated environment with synthetic data, and report what the run showed. Do not report the run itself as proof.

Execution is preferred when it is authorized, feasible and meaningful. It is never a gate. A reasoned finding with a concrete trust boundary and sink stays valid. Severity follows impact and exploitability, not whether a probe ran.

---

## Boundaries (always)

- Use only an authorized, isolated environment: the review workspace, an ephemeral container, or a scratch copy. Use synthetic fixtures and synthetic identities.
- Never probe a live production system, a shared staging system you do not own, real credentials, real user data or a third-party target.
- Never perform a destructive operation: no data deletion, no resource exhaustion and no irreversible state change outside the disposable fixture.
- Never run untrusted project-defined commands (scripts, hooks, make targets) beyond the authority the surrounding workflow already grants. Without that authority, report `reasoned` and name the command you would have run.
- A probe that would need any of the above is prohibited. Report the finding as `reasoned` with the boundary that stopped you. Do not report a refusal to probe as a finding.

## Reviewer independence and candidate integrity

- Probes are disposable. Write them outside the reviewed candidate, for example in a scratch directory or a temporary copy, and remove them afterwards.
- Never edit the implementation to make a probe run, never fix the defect, and never leave probe files, fixtures or generated state in the candidate tree. Check that the candidate tree is unchanged after probing.
- A probe is evidence for the review, not a regression test. It becomes a maintained test only when the task's own scope names it.

## Procedure

1. **Pick one boundary.** Name the trust boundary and the concrete sink or control: query builder, process call, file path, authorization gate or output template.
2. **Build the counterexample.** Use the smallest input that should cross the boundary if the defect is real: a wrong-tenant identity, a missing or forged credential, an injection or traversal payload, an unescaped markup string.
3. **Add a negative control where practical.** The same probe with a legitimate input (same tenant, valid credential, benign string) must succeed. This shows that the fixture reaches the intended code path, so the attack result is meaningful.
4. **Confirm the fixture reaches the boundary.** If neither the control nor the attack reaches the sink or gate (for example the request fails at routing, or a mock replaces the gate), the run tests nothing. Report it as inconclusive.
5. **Run through the project's existing harness.** Use its test runner or validation command inside the authorized boundary. Record the exact command.
6. **Classify the result:**
   - `reproduced`: the attack crossed the boundary and the negative control behaved correctly.
   - `not reproduced`: the attack was stopped at the intended control, and the negative control passed. Drop the finding, or keep it only as a lower-confidence observation with its remaining doubt stated.
   - `inconclusive`: the environment was unavailable, the fixture did not reach the boundary, the control failed, or the result is ambiguous.
   - `reasoned`: not executed. Say why: not authorized, not feasible, or not meaningful.

## Recording (sanitized)

End each finding line with a proof clause in this form:

```text
Proof: reproduced `<command>` -> <observed behaviour>; negative control <result>.
Proof: not reproduced `<command>` -> <control that stopped it>.
Proof: inconclusive `<command>` -> <why the run says nothing>.
Proof: reasoned (<why not executed>).
```

- Record commands and observations without credentials, tokens, session cookies, connection strings, personal data or secret-bearing environment values. Replace them with placeholders such as `<token>`.
- Summarize output. Never paste raw responses that may carry sensitive data.
- `reproduced` means only that this probe crossed this boundary in this environment. Exploitability in a real deployment still needs the trust-boundary reasoning that the severity rests on.

### Example

```text
src/InvoiceController.php:42: CRITICAL Invoice lookup is not scoped to the caller's organization (IDOR). Scope the query by organization_id. Proof: reproduced `vendor/bin/phpunit --filter InvoiceTenantProbeTest` -> synthetic user of org B read org A's invoice; negative control (org A user) passed.
```
