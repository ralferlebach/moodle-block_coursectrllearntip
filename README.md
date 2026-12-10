# Learn Tip · `block_coursectrllearntip`

[![CI (development)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml/badge.svg?branch=development)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml?query=branch%3Adevelopment) [![CI (main)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/actions/workflows/ci.yml?query=branch%3Amain) [![Status: alpha](https://img.shields.io/badge/Status-alpha%200.2.2-orange)](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2)

[![CourseCtrl Hub](https://img.shields.io/badge/Plugin%20family-CourseCtrl%20Hub-3867d6)](https://github.com/ralferlebach/moodle-local_coursectrl) [![CourseCtrl Dates](https://img.shields.io/badge/Companion-CourseCtrl%20Dates-16a085)](https://github.com/ralferlebach/moodle-block_coursectrldates) [![Learn Tip](https://img.shields.io/badge/Companion-Learn%20Tip-8e44ad)](https://github.com/ralferlebach/moodle-block_coursectrllearntip)

**Development notice:** Learn Tip is a small learner-facing Moodle course block, still **alpha**. It shows the learner's **next step** with a reason and an alternative, and a **status matrix** of the learner's own activities ([#2](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2), [#8](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/8)). All data comes from the read-only learner service of `local_coursectrl` ([Local #61](https://github.com/ralferlebach/moodle-local_coursectrl/issues/61)) on the shared evidence graph; Learn Tip never evaluates availability itself and shows an honest message when the service is missing, incompatible, not permitted or failing.

- **Release:** `0.2.3` (`2026121000`), as declared in `version.php`.
- **CI and release ZIP:** the workflows live in `.github/workflows/` of the repository and are not part of the release ZIP (export-ignore). The release ZIP is the `git archive` of a tagged commit; commit, family versions and the tested matrix are recorded in the CI log of that tag (no manifest file in the ZIP).

## Requirements

- Moodle 4.5–5.3 (installation and tests verified on 4.5 and 5.3; 5.0–5.2 in the CI matrix).
- [`local_coursectrl`](https://github.com/ralferlebach/moodle-local_coursectrl) **1.4.0 (2026102100)** or later – it provides the evidence graph ([#70](https://github.com/ralferlebach/moodle-local_coursectrl/issues/70)) and the learner service `local_coursectrl_get_my_recommendations` ([Local #61](https://github.com/ralferlebach/moodle-local_coursectrl/issues/61)).
- Install path: `blocks/coursectrllearntip` (Moodle 5.1+: `public/blocks/coursectrllearntip`).

## Motivation

Students benefit from a manageable, explainable next learning action, a transparent map of reachable activities, and opt-in motivational cues rather than a long undifferentiated to-do list.

## Installation

Install `local_coursectrl` 1.4.0 or later first, then install `block_coursectrllearntip-<version>.zip` via *Site administration → Plugins → Install plugins* or unpack it to `blocks/coursectrllearntip` and run the upgrade ([standard Moodle plugin installation](https://docs.moodle.org/en/Installing_plugins)). Add the block on a course page in editing mode. Sites upgrading a checkout of the old copied scaffold must delete the files listed in `db/removed_files.txt`.

## Usage & settings

Available now (0.2.0):

- One explainable **next learning step** with its reason (a failed attempt that can be repeated, a course completion criterion, a deadline within seven days, what it unlocks, or course order) and one alternative ([#2](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2)). Locked, hidden or successfully completed activities are never recommended.
- Activity matrix in course order: **outline = completion** (green completed, red not passed, dotted not tracked), **fill = grade** (green passed, red below the pass grade, blue graded, striped no grade yet, grey not visible); dashed tiles are not accessible yet. Every tile has a text label; hidden grades are never revealed ([#8](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/8)).
- Capability `local/coursectrl:viewownrecommendations` (students, teachers, managers) controls who gets tips; the block only ever shows the viewer's own data.

Planned:

- Student preferences for weekends, institutionally free days and achievable study windows ([#9](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/9)).
- Optional Moodle/iCalendar/Google reminders with explicit consent; external assistants only through verified integrations ([#10](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/10)).
- Optional **per-activity expected/actually awarded XP** from Level Up XP; do not invent XP values or double-award points ([#4](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/4)).
- Optional badges, competencies and adaptive-learning signals ([#5](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/5)).

These are **issue-backed plans**, not completed functionality.

## Capabilities

| Capability | Purpose | Default |
|---|---|---|
| `block/coursectrllearntip:addinstance` | Add the block to a course page | editing teacher, manager (cloned from `moodle/site:manageblocks`) |
| `block/coursectrllearntip:view` | See one's own learning tip | student, teacher, editing teacher, manager |

The link to Course Control Hub is shown only to users with `local/coursectrl:view`. Learners must see only their own accessible activities, grades and completion; the block stores no personal data (privacy null provider, verified by tests).

## Scheduled tasks

Future reminder tasks, if implemented, require explicit opt-in, user-scoped data access, deduplication and quiet hours. No Learn Tip reminder task is currently provided.

## How this plugin works / pitfalls

Presentation in `block_coursectrllearntip` is deliberately small. A single, read-only, privacy-safe state/evidence service in `local_coursectrl` will answer access, future availability, completion/grade, unlocking impact and recoverability. Learn Tip ranks/visualises this state; **deep analysis uses the same rules but tests hypothetical course profiles**, not real students' private records. See [shared graph #70](https://github.com/ralferlebach/moodle-local_coursectrl/issues/70) and [deep-analysis simplification #71](https://github.com/ralferlebach/moodle-local_coursectrl/issues/71).

No external project homepage has been set up; GitHub is the only canonical project location.

## Theme support

Boost (Moodle 4.5 and 5.3) is tested; keyboard and screenreader navigation and colour-independent legends follow with the matrix ([#8](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/8)).

## Plugin repositories / related projects

- **Source:** https://github.com/ralferlebach/moodle-block_coursectrllearntip
- **Shared services:** https://github.com/ralferlebach/moodle-local_coursectrl
- **Course dates:** https://github.com/ralferlebach/moodle-block_coursectrldates
- **Template:** https://github.com/ralferlebach/moodle-plugintemplate

## Bug reports, support & feature proposals

Use [GitHub Issues](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues) and [Pull requests](https://github.com/ralferlebach/moodle-block_coursectrllearntip/pulls). Consult existing implementation issues before opening duplicates.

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

`local_coursectrl` is fetched at the exact commit pinned in `.github/coursectrl-family.json`, installed with
`moodle-plugin-ci install --extra-plugins` and checked by `.github/scripts/verify_family.php` (version,
classes, capabilities) before any test runs; a missing dependency is a setup error, never a skipped test.

## Translating this plugin

English and German are included; other languages via [AMOS](https://lang.moodle.org/).

## Right-to-left support

RTL not yet tested.

## Maintainer, copyright & licence

Maintainer: **Ralf Erlebach**. Copyright © 2026 Ralf Erlebach. **GNU GPL v3 or later**.
