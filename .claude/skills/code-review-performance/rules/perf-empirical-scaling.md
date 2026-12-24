---
id: perf-empirical-scaling
title: "Empirical Scaling and Regression Evidence"
category: measurement
priority: HIGH
triggers: [suspected-n-plus-one, query-in-loop, repeated-io, unbounded-collection, memory-growth, suspected-regression, reasoned-only-cost-claim]
tags: [performance, measurement, operation-counts, scaling, regression, negative-control, isolation]
---

# Empirical Scaling and Regression Evidence

**Trigger Anchor:** When a suspected cost problem can be exercised safely, measure it. Use deterministic operation counts across increasing synthetic input sizes, and compare them with the expected behaviour and a negative control. Report what the measurement shows; do not report the run itself as proof.

Measurement is preferred when it is authorized, feasible and meaningful. It is never a gate. A reasoned finding tied to a concrete cost path stays valid. Severity follows impact: the cost growth multiplied by the input sizes the path can realistically reach. A measurement alone never sets severity.

---

## Boundaries (always)

- Use only an authorized, isolated environment: the review workspace, an ephemeral container, or a scratch copy. Use synthetic, representative fixtures and the project's existing test or benchmark tooling.
- Keep input sizes and run time bounded. Never load-test a production or shared staging system, and never exhaust resources outside the disposable fixture.
- Never run untrusted project-defined commands beyond the authority the surrounding workflow already grants. Without that authority, report `reasoned` and name the command you would have run.
- A probe that needs any of the above is prohibited. Report the finding as `reasoned` with the boundary that stopped you. Do not report a refusal to probe as a finding.

## Reviewer independence and candidate integrity

- Probes are disposable. Write them outside the reviewed candidate and remove them afterwards. To compare with the base, check the base out into a separate scratch worktree; never switch or edit the candidate checkout.
- Never edit the implementation to make a probe run, and never apply the optimization. After probing, check that the candidate tree is unchanged.
- A probe is evidence for the review, not a regression test. It becomes a maintained test only when the task's own scope names it.

## What to measure

1. **Operation counts first.** Count queries (query log or connection counter), remote calls and file reads (a spy on the existing seam), loop iterations, and allocated objects or peak memory (`memory_get_peak_usage()` or the language's equivalent). Counts are deterministic; prefer them to timings.
2. **Wall-clock time only as support.** Use the same machine, a warm-up, several runs, and a ratio between sizes rather than an absolute threshold. A timing alone never establishes a finding.
3. **State the expected behaviour first.** For example: a constant number of queries per request, constant memory for a streamed export, one remote call per batch, or zero calls when the data is already loaded. Zero can be the correct count. Prove separately that the measured path ran, for example by checking the result, an assertion in the probe, or a counter on a call that must happen.

## Growth and regression

- **Growth across sizes.** Run the same fixture at three or more sizes, for example 10, 100 and 1,000. Compare the counts with the expected behaviour and with the negative control. Linear growth is a defect when constant behaviour is expected: `1+N` queries where an eager load keeps 2, or memory that grows with row count where streaming should keep it flat.
- **Observed scaling is not proven complexity.** A few sizes give empirical evidence of a growth trend within the tested range, not a mathematical proof of a Big-O class. Say "grew from 11 to 1,001 queries across 10 to 1,000 rows", not "is O(N)".
- **Regression against the base.** Run the same fixture and command on the base worktree and on the candidate under comparable conditions. Report a regression only when the deterioration is material and repeatable, not for a numerical difference within noise.
- **Negative control.** Where practical, run the alternative the finding recommends (eager load, batch call, hash lookup, generator), or the base, on the same fixture. It must show the expected behaviour. If it does not, the fixture is wrong and the result is inconclusive.

## Result classes

| Class | Meaning | Reported as |
| --- | --- | --- |
| `measured regression` | Material, repeatable deterioration from base to candidate under comparable conditions. | finding |
| `demonstrated growth` | Counts grow beyond the expected behaviour across sizes, and the control shows the expected behaviour. | finding |
| `reasoned` | Not executed, for a stated reason. The cost path is still concrete. | finding |
| `inconclusive` | Noise, the path was not shown to run, the control failed, or no environment was available. | never a confirmed defect; fall back to `reasoned` only if the reasoned evidence holds on its own |
| `not reproduced` | Behaviour matches the expected characteristics and the control within the tested range. | investigation evidence only, not a finding |

Do not report a micro-optimization that shows no measurable difference at a realistic input size. Drop it entirely, even as `LOW`.

## Recording (sanitized)

End each finding line with a proof clause in this form:

```text
Proof: demonstrated growth `<command>` -> <counts at each size>; control <counts>.
Proof: measured regression `<command>` -> base <value>, candidate <value> over <runs> runs.
Proof: reasoned (<why not executed>).
```

- Record commands and observations without credentials, connection strings, tokens or personal data. Replace them with placeholders.
- Summarize output. Never paste raw query logs or payloads that may carry data.

### Example

```text
src/OrderExport.php:58: CRITICAL Each order line loads its product inside the loop (N+1). Eager-load products for the page. Proof: demonstrated growth `vendor/bin/phpunit --filter OrderExportQueryCountProbeTest` -> 11/101/1001 queries at 10/100/1000 lines; control (eager load) 2/2/2.
```
