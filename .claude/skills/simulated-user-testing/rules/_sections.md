# Rule Sections

## Section Overview

### 1. Briefing (`briefing`)
- **Impact:** HIGH
- **Rules:** `sim-information-asymmetry`
- **Description:** A realistic goal, a persona and the allowed public surfaces; implementation knowledge and the expected sequence withheld; a leak check before every run; fresh-context isolation where the host supports it.

### 2. Recording (`recording`)
- **Impact:** HIGH
- **Rules:** `sim-interaction-record`
- **Description:** Reproducible, sanitized step records; outcomes `completed`, `completed with friction`, `failed`, `inconclusive` or `reasoned`; claims limited to what the simulated user did.
