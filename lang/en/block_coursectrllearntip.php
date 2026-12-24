<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for block_coursectrllearntip.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['access_conditional'] = 'open, conditions are met';
$string['access_expired'] = 'access period is over';
$string['access_locked'] = 'not open yet';
$string['access_open'] = 'open without conditions';
$string['access_unknown'] = 'access cannot be determined';
$string['action_assign'] = 'Work on the assignment';
$string['action_book'] = 'Read the book';
$string['action_forum'] = 'Join the discussion';
$string['action_h5pactivity'] = 'Work on the exercise';
$string['action_lesson'] = 'Work through the lesson';
$string['action_other'] = 'Continue with';
$string['action_page'] = 'Read';
$string['action_quiz'] = 'Work on the quiz';
$string['action_retry'] = 'Try again';
$string['action_scorm'] = 'Work through the learning package';
$string['action_url'] = 'Visit the link';
$string['action_workshop'] = 'Work on the workshop';
$string['alternative'] = 'Another possibility:';
$string['aside'] = 'Not today';
$string['aside_clear'] = 'Suggest again';
$string['aside_count'] = 'Put aside today: {$a}';
$string['attempts_left'] = 'attempts left: {$a}';
$string['blocked_by'] = 'waits for "{$a}"';
$string['choices'] = 'Adjust';
$string['completion_complete'] = 'completed';
$string['completion_complete_fail'] = 'completed, not passed';
$string['completion_complete_pass'] = 'completed and passed';
$string['completion_incomplete'] = 'not completed';
$string['completion_none'] = 'no completion tracking';
$string['completion_unknown'] = 'completion result not published yet';
$string['coursectrllearntip:addinstance'] = 'Add a new Learn Tip block';
$string['coursectrllearntip:view'] = 'View the Learn Tip block';
$string['deadline'] = 'Due: {$a}';
$string['detail_error'] = 'Your progress could not be loaded right now. Please reload the page later.';
$string['detail_missing'] = 'The recommendation service of Course Control Hub is not available yet. Your next learning step will appear here once it is.';
$string['detail_not_permitted'] = 'Learn Tip shows your own progress, which is not available for your role in this course.';
$string['detail_unsupported'] = 'Learn Tip needs a compatible version of Course Control Hub (local_coursectrl). Please contact your site administrator.';
$string['details'] = 'Activity details';
$string['filter'] = 'Filter activities';
$string['filter_all'] = 'All';
$string['filter_nomatch'] = 'No activity matches this filter.';
$string['filter_open'] = 'Open now';
$string['filter_reachable'] = 'Still reachable';
$string['future_unknown'] = 'whether it will open is not known';
$string['future_unreachable'] = 'can no longer be reached under the current rules';
$string['goal'] = 'My learning goal';
$string['goal_none'] = 'none in particular';
$string['goal_save'] = 'Save learning goal';
$string['grade_failed'] = 'grade below the pass grade';
$string['grade_graded'] = 'graded';
$string['grade_hidden'] = 'grade not visible';
$string['grade_none'] = 'not graded';
$string['grade_passed'] = 'passed';
$string['grade_pending'] = 'no grade yet';
$string['is_aside'] = 'You have put everything else aside today.';
$string['legend'] = 'Legend';
$string['legend_fill'] = 'Filled: the activity is graded';
$string['legend_neither'] = 'Neither: the stripe shows the access';
$string['legend_outline'] = 'Bold outline: completion is tracked';
$string['mark_done'] = 'done';
$string['mark_failed'] = 'not passed, whether you can try again is not known';
$string['mark_final'] = 'not passed, no further attempt possible';
$string['mark_later'] = 'not passed, you can try again later';
$string['mark_partial'] = 'partly done';
$string['mark_retry'] = 'not passed, you can try again now';
$string['mark_teacher'] = 'not passed, a teacher has to allow another attempt';
$string['mark_unknown'] = 'result not published yet or not known';
$string['mark_waiting'] = 'completed, the grade is still to come';
$string['matrix_heading'] = 'Your activities';
$string['message_error'] = 'Learn Tip is temporarily unavailable.';
$string['message_missing'] = 'Learn Tip is being prepared.';
$string['message_not_permitted'] = 'No learning tips for your role.';
$string['message_unsupported'] = 'Learn Tip is not available on this site.';
$string['minutes'] = 'Takes at most {$a} minutes.';
$string['notip_alldone'] = 'You have successfully finished all visible activities.';
$string['notip_empty'] = 'There are no activities for you in this course yet.';
$string['notip_nothingopen'] = 'There is nothing you can work on at the moment.';
$string['notip_opens'] = 'There is nothing you can work on at the moment. The next activity is expected to open: {$a}';
$string['notoday'] = 'I have no time today';
$string['open_activity'] = 'Open "{$a}"';
$string['openhub'] = 'Open Course Control Hub';
$string['opens_from'] = 'opens at the earliest: {$a}';
$string['opens_many'] = 'needed for {$a} further activities';
$string['opens_one'] = 'needed for 1 further activity';
$string['plan_day'] = 'Suggestion based on your study times: {$a}';
$string['plan_deadline_on_free_day'] = 'The deadline is on a day you keep free. Suggestion: {$a}';
$string['plan_free_days'] = 'Only days you keep free are left until the deadline.';
$string['pluginname'] = 'Learn Tip';
$string['preview'] = 'Teacher view: this shows your own state with a teacher\'s rights, not that of a learner.';
$string['preview_active'] = 'Preview as a learner: you only see what learners may see. The state is your own. Return to your role through the user menu.';
$string['preview_link'] = 'View as a learner';
$string['privacy:metadata'] = 'The Learn Tip block does not store any personal data.';
$string['progress'] = 'Done for course completion: {$a->done} of {$a->total} activities';
$string['progress_unknown'] = 'Done for course completion: {$a->done} of {$a->total} activities, {$a->unknown} without a published result';
$string['reason_criterion'] = 'Counts for course completion.';
$string['reason_due_soon'] = 'Due soon: {$a->date}';
$string['reason_goal'] = 'Belongs to your learning goal "{$a->name}".';
$string['reason_learning_need'] = 'Fits your current level: {$a->name}';
$string['reason_milestone'] = 'Counts towards the badge "{$a->name}".';
$string['reason_next_in_course'] = 'The next open activity in this course.';
$string['reason_retry'] = 'Not passed yet, you can try again.';
$string['reason_short_step'] = 'A short step: at most {$a->number} minutes.';
$string['reason_unlocks_many'] = 'Needed for {$a->number} further activities, first "{$a->name}".';
$string['reason_unlocks_one'] = 'Needed for "{$a->name}".';
$string['recent'] = 'Done: {$a}';
$string['refresh_failed'] = 'Learn Tip could not be refreshed.';
$string['remind'] = 'Remind me';
$string['remind_lead'] = '{$a} before';
$string['remind_more'] = 'Another time or calendar';
$string['reminder_active'] = 'Reminder planned: {$a}';
$string['reminder_sent'] = 'Reminder sent: {$a}';
$string['retry'] = 'Try again';
$string['settings'] = 'My study times and reminders';
$string['short_off'] = 'Suggest all activities again';
$string['short_on'] = 'Short steps today';
$string['signal_completion_required'] = 'counts for course completion';
$string['signal_goal_relevance'] = 'belongs to your learning goal';
$string['signal_learning_need'] = 'fits your current level';
$string['signal_milestone'] = 'counts towards a badge';
$string['signal_recovery_possible'] = 'not passed yet, another attempt is possible';
$string['signal_short_step'] = 'is a short step';
$string['signal_unlock_impact'] = 'is needed for further activities';
$string['signal_urgency'] = 'the deadline is near';
$string['summary'] = '{$a->succeeded} of {$a->total} completed successfully, {$a->open} open now';
$string['tip_heading'] = 'Your next step';
$string['uncertain'] = 'It is not certain whether there is still something to do here.';
$string['why'] = 'Why this recommendation?';
$string['why_desc'] = 'The order follows fixed rules. In favour of this activity, most important first:';
$string['xp'] = 'Level {$a->level}, {$a->xp} points (Level Up XP)';
$string['xp_awarded'] = 'You received {$a} points for it.';
