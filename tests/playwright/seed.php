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
 * CLI seed for the block_coursectrllearntip Playwright user stories.
 *
 * Creates a course with the Learn Tip block, a teacher and a student, and prints shell
 * "export" lines. Disposable test sites only.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
// Moodle 5.1+ keeps plugins below public/, where public/config.php is the entry point.
require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/completionlib.php');

// The output is sourced by a shell: no debugging output, and no welcome emails to fake addresses.
$CFG->debug = 0;
$CFG->debugdisplay = 0;
$CFG->debugdeveloper = false;
$CFG->noemailever = true;

$gen = new testing_data_generator();
$suffix = substr(md5(uniqid('', true)), 0, 6);
$password = 'Test-' . $suffix . '!1';
$course = $gen->create_course(['fullname' => 'Learn Tip course ' . $suffix, 'shortname' => 'LTPW' . $suffix,
    'enablecompletion' => 1]);
$teacher = $gen->create_user(['username' => 'ltteacher' . $suffix, 'password' => $password, 'firstname' => 'Tina',
    'lastname' => 'Teacher']);
$student = $gen->create_user(['username' => 'ltstudent' . $suffix, 'password' => $password, 'firstname' => 'Sam',
    'lastname' => 'Student']);
$gen->enrol_user($teacher->id, $course->id, 'editingteacher');
$gen->enrol_user($student->id, $course->id, 'student');
$first = $gen->create_module('page', ['course' => $course->id, 'name' => 'First steps', 'completion' => 1]);
$gen->create_module('page', ['course' => $course->id, 'name' => 'Next chapter', 'completion' => 1,
    'availability' => json_encode(['op' => '&', 'showc' => [true],
        'c' => [['type' => 'completion', 'cm' => (int) $first->cmid, 'e' => 1]]])]);
// A second course with every kind of tile (#8): name => expected mark.
$matrix = $gen->create_course(['fullname' => 'Matrix ' . $suffix, 'shortname' => 'LTPWM' . $suffix, 'enablecompletion' => 1,
    'numsections' => 3]);
$gen->enrol_user($student->id, $matrix->id, 'student');
$gen->enrol_user($teacher->id, $matrix->id, 'editingteacher');
$restrict = fn (array $conditions) => json_encode(['op' => '&', 'showc' => array_fill(0, count($conditions), true),
    'c' => $conditions]);
$make = fn (string $mod, string $name, array $extra = []) => $gen->create_module($mod, $extra + ['course' => $matrix->id,
    'name' => $name, 'section' => 1]);
$make('page', 'Neither', ['completion' => 0]);
$done = $make('page', 'Only completion', ['completion' => 1]);
$quizzes = [];
foreach (
    [
        'Only grade' => [['completion' => 0], null],
        'Passed' => [['completion' => 1], 80],
        'Try again' => [['completion' => 1], 20],
        'Used up' => [['completion' => 1, 'attempts' => 1], 20],
        'Hidden result' => [['completion' => 2, 'completionusegrade' => 1, 'completionpassgrade' => 1], 80],
    ] as $name => [$extra, $grade]
) {
    $quiz = $make('quiz', $name, $extra + ['grade' => 100, 'gradepass' => 50, 'attempts' => 0, 'section' => 2]);
    $item = grade_item::fetch(['itemmodule' => 'quiz', 'iteminstance' => $quiz->id, 'courseid' => $matrix->id]);
    if ($name === 'Hidden result') {
        $item->set_hidden(1);
    }
    if ($grade !== null) {
        $item->update_final_grade($student->id, $grade);
    }
    if ($name === 'Used up') {
        $DB->insert_record('quiz_attempts', (object) ['quiz' => $quiz->id, 'userid' => $student->id, 'attempt' => 1,
            'uniqueid' => random_int(100000000, 900000000), 'layout' => '',
            'currentpage' => 0, 'preview' => 0, 'state' => 'finished', 'timestart' => time() - 60,
            'timefinish' => time() - 30, 'timemodified' => time(), 'timemodifiedoffline' => 0, 'sumgrades' => 1]);
    }
    $quizzes[$name] = $quiz;
}
$make('page', 'Conditional', ['completion' => 1, 'section' => 3, 'availability' => $restrict([['type' => 'date', 'd' => '>=',
    't' => time() - DAYSECS]])]);
$make('page', 'Locked', ['completion' => 1, 'section' => 3, 'availability' => $restrict([['type' => 'completion',
    'cm' => (int) $done->cmid, 'e' => 1]])]);
$make('page', 'Expired', ['completion' => 1, 'section' => 3, 'availability' => $restrict([['type' => 'date', 'd' => '<',
    't' => time() - DAYSECS]])]);
$make('page', 'Secret group task', ['completion' => 1, 'section' => 3, 'availability' => json_encode(['op' => '&',
    'showc' => [false], 'c' => [['type' => 'group', 'id' => (int) $gen->create_group(['courseid' => $matrix->id])->id]]])]);
$make('page', 'Secret page', ['completion' => 1, 'section' => 3, 'visible' => 0]);
$make('assign', 'Essay', ['completion' => 1, 'section' => 3, 'duedate' => time() + 6 * DAYSECS,
    'assignsubmission_onlinetext_enabled' => 1]);
$passed = get_fast_modinfo($matrix)->get_cm($quizzes['Passed']->cmid);
(new completion_info($matrix))->update_state($passed, COMPLETION_COMPLETE, $student->id);

foreach ([$course, $matrix] as $target) {
    $DB->insert_record('block_instances', (object) [
        'blockname' => 'coursectrllearntip',
        'parentcontextid' => context_course::instance($target->id)->id,
        'showinsubcontexts' => 0,
        'pagetypepattern' => 'course-view-*',
        'subpagepattern' => null,
        'defaultregion' => 'side-pre',
        'defaultweight' => 0,
        'configdata' => '',
        'timecreated' => time(),
        'timemodified' => time(),
    ]);
    rebuild_course_cache((int) $target->id, true);
}

// Stable screens: no user tours over the page, and the block drawer open.
$DB->set_field('tool_usertours_tours', 'enabled', 0);
cache_helper::purge_by_definition('tool_usertours', 'tourdata');
set_user_preference('drawer-open-block', 1, $teacher);
set_user_preference('drawer-open-block', 1, $student);

$exports = [
    'COURSECTRL_BASE_URL' => $CFG->wwwroot,
    'LEARNTIP_COURSEID' => (string) $course->id,
    'LEARNTIP_MATRIXID' => (string) $matrix->id,
    'COURSECTRL_TEACHER' => $teacher->username,
    'COURSECTRL_STUDENT' => $student->username,
    'COURSECTRL_PASSWORD' => $password,
];
foreach ($exports as $name => $value) {
    echo 'export ' . $name . "='" . str_replace("'", "'\\''", $value) . "'\n";
}
