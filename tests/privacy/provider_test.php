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

namespace block_coursectrllearntip\privacy;

#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\privacy\provider::class)]
/**
 * The null provider is justified: rendering the block stores nothing about the user.
 *
 * @package    block_coursectrllearntip
 * @category   test
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_coursectrllearntip\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The reason string exists.
     */
    public function test_reason(): void {
        $this->assertSame('privacy:metadata', provider::get_reason());
        $this->assertNotEmpty(get_string(provider::get_reason(), 'block_coursectrllearntip'));
    }

    /**
     * Rendering the block as a student writes no preferences, plugin config or log entries.
     */
    public function test_rendering_stores_no_personal_data(): void {
        global $CFG, $DB, $PAGE;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/coursectrllearntip/block_coursectrllearntip.php');
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setAdminUser();
        $instance = $this->getDataGenerator()->get_plugin_generator('block_coursectrllearntip')
            ->create_instance(['parentcontextid' => \context_course::instance($course->id)->id]);
        $page = new \moodle_page();
        $page->set_context(\context_course::instance($course->id));
        $page->set_course($course);
        $page->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        $PAGE = $page;

        $prefs = $DB->count_records('user_preferences');
        $config = $DB->count_records('config_plugins', ['plugin' => 'block_coursectrllearntip']);
        $this->setUser($student);
        $block = block_instance('coursectrllearntip', $instance, $page);
        $this->assertNotSame('', $block->get_content()->text);
        $this->assertSame($prefs, $DB->count_records('user_preferences'));
        $this->assertSame($config, $DB->count_records('config_plugins', ['plugin' => 'block_coursectrllearntip']));
        $this->assertSame(0, $DB->count_records('logstore_standard_log', ['component' => 'block_coursectrllearntip']));
        $this->assertSame(0, $DB->count_records_select(
            'user_preferences',
            $DB->sql_like('name', ':n'),
            ['n' => '%coursectrllearntip%']
        ));
    }
}
