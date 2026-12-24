# Learn Tip · `block_coursectrllearntip`

[![CI (development)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml/badge.svg?branch=development)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml?query=branch%3Adevelopment) [![CI (main)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml?query=branch%3Amain) [![Status: alpha](https://img.shields.io/badge/Status-alpha-orange)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2)

[![CourseCtrl Hub](https://img.shields.io/badge/Plugin%20family-CourseCtrl%20Hub-3867d6)](https://github.com/ralferlebach/moodle-local_coursectrl) [![CourseCtrl Dates](https://img.shields.io/badge/Companion-CourseCtrl%20Dates-16a085)](https://github.com/ralferlebach/moodle-block_coursectrldates) [![Learn Tip](https://img.shields.io/badge/Companion-Learn%20Tip-8e44ad)](https://github.com/ralferlebach/moodle-block_coursectrllearntip)

**Development notice:** Learn Tip is a small learner-facing Moodle course block, still **alpha**. It shows the learner's **next step** with a reason and an alternative, and a **status matrix** of the learner's own activities ([#2](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2), [#8](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/8)). All data comes from the read-only learner service of `local_coursectrl` ([Local #61](https://github.com/ralferlebach/moodle-local_coursectrl/issues/61)) on the shared evidence graph; Learn Tip never evaluates availability itself and shows an honest message when the service is missing, incompatible, not permitted or failing.

- **Release:** `1.0.0`; the build number is `$plugin->version` in `version.php`.
- **CI and release ZIP:** the workflows live in `.github/workflows/` of the repository and are not part of the release ZIP (export-ignore). The release ZIP is the `git archive` of a tagged commit; commit, family versions and the tested matrix are recorded in the CI log of that tag (no manifest file in the ZIP).

## Requirements

- Moodle 4.5–5.3 (installation and tests verified on 4.5 and 5.3; 5.0–5.2 in the CI matrix).
- [`local_coursectrl`](https://github.com/ralferlebach/moodle-local_coursectrl) **1.3.0 (2026122300)** or later – it provides version 2 of the learner contract, the evidence graph ([#70](https://github.com/ralferlebach/moodle-local_coursectrl/issues/70)) and the learner service `local_coursectrl_get_my_recommendations` ([Local #61](https://github.com/ralferlebach/moodle-local_coursectrl/issues/61)).
- Install path: `blocks/coursectrllearntip` (Moodle 5.1+: `public/blocks/coursectrllearntip`).

## Motivation

Students benefit from a manageable, explainable next learning action, a transparent map of reachable activities, and opt-in motivational cues rather than a long undifferentiated to-do list.

## Installation

Install `local_coursectrl` 1.3.0 (2026122300) or later first, then install `block_coursectrllearntip-<version>.zip` via *Site administration → Plugins → Install plugins* or unpack it to `blocks/coursectrllearntip` and run the upgrade ([standard Moodle plugin installation](https://docs.moodle.org/en/Installing_plugins)). Add the block on a course page in editing mode. Sites upgrading a checkout of the old copied scaffold must delete the files listed in `db/removed_files.txt`.

## Usage & settings

- **One next step** with a verb, a link and at most two reasons, plus one other possibility ([#2](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2)). Locked, hidden, finished or finally failed activities are never recommended. *Why this recommendation?* names the rules in favour of the activity; there is no score.
- **Activity matrix** ([#8](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/8)): bold outline = completion is tracked, fill = the activity is graded, colour (or stripe) = access, mark = result. Every tile says the same in words. Three filters: all, still reachable, open now. A tile opens details with the place in the course and, if it can be opened now, a link into the activity.
- **Small choices** ([#3](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/3)): *not today*, *short steps today*, *no time today*, a learning goal if the course has competencies. They end with the day or can be undone; nothing is counted or reported.
- **Study times, reminders and calendar** ([#9](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/9), [#10](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/10)): on the page *My study times and reminders* of `local_coursectrl`. A reminder can be set directly at a tip with a deadline.
- **Level Up XP** ([#4](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/4)): if `block_xp` is installed, the learner's own level and points are shown. No points are predicted, awarded or used for the order ([details](docs/integrations.md)).
- Capability `local/coursectrl:viewownrecommendations` (students, teachers, managers) controls who gets tips. The block only shows the viewer's own data; teachers see a note that this is a preview of their own state.
- Without JavaScript everything except the filters, the detail panel and automatic refreshing works; tiles then lead to the activity in the course.

Not available: a direct Google Calendar connection and reminders by external assistants. Calendar programs can subscribe to the feed or import the file.

More: [states and texts](docs/design.md) · [integrations](docs/integrations.md) · [evaluation plan](docs/evaluation.md).

## Capabilities

| Capability | Purpose | Default |
|---|---|---|
| `block/coursectrllearntip:addinstance` | Add the block to a course page | editing teacher, manager (cloned from `moodle/site:manageblocks`) |
| `block/coursectrllearntip:view` | See one's own learning tip | student, teacher, editing teacher, manager |

The link to Course Control Hub is shown only to users with `local/coursectrl:view`. Learners must see only their own accessible activities, grades and completion; the block itself stores no personal data (privacy null provider, verified by tests). Choices, study times and reminders are stored by `local_coursectrl`, which exports and deletes them.

## Scheduled tasks

None. Reminders are sent by the task `send_reminders` of `local_coursectrl`, only when a learner asked for one.

## How this plugin works / pitfalls

Presentation in `block_coursectrllearntip` is deliberately small. A single, read-only, privacy-safe state/evidence service in `local_coursectrl` answers access, future availability, completion/grade, unlocking impact and recoverability. `local_coursectrl` ranks, Learn Tip shows this state; **deep analysis uses the same rules but tests hypothetical course profiles**, not real students' private records. See [shared graph #70](https://github.com/ralferlebach/moodle-local_coursectrl/issues/70) and [deep-analysis simplification #71](https://github.com/ralferlebach/moodle-local_coursectrl/issues/71).

No external project homepage has been set up; GitHub is the only canonical project location.

## Theme support

Boost (Moodle 4.5 and 5.3) is tested; keyboard use, axe checks, 320 px width, dark mode and forced colours are part of the Playwright stories. The block was used with the screen reader Orca (stories in `local_coursectrl/tests/screenreader`); NVDA has not been used yet.

## Plugin repositories / related projects

- **Source:** https://github.com/ralferlebach/moodle-block_coursectrllearntip
- **Shared services:** https://github.com/ralferlebach/moodle-local_coursectrl
- **Course dates:** https://github.com/ralferlebach/moodle-block_coursectrldates
- **Template:** https://github.com/ralferlebach/moodle-plugintemplate

## Tests

| What | Where |
|---|---|
| Roles, hidden activities and results, foreign data, empty and broken answers | `tests/block_test.php` |
| Contract with `local_coursectrl` (version, every field, permission), refused as a whole when broken | `tests/local/recommendation_backend_test.php` |
| All combinations of the activity matrix, links, texts, XP line, 100 to 500 activities | `tests/matrix_test.php` |
| XP display with the real `block_xp` (runs when it is installed) | `tests/matrix_test.php` |
| Teacher and learner in the course, fallbacks | `tests/behat/` |
| Keyboard, screen sizes from 320 px, colour vision, forced colours, German and English, reminders and calendar subscription | `tests/playwright/` (axe on every story) |
| Ranking, preferences, institutional calendar, time zones and clock changes, reminders, calendar file | `local_coursectrl`: `tests/local/learner/`, `tests/local/calendar/`, `tests/local/reminder/` |

Not covered by automated tests: external assistants or calendars that need an
account. Reports and traces of failed runs are artifacts of the GitHub workflow.

## Bug reports, support & feature proposals

Use [GitHub Issues](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues) and [Pull requests](https://github.com/ralferlebach/moodle-block_coursectrllearntip/pulls). Consult existing implementation issues before opening duplicates.

Report security problems as described in [SECURITY.md](SECURITY.md), not in a public issue. [CONTRIBUTING.md](CONTRIBUTING.md) says what a contribution needs; [docs/ci.md](docs/ci.md) describes the automated checks.

## Moodle release support

Moodle 4.5–5.3 (`$plugin->supported = [405, 503]`). Quality gates: [#6](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/6) – PHPUnit, Behat and Playwright user stories, one canonical GitHub workflow (`ci.yml`).

Which tests run where ([#11](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/11)); no row is a merge gate:

All CI jobs come from one workflow (`.github/workflows/ci.yml`); the cells are versioned in
`.github/ci-matrix.json` (generated table below). Before every delivery the same suites run
locally on Moodle 4.5 (PostgreSQL and MariaDB), 5.0, 5.1, 5.2 and 5.3 (PostgreSQL), PHP 8.3.

| Profile | Test | Moodle | PHP | Database |
|---|---|---|---|---|
| `dev` (development, its pull requests) | PHP syntax | – | 8.2, 8.4 | – |
| | Static checks | 4.5 | 8.3 | – |
| | Static checks | 5.3 | 8.3 | – |
| | PHPStan | 5.3 | 8.3 | – |
| | PHPUnit | 4.5 | 8.2 | PostgreSQL |
| | PHPUnit | 5.0 | 8.3 | MariaDB |
| | PHPUnit + coverage | 5.3 | 8.4 | PostgreSQL |
| | Behat (Chrome) | 4.5 | 8.2 | MariaDB |
| | Behat (Chrome) | 5.3 | 8.3 | PostgreSQL |
| | Playwright | 4.5, 5.3 | 8.3 | PostgreSQL |
| `full` (main, tags, pull requests to main) | PHP syntax | – | 8.2, 8.4 | – |
| | Static checks | 4.5 | 8.3 | – |
| | Static checks | 5.3 | 8.3 | – |
| | PHPStan | 5.3 | 8.3 | – |
| | PHPUnit | 4.5 | 8.2 | MariaDB |
| | PHPUnit | 4.5 | 8.3 | PostgreSQL |
| | PHPUnit | 5.0 | 8.2 | MariaDB |
| | PHPUnit | 5.0 | 8.3 | PostgreSQL |
| | PHPUnit | 5.1 | 8.2 | PostgreSQL |
| | PHPUnit | 5.1 | 8.3 | MariaDB |
| | PHPUnit | 5.1 | 8.4 | PostgreSQL |
| | PHPUnit | 5.2 | 8.3 | MariaDB |
| | PHPUnit | 5.2 | 8.4 | PostgreSQL |
| | PHPUnit + coverage | 5.3 | 8.3 | PostgreSQL |
| | PHPUnit | 5.3 | 8.4 | MariaDB |
| | Behat (Chrome) | 4.5 | 8.2 | MariaDB |
| | Behat (Chrome) | 5.0 | 8.3 | PostgreSQL |
| | Behat (Chrome) | 5.1 | 8.4 | MariaDB |
| | Behat (Chrome) | 5.2 | 8.3 | PostgreSQL |
| | Behat (Chrome) | 5.3 | 8.3 | PostgreSQL |
| | Behat (Chrome) | 5.3 | 8.4 | MariaDB |
| | Playwright | 4.5, 5.0, 5.3 | 8.3 | PostgreSQL |

`local_coursectrl` is fetched from the newest commit of its `development` branch (`main` only if `development` does not exist; any other fetch error fails the job) and installed
with `moodle-plugin-ci install --extra-plugins`. Moodle checks the dependency declared in `version.php` during
the install; an unmet dependency fails the install step, never a test.

## Translating this plugin

English and German are included; other languages via [AMOS](https://lang.moodle.org/).

## Right-to-left support

RTL not yet tested.

## Maintainer, copyright & licence

Maintainer: **Ralf Erlebach**. Copyright © 2026 Ralf Erlebach. **GNU GPL v3 or later**.
