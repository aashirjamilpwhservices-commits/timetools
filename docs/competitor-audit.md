# Competitor feature and keyword audit — "time card calculator" (US)

Re-checked 2026-12-16 at the start of Phase 3 (brief Part 1.4.1). Pages of the main
competitors opened and read directly on 2026-12-17 (see "Direct page check" below).

**Method and limits.** The 2026-12-16 pass used live US web-search results. On 2026-12-17 the
owner allowed the main competitor hosts and their tool pages were downloaded and read (tool
inputs, settings, headings, FAQs, content sections). One listed site did not respond from
the cloud environment and is noted as not checked. No competitor text, design, brand or
trademarked name is copied.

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

## Direct page check (2026-12-17)

Five main competitor tool pages were read in full: the long-running exact-match incumbent,
a desktop time-clock vendor's free calculator, two large general calculator sites, and a
shift-scheduling app's free tool. A sixth small site did not respond. Findings, without
their wording:

| What they have | Ours before | Action |
|---|---|---|
| Typed times without a colon ("855"), single digits, 24-hour entry | ✔ | Already in the parser ("930", "9a", "noon", "21:30"). |
| Weeks per period 1, 2, 3 or a month; days per week setting | ✔ / ✘ | 1–4 weeks. A calendar month is left out on purpose (see above); empty days already count as zero, so no "days per week" setting is needed. |
| Overtime premium choice (time and a half **or double time**) and a custom rate | ✘ | **Added:** the Custom rule now has an overtime pay rate of 1.5× or 2×, shown in the totals, the print-out and the CSV. Unit- and browser-tested. |
| Overtime "cap" modes (pay only up to N hours) | ✘ | Not included: paying fewer hours than were worked is not lawful for non-exempt workers under the FLSA, so we do not offer it. |
| Rounding 5/6/10/15/30/60 min, round breaks too | ✔ (5/6/10/15) | 30- and 60-minute rounding left out: 29 CFR 785.48 names rounding to 5 minutes, a tenth or a quarter of an hour as accepted practice when it evens out over time; coarser rounding is outside that and risks underpaying. Rounding breaks: breaks are entered as minutes or as punches, and lunch punches are rounded like any punch. |
| Email / share link with the data | ✘ | Still left out on purpose (would send or expose wage data). |
| Copy straight into a spreadsheet | ✘ | **Added:** "Copy for Excel or Sheets" puts tab-separated rows (same rows as the CSV) on the clipboard, with formula-injection guarding and a visible "Copied" confirmation. Brief A1 lists it. |
| Quick reference table of common shifts → hours worked | ✘ | **Added** to the homepage ("Common shifts at a glance"), our own rows, including overnight and 12-hour shifts. |
| Exempt vs non-exempt explanation | ✘ | **Added** a short, sourced paragraph under "The federal rule": salary alone does not make a job exempt. |
| "Who is this for" / industry sections (construction, restaurants, healthcare) | partly | Not added as separate sections: they would mostly repeat the same steps (filler). The 12-hour/overnight cases they mention are covered by the tool, the shift table and the FAQs. |
| Weekly total converted from total minutes, not from summed daily decimals | ✔ | The engine works in integer minutes, so totals never drift. |
| FAQs | ✔ | Two competitors have none or one is product-led; ours answer from DOL/FLSA sources. |
| History of time clocks, minimum wage notes | ✘ | Not added: off the searcher's task (adding hours and pay). |

What we have that none of the five has: California daily overtime, double time and the
7th-day rule; per-workweek overtime across biweekly periods; lunch punches; split shifts
(up to 4); auto-deduct with a threshold; printable timesheet with signature lines; CSV and
copy-to-spreadsheet; explained worked examples; a privacy promise backed by no server calls.
