---
name: code-review-performance
description: Performance-focused review lens for identifying inefficiencies, high-cost query shapes, resource waste, and worst-case scalability issues during code review.
license: MIT
metadata:
  author: Agent Skills Team
  version: "3.0.1"
---

# Code Review Performance

Targeted performance review lens for query shape, algorithmic complexity, memory management, caching, and network I/O.

## Quick Reference

Rules hold examples and procedures. Open one only when you need it.

| Rule | Priority | Focus |
|---|---|---|
| [`perf-database-nplusone`](rules/perf-database-nplusone.md) | CRITICAL | Queries in loops, query shape, index alignment |
| [`perf-algorithmic-collections`](rules/perf-algorithmic-collections.md) | CRITICAL | Nested scans and linear searches over unbounded input |
| [`perf-memory-streaming`](rules/perf-memory-streaming.md) | HIGH | Whole files or result sets held in memory |
| [`perf-caching-invalidation`](rules/perf-caching-invalidation.md) | HIGH | Expiry, invalidation, stampedes |
| [`perf-network-batching`](rules/perf-network-batching.md) | HIGH | Remote calls in loops, over-fetching |
| [`perf-empirical-scaling`](rules/perf-empirical-scaling.md) | HIGH | How to measure growth and regressions |

## Scope

Run this lens when cost, latency, throughput, or scalability is the dominant concern or a workflow explicitly dispatches it. Do not broaden into a generic review bundle.

Out of scope as primary concerns: type safety, security, retry hygiene without performance impact, architecture-only refactors, readability-only feedback.

## Handoff

When another concern becomes dominant, emit **at most one** focused handoff with the observed `path:line` and why that concern is dominant:

- `code-review-architecture` for ownership/layering defects causing the cost;
- `code-review-error-handling` for retries, timeout, or recovery behavior;
- `code-review-simplicity` for duplicated or over-abstracted work;
- `code-review-security` for adversarial resource exhaustion.

## Evidence Discipline

- Tie each finding to an observed cost path and the input size it can realistically reach. Report a small bounded collection only when each item costs real time, such as a remote call or a query per item, and drop micro-optimizations without a measurable difference at a realistic size.
- When the path can grow with input and can be exercised safely, measure it per [`perf-empirical-scaling`](rules/perf-empirical-scaling.md): operation counts at several synthetic sizes against the expected behaviour and a control, in an authorized isolated environment, with the candidate unchanged. Never load-test a production or shared system. Otherwise report the finding as `reasoned`; measurement is never a gate and never sets severity.
- Observed growth over a few sizes is not a proven Big-O class. `inconclusive` is never a confirmed defect, and `not reproduced` is not a finding.
- Prefer removing work over adding a cache or concurrency. For a cache or lock, check what a miss, an expiry and a lock holder's competitors actually get.
- If a claimed regression depends on unavailable runtime or query evidence, return `blocked` instead of guessing.

## Terminal Contract

```text
STATUS: findings
<path>:<line>: <CRITICAL|HIGH|MEDIUM|LOW> <problem>. <concrete fix>. Proof: <measured regression|demonstrated growth|reasoned> <sanitized evidence>.
HANDOFF: <code-review-* lens> <path>:<line> <why this concern is dominant>   # optional, at most one
```

```text
STATUS: clean
```

```text
STATUS: blocked
UNKNOWN: <exact missing evidence>.
```

The `Proof:` clause is part of the finding text, so the line keeps the shared `<path>:<line>: <severity> <problem>. <fix>.` shape.

`STATUS` is this lens' judgment only. The caller owns merge, dedupe, precedence, approval, persistence, and workflow progression.

## Severity

- **CRITICAL**: N+1 queries in high-traffic endpoints, quadratic O(N^2) loops on unbounded collections, or memory exhaustion.
- **HIGH**: missing cache TTLs causing stale data drift, chatty remote API calls in loops, or missing database indexes on join keys.
- **MEDIUM**: over-fetching unused columns or missing chunking on moderate batch operations.
- **LOW**: minor local collection allocation efficiency with a measurable difference at a realistic input size.

## References

- [Pi Ensemble performance lens](https://raw.githubusercontent.com/randomm/pi-ensemble/main/skill/code-review-performance/SKILL.md)
- [High Performance MySQL](https://www.oreilly.com/library/view/high-performance-mysql/9781492080503/)
