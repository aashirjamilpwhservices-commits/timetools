# Competitor feature and keyword audit — "time card calculator" (US)

Re-checked 2026-12-16 at the start of Phase 3 (brief Part 1.4.1). Updated again for the
post-build report.

**Method and limits.** Competitor sites cannot be fetched from the cloud environment (its
network allows only development hosts), so this audit uses live US web-search results and
the descriptions those results return. Exact on-page headings were not available for
every site. A deeper pass with page fetches is possible if the owner allows those hosts.
No competitor text, design, brand or trademarked name is copied.

## What the live results show

- Page 1 is still mostly small dedicated tool sites, with many new ones since October 2026
  (e.g. clockspot, timeclick, trusthours, smallbizdesk, hourstotal, clocktally,
  punchclockcalc, timesheethours, calchours, timecardcalculator.io), plus the long-running
  exact-match incumbent. Payroll/time-tracking brands rank for related queries; their brand
  names are never used here.
- Shared method on almost every page: clock-out minus clock-in, minus unpaid break, per day;
  sum; weekly overtime over 40 at 1.5×; decimal hours by minutes ÷ 60.

## Feature coverage (✔ = our Phase 1 tool has it)

| Feature seen on competitors | Ours | Notes |
|---|---|---|
| Weekly and biweekly periods | ✔ | |
| 1–4 week pay periods (incumbent: 1, 2, 3 weeks or a month) | ✔ | 1, 2, 3, 4 weeks. Calendar-month / semi-monthly: not included — a month does not split into whole 7-day workweeks, so per-workweek overtime would be ambiguous; stated on the page. |
| Up to 4 shifts per day (split shifts) | ✔ | |
| Lunch as minutes | ✔ | |
| Lunch punches (4 punches a day) | ✔ | |
| Multiple breaks per day | ✔ | Break minutes field takes the day's total unpaid break; split shifts cover separate gaps. |
| Auto-deduct break | ✔ | Opt-in only, off by default, shown in the breakdown (brief 4.2: never silent). |
| 12-hour and 24-hour formats | ✔ | |
| Overnight shifts | ✔ | |
| Punch rounding 5/6/10/15, 7-minute rule | ✔ | |
| Weekly overtime (40) | ✔ | Per workweek, never averaged across weeks. |
| Daily overtime (8) and California double time | ✔ | Including California's 7th-consecutive-day rule, which most tools omit. |
| Other daily-overtime states (e.g. Alaska, Colorado, Nevada) | ✔ | Via a "Custom" rule (daily and/or weekly thresholds) — no per-state legal claims; page says rules vary by state and links official sources. |
| Hourly rate and gross pay | ✔ | Labelled an estimate; no taxes/deductions. |
| Decimal and h:mm output | ✔ | Both shown, per day and in totals. |
| Print / PDF timesheet | ✔ | With employee name, period dates and signature lines. |
| CSV / Excel export | ✔ | CSV (opens in Excel/Sheets). |
| Save in browser | ✔ | localStorage, with Clear all. |
| Email the report | ✘ | Deliberately not included: would send wage data through a server. Print to PDF and CSV cover sharing. |
| Share link with data in the URL | ✘ | Deliberately not included: puts wage data in URLs (history, logs, referrers). |
| Team / multiple employees on one page | ✘ | Out of scope (no SaaS features). One employee per card; print or export each. |
| Spread-of-hours flags (NY) | ✘ | Phase 1 scope is federal + California; state-specific premiums are left to "rules vary by state". |
| Holiday pay, shift differentials, multiple rates | ✘ | Rules are employer-specific; not in the approved Part 4 scope. Candidate for a later update. |
| Worked examples, FAQs, methodology/sources, byline + last updated | ✔ | Content in Phase 3; DOL/FLSA and California DIR citations. |

## Phrases competitors target, and where we cover them (one intent = one page)

| Phrase | Our page |
|---|---|
| time card calculator, timecard calculator, free time card calculator | Homepage (focus + supporting) |
| time card calculator with lunch / with lunch break / with lunch and overtime | Homepage |
| figuring time cards, figure time card, how to calculate time card hours | Homepage ("Figuring time cards by hand" section) |
| biweekly time card calculator | Homepage (supporting mention only; a separate page is Phase 2 and not built) |
| time card conversion chart, minutes to decimal | Homepage mini-table + "Decimal Hours Explained" post |
| 7-minute rule, time clock rounding | Homepage rounding section |
| overtime by state | Homepage overtime section + "How to Calculate Overtime Pay" post (scoped honestly) |

No branded keywords, no trademarked names, no separate page per synonym.
