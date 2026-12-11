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
$DB->insert_record('block_instances', (object) [
    'blockname' => 'coursectrllearntip',
    'parentcontextid' => context_course::instance($course->id)->id,
    'showinsubcontexts' => 0,
    'pagetypepattern' => 'course-view-*',
    'subpagepattern' => null,
    'defaultregion' => 'side-pre',
    'defaultweight' => 0,
    'configdata' => '',
    'timecreated' => time(),
    'timemodified' => time(),
]);
rebuild_course_cache((int) $course->id, true);

// Stable screens: no user tours over the page, and the block drawer open.
$DB->set_field('tool_usertours_tours', 'enabled', 0);
cache_helper::purge_by_definition('tool_usertours', 'tourdata');
set_user_preference('drawer-open-block', 1, $teacher);
set_user_preference('drawer-open-block', 1, $student);

$exports = [
    'COURSECTRL_BASE_URL' => $CFG->wwwroot,
    'LEARNTIP_COURSEID' => (string) $course->id,
    'COURSECTRL_TEACHER' => $teacher->username,
    'COURSECTRL_STUDENT' => $student->username,
    'COURSECTRL_PASSWORD' => $password,
];
foreach ($exports as $name => $value) {
    echo 'export ' . $name . "='" . str_replace("'", "'\\''", $value) . "'\n";
}
