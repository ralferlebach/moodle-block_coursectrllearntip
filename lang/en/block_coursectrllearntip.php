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

$string['access_later'] = 'opens later';
$string['access_locked'] = 'not accessible';
$string['alternative'] = 'Or:';
$string['completion_complete'] = 'completed';
$string['completion_complete_fail'] = 'completed, not passed';
$string['completion_complete_pass'] = 'completed and passed';
$string['completion_incomplete'] = 'not completed';
$string['completion_none'] = 'no completion tracking';
$string['coursectrllearntip:addinstance'] = 'Add a new Learn Tip block';
$string['coursectrllearntip:view'] = 'View the Learn Tip block';
$string['detail_error'] = 'Your progress could not be loaded right now. Please reload the page later.';
$string['detail_missing'] = 'The recommendation service of Course Control Hub is not available yet. Your next learning step will appear here once it is.';
$string['detail_not_permitted'] = 'Learn Tip shows your own progress, which is not available for your role in this course.';
$string['detail_unsupported'] = 'Learn Tip needs a compatible version of Course Control Hub (local_coursectrl). Please contact your site administrator.';
$string['grade_failed'] = 'grade below the pass grade';
$string['grade_graded'] = 'graded';
$string['grade_hidden'] = 'grade not visible';
$string['grade_none'] = 'not graded';
$string['grade_passed'] = 'passed';
$string['grade_pending'] = 'no grade yet';
$string['matrix_heading'] = 'Your activities';
$string['matrix_legend'] = 'Each square is one activity in course order: the frame shows completion (green = completed, red = not passed, dotted = not tracked), the filling shows the grade (green = passed, red = below the pass grade, blue = graded, striped = no grade yet, grey = not visible). Dashed squares are not accessible yet.';
$string['message_error'] = 'Learn Tip is temporarily unavailable.';
$string['message_missing'] = 'Learn Tip is being prepared.';
$string['message_not_permitted'] = 'No learning tips for your role.';
$string['message_unsupported'] = 'Learn Tip is not available on this site.';
$string['notip_alldone'] = 'Well done: you have completed every activity you can see successfully.';
$string['notip_nothingopen'] = 'There is nothing you can work on right now. Further activities will open later.';
$string['openhub'] = 'Open Course Control Hub';
$string['pluginname'] = 'Learn Tip';
$string['privacy:metadata'] = 'The Learn Tip block does not store any personal data.';
$string['reason_criterion'] = 'Counts towards completing the course.';
$string['reason_due_soon'] = 'Due {$a}.';
$string['reason_next_in_course'] = 'The next open activity in this course.';
$string['reason_retry'] = 'Not passed yet – you can try again.';
$string['reason_unlocks'] = 'Completing it opens up {$a} further activities.';
$string['summary'] = '{$a->succeeded} of {$a->total} completed successfully, {$a->open} open now';
$string['tip_heading'] = 'Your next step';
