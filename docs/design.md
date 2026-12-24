# States and texts

Issues: [#2](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/2), [#3](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/3), [#8](https://github.com/ralferlebach/moodle-block_coursectrllearntip/issues/8). The block shows decisions of `local_coursectrl` ([learner services](https://github.com/ralferlebach/moodle-local_coursectrl/blob/development/docs/learner-services.md)) and evaluates nothing itself.

## Block

```mermaid
stateDiagram-v2
    [*] --> Request
    Request --> Unsupported: local_coursectrl missing or other contract version
    Request --> Missing: service not registered
    Request --> NotPermitted: no capability
    Request --> Error: exception or malformed answer
    Error --> Request: try again (link, also without JavaScript)
    Request --> Tip: something can be worked on
    Request --> NoTip: nothing can be worked on
    NoTip --> AllDone: every visible activity finished
    NoTip --> OpensLater: next opening known
    NoTip --> NothingOpen: no opening known
    NoTip --> Empty: no activities
    Tip --> Refreshing: completion ticked on the course page
    Refreshing --> Tip
    Refreshing --> RefreshFailed: old content stays, try again
    RefreshFailed --> Refreshing
```

"All done" speaks of visible activities, never of a completed course.

## Teachers and the learner preview

A teacher sees the own state with a teacher's rights, and a note that says so. "View as a learner" leads to Moodle's own page for switching the role. With the role switched, Moodle decides what is visible, so tiles, counts, labels and the tip are exactly those of a learner without progress; nothing tells of hidden activities, hidden restrictions or results. A note says that this is a preview and that the state is the teacher's own. The state of a real learner is never shown to a teacher here. For "what if" questions there is the simulation in Course Control Hub.

## Tip

```mermaid
stateDiagram-v2
    [*] --> Suggested
    Suggested --> PutAside: Not today
    PutAside --> Suggested: next day, or Suggest again
    Suggested --> ShortSteps: Short steps today
    ShortSteps --> Suggested: next day, or Suggest all activities again
    Suggested --> Reminded: Remind me
    Suggested --> Done: activity finished
    Done --> Suggested: the next step
```

Rules for texts, German and English:

* One next step, not a to-do list. A second possibility is always equal in tone.
* "Not today" has no consequence and no comment. There is no streak, ranking or comparison with others; if such a feature is ever added, it is off by default and never part of the order.
* Progress is a number of activities, not a percentage. Nothing promises a learning gain.
* After something was really finished, one short line says so. It is not shown for clicks and does not award anything.
* "Short step" only uses the time limit a teacher set. Activities without one are not called short.

## Tile

Order of the questions: 1 open now → 2 later → 3 reached → 4a unlocks → 4b recovery.

| Part | Meaning | Never means |
|---|---|---|
| Bold outline | completion is tracked | completed |
| Fill | the activity is graded | a grade exists |
| Colour of the fill, or stripe of an unfilled tile | access: open `#B9E8C4`, open on conditions `#378E30`, locked `#E0E3E4`, expired `#626971` | result |
| Mark | result, see below | – |

| Mark | Situation | Look |
|---|---|---|
| ✓ | everything configured is reached | – |
| ! | not passed, another attempt now | red, white mark |
| ! | not passed, another attempt later / a teacher has to allow it / not known | pale red, dark mark, different text |
| × | not passed, no further attempt | dark red, white mark |
| … | completed, grade still to come | – |
| ½ | one of completion and pass grade reached | – |
| ? | result not published or not known | same for a hidden pass and a hidden fail |

Without a configured goal there is no tick. Colour never carries a meaning alone: every state has a text in the label, the details and the legend.
