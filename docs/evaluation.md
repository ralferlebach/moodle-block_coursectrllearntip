# Evaluation and data protection plan

Issue: [#7](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/7). This is a plan. No data has been collected, and the block contains no telemetry.

## Questions and measures

Levels are reported separately; none stands for another.

| Level | Question | Measure | Source |
|---|---|---|---|
| Exposure | Who could see the block? | learners in courses with the block, by week | course and block list, aggregated |
| Use | Was it used? | share of learners who opened a recommended activity from the block; use of "not today" | only in a study with consent, see below |
| Behaviour (primary) | Were activities that matter for the course goal finished? | finished activities that count for course completion, by due date | core completion records |
| Performance (primary) | Did the learning state change? | change in a pre/post test with the same construct, not a course grade | test of the study |
| Outcome (primary) | Was the course goal reached? | course completion recorded by core | core |
| Experience | Was it clear? Did learners feel free to choose? | short questionnaire: clarity, perceived autonomy, usefulness | questionnaire, separate from use data |

Clicks are never a success measure. A high rate of "not today" is not a failure: it can show that learners use their freedom.

## Comparison

1. **Preferred:** randomised by learner group within a course, block against the normal course page with a chronological list of open activities. Clusters (course, teacher) enter as random effects.
2. **If randomising is not possible:** stepped introduction over several courses or terms, with the course's earlier term as comparison.

Before the start: hypotheses, primary measure, smallest relevant effect, sample size and analysis are written down. With small courses only descriptive results are reported.

## Threats to validity

| Threat | Handling |
|---|---|
| Motivated learners use the block more (self-selection) | compare groups as assigned, not users with non-users |
| Teachers add the block to well-structured courses | record number of activities, share of restrictions and dates; stratify |
| New features attract attention | leave out the first two weeks, measure over a term |
| Deadlines cause activity by themselves | compare within the same deadline structure |
| Easy activities are finished more often | report by activity type and access condition |
| Order depends on teachers' settings (criteria, pass grades) | report share of activities without completion or pass grade |
| Groups with less time or with care duties | check whether "short step" and study times are used differently; no conclusion about single learners |

Results are interpreted by course size, activity type and access conditions, and not transferred to other subjects or course formats without data.

## The rules are not validated

The order of the tips follows fixed points ([ranking](https://github.com/ralferlebach/moodle-local_coursectrl/blob/development/docs/learner-services.md#ranking)). They express priorities (deadline and course completion before preferences) and are set by design, not estimated from data. No personalised effect is claimed. Texts in the block promise no learning gain.

## Data protection

* Default: no usage data. The block stores nothing; choices are stored for the learner alone and are not analysed.
* A study needs its own legal basis (as a rule informed, voluntary consent), a record of processing, the data protection officer and, depending on the institution, the staff council and ethics committee. Not taking part has no disadvantage and is not visible to teachers.
* Data of a study: random study id, group, week, counts per level above. No grades history, no event log, no free text, no contents of reminders or study times.
* Storage outside the course, deletion of the key after matching, publication only in groups of at least ten.
* Teachers and deep analysis never get data of single learners from Learn Tip.

## Instruments

* Counts for exposure and behaviour can be read with core reports (activity completion, course completion) without extra logging.
* Questionnaire, five-point scale: "The suggestion was understandable." "I knew why this activity was suggested." "I felt free to do something else." "The block helped me decide what to do next." "The block put me under pressure." (reversed). One open question: "What would you change?"

Open until a pilot takes place: all results, and the wording of the questionnaire after a pre-test.
