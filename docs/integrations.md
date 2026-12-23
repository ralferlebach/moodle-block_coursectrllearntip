# Integrations

Issues: [#4](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/4) (Level Up XP), [#5](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/5) (further signals). Nothing here is required; without an integration the block is complete.

## Level Up XP (`block_xp`)

* Read: `\block_xp\di::get('course_world_factory')->get_world()`, then configuration, access permission, store and state of the **viewing learner**. These are the objects `block_xp` uses for its own displays (for example its shortcodes). `block_xp` documents no public interface, so every access is guarded: with another version, an error or a value that is not a number the line is left out. No table is read.
* Course-wide or site-wide points: `block_xp` returns the right record itself.
* Permission: `can_access()` of `block_xp`, and points must be enabled in the course.
* Tested with block_xp 21.1 (2026100302, commit e7acd17) on Moodle 4.5; absence, an incompatible version, missing permission and disabled points with fakes.
* Level Up XP+ is not needed. It is a paid product and was not tested.

| Statement | Condition | State |
|---|---|---|
| `xp_expected_exact` ("+N XP" before) | an interface that evaluates rule, order, scope, limits and cheat guard for this action | does not exist: never shown |
| `xp_possible` ("you can earn XP here") | an interface that names a matching rule | does not exist: never shown |
| `xp_awarded_confirmed` ("+N XP" afterwards) | a record that links points to this activity and action | does not exist in an interface: never shown. Two totals are not compared, because other actions change them too |
| `xp_unknown` | everything else | nothing is shown |

Learn Tip does not award points, and points never influence the order of the tips.

## Goals, badges, learning state

Signals come through the contract `local_coursectrl\local\contract\learner_signal_provider` of the local plugin ([learner services](https://github.com/ralferlebach/moodle-local_coursectrl/blob/development/docs/learner-services.md#signals)).

| Source | Signal | Condition |
|---|---|---|
| Competencies of the course (core) | learning goal the learner can choose | linked to an activity, not reached yet, learner may see them |
| Course badges (core) | milestone | active, not issued, and every other required activity can still be reached |
| Course dates, completion (core) | deadline, recovery, course criterion | part of the ranking itself |
| ALiSe, CAT, STACK or others | learning need between 0 and 1 with confidence | a provider in that plugin; none is included, because these systems offer no interface for it yet. Clicks are not evidence |

A provider that is missing, switched off or faulty only loses its own signals.
