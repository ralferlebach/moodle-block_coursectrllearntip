# Integrations

Issues: [#4](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/4) (Level Up XP), [#5](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/5) (further signals). Nothing here is required; without an integration the block is complete.

## Level Up XP (`block_xp`)

* Read: `\block_xp\di::get('course_world_factory')->get_world()`, then configuration, access permission, store and state of the **viewing learner**. These are the objects `block_xp` uses for its own displays (for example its shortcodes). `block_xp` documents no public interface for other plugins, so every access is guarded: with another version, an error or a value that is not a number the line is left out. No table is read.
* Course-wide or site-wide points: `block_xp` returns the right record itself.
* Permission: `can_access()` of `block_xp`, and points must be enabled in the course.
* Points for a finished step: `world->get_user_recent_activity_repository()` is the log of `block_xp`. Since version 20 it can be queried (`collection_logger_with_query`), and each record names the activity it was given for (`reason_with_tracking::get_env_id()`, the context of the activity). With an older version there is no statement.
* Tested with block_xp 21.1 (2026100302, commit e7acd17): real rules and events in `tests/xp_integration_test.php` on Moodle 4.5 to 5.3; absence, an incompatible version, missing permission and disabled points as well.

| Statement | Condition | State |
|---|---|---|
| `xp_awarded_confirmed` ("You received N points for it") | records of `block_xp` for exactly this activity, from 15 minutes before its completion on | shown behind "Done: …" |
| `xp_expected_exact` ("+N XP" before) | an answer in advance that covers rule, order, scope, limits and cheat guard for this action | never shown: `block_xp` decides this only while it handles the event. Its rules can be read, but a second evaluation in Learn Tip could promise points that are then not given |
| `xp_possible` ("you can earn XP here") | the same | never shown, for the same reason |
| `xp_unknown` | everything else | nothing is shown |

What the records settle without a rule of our own:

| Case | Shown |
|---|---|
| Rule changed after the award | the points that were given then |
| Limit per hour, cheat guard, repeated views or attempts | what `block_xp` really gave, also nothing |
| Points for another activity, by hand or for another learner in the same moment | not attributed |
| Points that come later (grading, reading the feedback) | counted for their activity from their own time; shown only while the step is "just done" |
| Points collected for the whole site | the activity's points; the total is the site's |

The text fades in once; with "reduced motion" it does not. Showing it awards nothing.

**Level Up XP+** (`local_xp`) is a paid product. It is not needed, it was not available for testing, and nothing here depends on it. Its completion rules write to the same log; whether they name the activity in the same way is not verified.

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
