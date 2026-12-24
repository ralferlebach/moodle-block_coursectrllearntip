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
 * Points of the real block_xp: what was recorded for an activity, and nothing else (#4).
 *
 * @package    block_coursectrllearntip
 * @category   test
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip;

use block_coursectrllearntip\local\recommendation_backend;
use block_coursectrllearntip\local\xp_status;
use block_coursectrllearntip\output\block_content;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/blocks/coursectrllearntip/tests/fixtures/overview_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\local\xp_status::class)]
/**
 * Real rules, real events, real records. Names of block_xp classes are strings because it is optional.
 *
 * Without block_xp the same calls must answer "nothing"; that is what the first assertion of setUp() checks
 * and what the tests end with then.
 *
 * @covers \block_coursectrllearntip\local\xp_status
 * @covers \block_coursectrllearntip\output\block_content
 */
final class xp_integration_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var int Learner. */
    private int $userid;

    /** @var \stdClass[] Pages by name. */
    private array $page = [];

    /** @var object|null World of block_xp. */
    private ?object $world = null;

    /**
     * Course with points: viewing "Rewarded" gives 30, viewing "Plain" gives nothing.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['enablecompletion' => 1]);
        $this->userid = (int) $gen->create_and_enrol($this->course, 'student')->id;
        foreach (['Rewarded', 'Plain', 'Other'] as $name) {
            $this->page[$name] = $gen->create_module('page', ['course' => $this->course->id, 'name' => $name,
                'completion' => COMPLETION_TRACKING_MANUAL]);
        }
        $this->setAdminUser();
        if (!\core_component::get_component_directory('block_xp')) {
            return;
        }
        // The observer of block_xp waits for the end of a transaction, so the test must not run in one.
        $this->preventResetByRollback();
        // The container of block_xp keeps its objects for a request; every test is a new one.
        $this->next_request();
        $di = '\block_xp\di';
        $this->world->get_config()->set('enabled', true);
        // Only the rules of the test, not the defaults of block_xp.
        global $DB;
        $di::get('world_rule_manager_factory')->get_rule_manager($this->world)->detach();
        $DB->delete_records('block_xp_rule', ['contextid' => $this->world->get_context()->id]);
        $this->rule('Rewarded', 30);
    }

    /**
     * Skip nothing: without block_xp there is no statement, and the test is complete.
     *
     * @return bool Whether block_xp is installed.
     */
    private function installed(): bool {
        if ($this->world === null) {
            $this->assertSame(
                ['statement' => xp_status::UNKNOWN, 'points' => null],
                (new xp_status())->get_award((int) $this->course->id, $this->userid, (int) $this->page['Rewarded']->cmid, 0)
            );
            return false;
        }
        return true;
    }

    /**
     * Forget the objects block_xp keeps for a request.
     */
    private function next_request(): void {
        $di = '\block_xp\di';
        $di::reset_container();
        $this->world = $di::get('course_world_factory')->get_world($this->course->id);
    }

    /**
     * Rule: viewing a page gives points.
     *
     * @param string $name Page.
     * @param int $points Points.
     * @return int Rule id.
     */
    private function rule(string $name, int $points): int {
        $this->setAdminUser();
        $class = '\block_xp\external\create_rule';
        $id = (int) $class::execute(
            $this->world->get_context()->id,
            $points,
            ['name' => 'view_activity', 'char1' => ''],
            ['name' => 'cm', 'cmid' => (int) $this->page[$name]->cmid]
        );
        $this->next_request();
        return $id;
    }

    /**
     * The learner views a page; block_xp receives the event and decides itself.
     *
     * @param string $name Page.
     * @param int|null $userid Another learner.
     */
    private function view(string $name, ?int $userid = null): void {
        $this->setUser($userid ?? $this->userid);
        $event = \mod_page\event\course_module_viewed::create([
            'context' => \context_module::instance($this->page[$name]->cmid),
            'objectid' => $this->page[$name]->id,
        ]);
        $event->trigger();
    }

    /**
     * Confirmed points of a page.
     *
     * @param string $name Page.
     * @param int|null $since Default: the last minute.
     * @return int|null
     */
    private function award(string $name, ?int $since = null): ?int {
        $award = (new xp_status())->get_award(
            (int) $this->course->id,
            $this->userid,
            (int) $this->page[$name]->cmid,
            $since ?? time() - MINSECS
        );
        $this->assertSame($award['points'] === null ? xp_status::UNKNOWN : xp_status::AWARDED_CONFIRMED, $award['statement']);
        return $award['points'];
    }

    /**
     * The block for a learner who has just finished a page.
     *
     * @param string $name Page.
     * @return string HTML
     */
    private function block(string $name): string {
        $answer = overview_fixture::overview(['recent' => ['cmid' => (int) $this->page[$name]->cmid, 'name' => $name,
            'time' => time()]]);
        $backend = $this->createStub(recommendation_backend::class);
        $backend->method('fetch')->willReturn(['status' => recommendation_backend::STATUS_AVAILABLE, 'data' => $answer]);
        $renderer = (new \moodle_page())->get_renderer('core');
        $content = new block_content($backend, (int) $this->course->id, false, $this->userid, 7);
        return $renderer->render_from_template('block_coursectrllearntip/content', $content->export_for_template($renderer));
    }

    /**
     * A rule with known points: nothing is promised before, the recorded points are confirmed after.
     */
    public function test_points_of_the_finished_step(): void {
        if (!$this->installed()) {
            return;
        }
        $text = 'You received 30 points for it.';
        $this->assertNull($this->award('Rewarded'));
        $this->assertStringNotContainsString('30 points', $this->block('Rewarded'));
        $this->view('Rewarded');
        $this->assertSame(30, $this->award('Rewarded'));
        $this->assertStringContainsString($text, $this->block('Rewarded'));
        // An activity without a rule: finished, but no points and no word about them.
        $this->view('Plain');
        $this->assertNull($this->award('Plain'));
        $html = $this->block('Plain');
        $this->assertStringContainsString(get_string('recent', 'block_coursectrllearntip', 'Plain'), $html);
        $this->assertStringNotContainsString('You received', $html);
    }

    /**
     * Points for other activities, of other learners or from before belong to nobody else's step; the
     * total alone could not tell them apart.
     */
    public function test_points_from_elsewhere_are_not_attributed(): void {
        if (!$this->installed()) {
            return;
        }
        $this->rule('Other', 7);
        $someone = (int) $this->getDataGenerator()->create_and_enrol($this->course, 'student')->id;
        $this->view('Rewarded');
        $this->view('Other');
        $this->view('Rewarded', $someone);
        $this->setUser($this->userid);
        $this->assertSame(37, (int) $this->world->get_store()->get_state($this->userid)->get_xp());
        $this->assertSame([30, 7], [$this->award('Rewarded'), $this->award('Other')]);
        $this->assertNull($this->award('Rewarded', time() + MINSECS), 'Earlier points are not repeated');
    }

    /**
     * Whatever block_xp decides about repeated work, changed rules and its limits is what is shown.
     */
    public function test_repeats_limits_and_changed_rules_follow_block_xp(): void {
        global $DB;
        if (!$this->installed()) {
            return;
        }
        $total = fn(): int => (int) $this->world->get_store()->get_state($this->userid)->get_xp();
        // Views are limited by block_xp itself; the shown points always equal what it really added.
        for ($i = 0; $i < 15; $i++) {
            $this->view('Rewarded');
            $this->assertSame($total(), $this->award('Rewarded'), 'View ' . ($i + 1));
        }
        $this->assertLessThan(15 * 30, $total(), 'The limit of block_xp applied');
        // A changed rule changes later awards only.
        $before = $this->award('Rewarded');
        $DB->delete_records('block_xp_rule', ['contextid' => $this->world->get_context()->id]);
        $this->rule('Other', 5);
        $this->assertSame($before, $this->award('Rewarded'));
        $this->assertNull($this->award('Other'));
    }

    /**
     * Points that arrive later, for example after grading, count for their activity from their own time.
     */
    public function test_late_points(): void {
        if (!$this->installed()) {
            return;
        }
        $class = '\block_xp\local\reason\activity_viewed_reason';
        $reason = new $class();
        $reason->set_env_id((int) \context_module::instance($this->page['Plain']->cmid)->id);
        $this->world->get_store()->increase_with_reason($this->userid, 12, $reason);
        $this->assertSame(12, $this->award('Plain'));
        // Points given by hand have no activity.
        $this->world->get_store()->increase($this->userid, 50);
        $this->assertSame(12, $this->award('Plain'));
        $this->assertNull($this->award('Rewarded'));
    }

    /**
     * No statement without points in the course or without permission to see them.
     */
    public function test_switched_off_or_not_permitted(): void {
        if (!$this->installed()) {
            return;
        }
        $this->view('Rewarded');
        $this->world->get_config()->set('enabled', false);
        $this->assertNull($this->award('Rewarded'));
        $this->world->get_config()->set('enabled', true);
        $this->assertSame(30, $this->award('Rewarded'));
        $this->assertSame(30, $this->award('Rewarded'), 'Showing it awards nothing');
        $outsider = (int) $this->getDataGenerator()->create_user()->id;
        $this->setUser($outsider);
        $award = (new xp_status())->get_award((int) $this->course->id, $outsider, (int) $this->page['Rewarded']->cmid, 0);
        $this->assertNull($award['points']);
    }

    /**
     * Points collected for the whole site: the record still names the activity, and the total is the site's.
     */
    public function test_points_for_the_whole_site(): void {
        if (!$this->installed()) {
            return;
        }
        $di = '\block_xp\di';
        $di::get('config')->set('context', CONTEXT_SYSTEM);
        $di::reset_container();
        $this->world = $di::get('course_world_factory')->get_world($this->course->id);
        $this->world->get_config()->set('enabled', true);
        $this->assertSame(CONTEXT_SYSTEM, (int) $this->world->get_context()->contextlevel);
        $class = '\block_xp\local\reason\activity_viewed_reason';
        $reason = new $class();
        $reason->set_env_id((int) \context_module::instance($this->page['Rewarded']->cmid)->id);
        $this->world->get_store()->increase_with_reason($this->userid, 25, $reason);
        $elsewhere = $this->getDataGenerator()->create_course();
        $status = new xp_status();
        $this->setUser($this->userid);
        $this->assertSame(25, $status->get((int) $this->course->id, $this->userid)['xp'] ?? null);
        $this->assertSame(25, $status->get((int) $elsewhere->id, $this->userid)['xp'] ?? null);
        $this->assertSame(25, $this->award('Rewarded'));
        $this->assertNull($this->award('Plain'));
        $di::reset_container();
    }
}
