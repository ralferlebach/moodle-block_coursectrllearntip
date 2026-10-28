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

namespace block_coursectrllearntip;

#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\output\block_content::class)]
/**
 * Rendering of the Learn Tip block for the different roles.
 *
 * @package    block_coursectrllearntip
 * @category   test
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_coursectrllearntip
 * @covers     \block_coursectrllearntip\output\block_content
 */
final class block_test extends \advanced_testcase {
    /**
     * Load the block class.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/coursectrllearntip/block_coursectrllearntip.php');
    }

    /**
     * Add the block to a course and return a block object prepared for rendering.
     *
     * @param \stdClass $course Course.
     * @return \block_coursectrllearntip
     */
    private function block_for(\stdClass $course): \block_coursectrllearntip {
        $page = new \moodle_page();
        $page->set_context(\context_course::instance($course->id));
        $page->set_course($course);
        $page->set_pagetype('course-view-topics');
        $page->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        $page->blocks->load_blocks();
        $page->blocks->add_block_at_end_of_default_region('coursectrllearntip');
        $instance = $this->getDataGenerator()->get_plugin_generator('block_coursectrllearntip')
            ->create_instance(['parentcontextid' => \context_course::instance($course->id)->id,
                'pagetypepattern' => 'course-view-*']);
        return block_instance('coursectrllearntip', $instance, $page);
    }

    /**
     * Metadata of the block.
     */
    public function test_metadata(): void {
        $this->resetAfterTest();
        $block = new \block_coursectrllearntip();
        $this->assertSame('Learn Tip', $block->title);
        $this->assertFalse($block->instance_allow_multiple());
        $this->assertFalse($block->has_config());
        $this->assertSame(
            ['course-view' => true, 'site' => false, 'my' => false, 'mod' => false],
            $block->applicable_formats()
        );
    }

    /**
     * Students see their next step and the status matrix, no hub link.
     */
    public function test_student_sees_tip_and_matrix_without_hub_link(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student');
        $first = $gen->create_module('page', ['course' => $course->id, 'name' => 'First page',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $gen->create_module('page', ['course' => $course->id, 'name' => 'Second page',
            'completion' => COMPLETION_TRACKING_MANUAL, 'availability' => json_encode(['op' => '&', 'showc' => [true],
                'c' => [['type' => 'completion', 'cm' => (int) $first->cmid, 'e' => 1]]])]);
        $this->setAdminUser();
        $block = $this->block_for($course);
        $this->setUser($student);
        $text = $block->get_content()->text;
        $this->assertStringContainsString('data-status="available"', $text);
        $this->assertStringContainsString('First page', $text);
        $this->assertStringContainsString(get_string('reason_unlocks', 'block_coursectrllearntip', 1), $text);
        $this->assertSame(2, substr_count($text, 'data-region="block_coursectrllearntip-tile"'));
        $this->assertStringContainsString('lt-locked', $text);
        $this->assertStringNotContainsString('/local/coursectrl/index.php', $text);
    }

    /**
     * Without the learner capability, the block says so instead of staying empty.
     */
    public function test_student_without_learner_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setAdminUser();
        $block = $this->block_for($course);
        $role = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability(
            'local/coursectrl:viewownrecommendations',
            CAP_PROHIBIT,
            $role,
            \context_course::instance($course->id)->id,
            true
        );
        $this->setUser($student);
        $text = $block->get_content()->text;
        $this->assertStringContainsString('data-status="not_permitted"', $text);
        $this->assertStringContainsString(get_string('message_not_permitted', 'block_coursectrllearntip'), $text);
    }

    /**
     * Teachers additionally get the link to CourseCtrl Hub.
     */
    public function test_teacher_sees_hub_link(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setAdminUser();
        $block = $this->block_for($course);
        $this->setUser($teacher);
        $text = $block->get_content()->text;
        $this->assertStringContainsString('/local/coursectrl/index.php', $text);
        $this->assertStringContainsString(get_string('openhub', 'block_coursectrllearntip'), $text);
    }

    /**
     * Without the view capability the block stays empty.
     */
    public function test_view_capability_override(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setAdminUser();
        $block = $this->block_for($course);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('block/coursectrllearntip:view', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        $this->setUser($student);
        $this->assertSame('', $block->get_content()->text);
    }

    /**
     * The template context reports an unsupported site without a hub link.
     */
    public function test_unsupported_backend(): void {
        $this->resetAfterTest();
        $backend = new class extends \block_coursectrllearntip\local\recommendation_backend {
            /**
             * Simulate a site without local_coursectrl.
             *
             * @return string
             */
            public function get_status(): string {
                return self::STATUS_UNSUPPORTED;
            }
        };
        $this->setAdminUser();
        $renderer = (new \moodle_page())->get_renderer('core');
        $context = (new output\block_content($backend, 1, true))->export_for_template($renderer);
        $this->assertSame('unsupported', $context['status']);
        $this->assertFalse($context['showhub']);
        $this->assertSame(get_string('message_unsupported', 'block_coursectrllearntip'), $context['message']);
    }
}
