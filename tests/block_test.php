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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/blocks/coursectrllearntip/tests/fixtures/overview_fixture.php');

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
        $instance = $this->getDataGenerator()->create_block('coursectrllearntip', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'pagetypepattern' => 'course-view-*',
        ]);
        $block = block_instance('coursectrllearntip', $instance, $page);
        if (!$block instanceof \block_coursectrllearntip) {
            throw new \coding_exception('block_coursectrllearntip could not be instantiated');
        }
        return $block;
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
        $this->assertStringContainsString('Needed for &quot;Second page&quot;.', $text);
        $this->assertSame(2, substr_count($text, 'data-region="block_coursectrllearntip-tile"'));
        $this->assertStringContainsString('lt-a-locked', $text);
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
     * The learner preview is separate from the teacher view: with the switched role, nothing in the
     * block (tiles, counts, labels, details, tip) tells of activities learners may not see.
     */
    public function test_learner_preview_hides_what_learners_may_not_see(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $coursecontext = \context_course::instance($course->id);
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $group = $gen->create_group(['courseid' => $course->id]);
        $hiding = fn(array $condition) => json_encode(['op' => '&', 'showc' => [false], 'c' => [$condition]]);
        $page = fn(string $name, array $extra = []) => $gen->create_module('page', $extra + ['course' => $course->id,
            'name' => $name, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $page('Open to everybody');
        $page('Secret draft', ['visible' => 0]);
        $page('Secret group task', ['availability' => $hiding(['type' => 'group', 'id' => (int) $group->id])]);
        $gen->create_module('assign', ['course' => $course->id, 'name' => 'Secret exam', 'visible' => 0, 'grade' => 100,
            'duedate' => time() + DAYSECS]);
        $this->setAdminUser();
        $block = $this->block_for($course);
        $this->setUser($teacher);

        $asteacher = $block->get_content()->text;
        $this->assertStringContainsString('Secret group task', $asteacher);
        $this->assertStringContainsString(get_string('preview', 'block_coursectrllearntip'), $asteacher);
        $this->assertStringContainsString('/course/switchrole.php?id=' . $course->id . '&amp;switchrole=-1', $asteacher);

        role_switch((int) $DB->get_field('role', 'id', ['shortname' => 'student']), $coursecontext);
        $block = $this->block_for_switched($course);
        $aslearner = $block->get_content()->text;
        $this->assertStringContainsString('Open to everybody', $aslearner);
        $this->assertStringNotContainsString('Secret', $aslearner);
        $this->assertSame(1, substr_count($aslearner, 'data-region="block_coursectrllearntip-tile"'));
        $this->assertStringContainsString(get_string('preview_active', 'block_coursectrllearntip'), $aslearner);
        $this->assertStringNotContainsString('switchrole.php', $aslearner);
        $this->assertStringNotContainsString('/local/coursectrl/index.php', $aslearner);

        // It is the answer a real learner without progress gets, apart from the note.
        $student = $gen->create_and_enrol($course, 'student');
        role_switch(0, $coursecontext);
        $this->setUser($student);
        $real = $this->block_for_switched($course)->get_content()->text;
        $this->assertSame(1, substr_count($real, 'data-region="block_coursectrllearntip-tile"'));
        $this->assertStringNotContainsString(get_string('preview_active', 'block_coursectrllearntip'), $real);
        $normalise = fn(string $html) => preg_replace(
            [
                '~<p[^>]*previewactive">.*?</p>~s',
                '~name="sesskey" value="[^"]*"~',
                '~(lt-[a-z]+-|id="|for="|aria-[a-z]+=")[0-9a-z]{8,}~',
            ],
            '',
            $html
        );
        $this->assertSame(
            preg_replace('/\s+/', ' ', strip_tags($normalise($real))),
            preg_replace('/\s+/', ' ', strip_tags($normalise($aslearner)))
        );
    }

    /**
     * The block of the course again, without the content rendered before.
     *
     * @param \stdClass $course Course.
     * @return \block_coursectrllearntip
     */
    private function block_for_switched(\stdClass $course): \block_coursectrllearntip {
        global $DB;
        $instance = $DB->get_records('block_instances', ['blockname' => 'coursectrllearntip'], 'id DESC', '*', 0, 1);
        // Another role is another request: nothing kept from the page before.
        \course_modinfo::clear_instance_cache($course);
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_context(\context_course::instance($course->id));
        $page->set_url('/course/view.php', ['id' => $course->id]);
        $block = block_instance('coursectrllearntip', reset($instance), $page);
        $this->assertInstanceOf(\block_coursectrllearntip::class, $block);
        return $block;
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

    /**
     * A backend fake that reports "available" with a given answer.
     *
     * @param array $answer Answer.
     * @return \block_coursectrllearntip\local\recommendation_backend
     */
    private function available_backend(array $answer): \block_coursectrllearntip\local\recommendation_backend {
        return new class ($answer) extends \block_coursectrllearntip\local\recommendation_backend {
            /** @var array Answer. */
            private array $answer;

            /**
             * Constructor.
             *
             * @param array $answer Answer.
             */
            public function __construct(array $answer) {
                $this->answer = $answer;
            }

            /**
             * Return the answer as available, bypassing the backend's own check.
             *
             * @param int $courseid Course id.
             * @param int $userid User id.
             * @return array
             */
            public function fetch(int $courseid, int $userid): array {
                return ['status' => self::STATUS_AVAILABLE, 'data' => $this->answer];
            }
        };
    }

    /**
     * The renderer refuses an unchecked answer on its own and shows the localized fallback
     * (Learn Tip #12, AK2/AK4).
     */
    public function test_renderer_refuses_unchecked_answer(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $renderer = (new \moodle_page())->get_renderer('core');
        $backend = $this->available_backend(['version' => 2, 'activities' => [['cmid' => 'x']]]);

        $context = (new output\block_content($backend, 1, false))->export_for_template($renderer);

        $this->assertSame('error', $context['status']);
        $this->assertFalse($context['available']);
        $this->assertSame(get_string('message_error', 'block_coursectrllearntip'), $context['message']);
        $html = $renderer->render_from_template('block_coursectrllearntip/content', $context);
        $this->assertStringContainsString(get_string('message_error', 'block_coursectrllearntip'), $html);
    }

    /**
     * An empty but valid answer renders without tiles (Learn Tip #12, AK3 "leere Liste").
     */
    public function test_empty_answer_renders(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $renderer = (new \moodle_page())->get_renderer('core');
        $backend = $this->available_backend(overview_fixture::overview(['tip' => null, 'activities' => [],
            'counts' => ['total' => 0, 'succeeded' => 0, 'open' => 0, 'locked' => 0]]));

        $context = (new output\block_content($backend, 1, false))->export_for_template($renderer);

        $this->assertSame('available', $context['status']);
        $this->assertFalse($context['hastiles']);
        $this->assertFalse($context['hastip']);
        $this->assertSame(get_string('notip_empty', 'block_coursectrllearntip'), $context['notip']);
    }

    /**
     * Zero, one and several recommendations with the real learner service (Learn Tip #11, AK2).
     */
    public function test_zero_one_several_recommendations(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $render = function (\stdClass $course, \stdClass $student): string {
            $this->setAdminUser();
            $block = $this->block_for($course);
            $this->setUser($student);
            return $block->get_content()->text;
        };

        // Several: two open activities give a tip and an alternative.
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student');
        $first = $gen->create_module('page', ['course' => $course->id, 'name' => 'Alpha',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $gen->create_module('page', ['course' => $course->id, 'name' => 'Beta', 'completion' => COMPLETION_TRACKING_MANUAL]);
        $text = $render($course, $student);
        $this->assertStringContainsString('data-region="block_coursectrllearntip-tiplink"', $text);
        $this->assertStringContainsString('data-region="block_coursectrllearntip-alternative"', $text);

        // One: a single open activity gives a tip without alternative.
        $single = $gen->create_course(['enablecompletion' => 1]);
        $learner = $gen->create_and_enrol($single, 'student');
        $only = $gen->create_module('page', ['course' => $single->id, 'name' => 'Only',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $text = $render($single, $learner);
        $this->assertStringContainsString('data-region="block_coursectrllearntip-tiplink"', $text);
        $this->assertStringNotContainsString('data-region="block_coursectrllearntip-alternative"', $text);

        // Zero: everything completed, the tip section only carries the notice.
        $completion = new \completion_info($single);
        $completion->update_state(get_fast_modinfo($single)->get_cm($only->cmid), COMPLETION_COMPLETE, $learner->id);
        $text = $render($single, $learner);
        $this->assertStringNotContainsString('data-region="block_coursectrllearntip-tiplink"', $text);
        $this->assertStringNotContainsString('data-region="block_coursectrllearntip-alternative"', $text);
        $this->assertStringContainsString(get_string('notip_alldone', 'block_coursectrllearntip'), $text);
    }

    /**
     * Hidden activities and other learners' progress never show (Learn Tip #11, AK2/DoD3).
     */
    public function test_hidden_activities_and_foreign_data_stay_out(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student', ['firstname' => 'Ann']);
        $other = $gen->create_and_enrol($course, 'student', ['firstname' => 'Bea']);
        $visible = $gen->create_module('page', ['course' => $course->id, 'name' => 'Visible page',
            'completion' => COMPLETION_TRACKING_MANUAL]);
        $gen->create_module('page', ['course' => $course->id, 'name' => 'Hidden page', 'visible' => 0,
            'completion' => COMPLETION_TRACKING_MANUAL]);
        // Another learner completes the visible page.
        (new \completion_info($course))->update_state(
            get_fast_modinfo($course)->get_cm($visible->cmid),
            COMPLETION_COMPLETE,
            $other->id
        );

        $this->setAdminUser();
        $block = $this->block_for($course);
        $this->setUser($student);
        $text = $block->get_content()->text;

        $this->assertStringNotContainsString('Hidden page', $text);
        $this->assertSame(1, substr_count($text, 'data-region="block_coursectrllearntip-tile"'));
        // Ann has not completed anything: Bea's completion does not appear in her view.
        $this->assertStringContainsString('Visible page', $text);
        $this->assertStringContainsString('data-region="block_coursectrllearntip-tiplink"', $text);
        $this->assertStringNotContainsString('Bea', $text);
    }

    /**
     * The block looks the same for a hidden pass and a hidden fail (Local #47).
     */
    public function test_hidden_result_does_not_show(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $assign = $gen->create_module('assign', ['course' => $course->id, 'name' => 'Exam', 'grade' => 100,
            'gradepass' => 50, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1,
            'completionpassgrade' => 1]);
        $item = \grade_item::fetch(['courseid' => $course->id, 'itemmodule' => 'assign', 'iteminstance' => $assign->id]);
        $item->set_hidden(1);
        $html = [];
        foreach ([90, 10] as $grade) {
            $student = $gen->create_and_enrol($course, 'student');
            grade_update(
                'mod/assign',
                $course->id,
                'mod',
                'assign',
                $assign->id,
                0,
                ['userid' => $student->id, 'rawgrade' => $grade]
            );
            $this->setAdminUser();
            $block = $this->block_for($course);
            $this->setUser($student);
            // Ids the output class numbers per rendering are no information about the learner.
            $text = preg_replace('/(id|for|aria-[a-z]+)="[^"]*\d+[^"]*"/', '$1=""', $block->get_content()->text);
            // Neither is the session key of the signed-in user.
            $html[] = preg_replace('/name="sesskey" value="[^"]*"/', '', $text);
        }
        $this->assertStringContainsString(get_string('completion_unknown', 'block_coursectrllearntip'), $html[0]);
        $this->assertSame($html[0], $html[1]);
    }
}
