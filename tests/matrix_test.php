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
 * Tests of the matrix tiles, the tip's texts and the optional XP line.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip;

use block_coursectrllearntip\local\recommendation_backend;
use block_coursectrllearntip\local\tile_state;
use block_coursectrllearntip\local\xp_status;
use block_coursectrllearntip\output\block_content;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/blocks/coursectrllearntip/tests/fixtures/overview_fixture.php');
require_once($CFG->dirroot . '/blocks/coursectrllearntip/tests/fixtures/xp_world_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\local\tile_state::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\local\xp_status::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\output\block_content::class)]
/**
 * The block shows decisions of the learner service and invents none.
 *
 * @covers \block_coursectrllearntip\local\tile_state
 * @covers \block_coursectrllearntip\local\xp_status
 * @covers \block_coursectrllearntip\output\block_content
 */
final class matrix_test extends \advanced_testcase {
    /**
     * Rendered block for an answer.
     *
     * @param array $data Overview.
     * @param xp_status|null $xp XP source.
     * @param bool $teacher Whether the viewer may open the hub.
     * @return string HTML
     */
    private function render(array $data, ?xp_status $xp = null, bool $teacher = false): string {
        $this->assertNull(recommendation_backend::validate_overview($data));
        $backend = $this->createMock(recommendation_backend::class);
        $backend->method('fetch')->willReturn(['status' => recommendation_backend::STATUS_AVAILABLE, 'data' => $data]);
        $renderer = (new \moodle_page())->get_renderer('core');
        $content = new block_content($backend, 2, $teacher, (int) get_admin()->id, 7, $xp);
        return $renderer->render_from_template('block_coursectrllearntip/content', $content->export_for_template($renderer));
    }

    /**
     * Outline and fill say what is configured, whatever the result is; access is independent of both.
     */
    public function test_structure_is_independent_of_results(): void {
        foreach ([[false, false], [true, false], [false, true], [true, true]] as [$completion, $grade]) {
            foreach (
                ['always_open' => 'open', 'conditional_open_now' => 'conditional', 'locked' => 'locked',
                'expired' => 'expired', 'unknown' => 'unknown'] as $access => $class
            ) {
                foreach (['yes', 'no', 'partial', 'unknown', 'not_applicable'] as $fulfilled) {
                    foreach (['pending', 'received_passed', 'received_failed', 'hidden_or_unavailable'] as $result) {
                        $tile = tile_state::from_status(overview_fixture::status(['completion_configured' => $completion,
                            'grade_configured' => $grade, 'access_state' => $access, 'fulfilled' => $fulfilled,
                            'grade_state' => $grade ? $result : 'not_graded']));
                        $this->assertSame([$completion, $grade, $class], [$tile['outline'], $tile['fill'], $tile['access']]);
                        // The tick appears exactly when every configured goal is reached.
                        $this->assertSame($fulfilled === 'yes', $tile['mark'] === tile_state::MARK_DONE);
                    }
                }
            }
        }
    }

    /**
     * Marks in the order of the questions: reached, disclosed, failed and what is still possible.
     *
     * @dataProvider marks
     * @param array $status Changed fields of the status.
     * @param string $mark Expected mark.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('marks')]
    public function test_marks(array $status, string $mark): void {
        $tile = tile_state::from_status(overview_fixture::status($status));
        $this->assertSame($mark, $tile['mark']);
        $this->assertSame($mark === '' ? '' : tile_state::SYMBOLS[$mark], $tile['symbol']);
        if ($mark !== '') {
            $this->assertTrue(get_string_manager()->string_exists('mark_' . $mark, 'block_coursectrllearntip'));
        }
    }

    /**
     * Situations.
     *
     * @return array
     */
    public static function marks(): array {
        $failed = ['grade_configured' => true, 'grade_state' => 'received_failed'];
        return [
            'nothing done' => [[], ''],
            'no goal at all' => [['fulfilled' => 'not_applicable', 'completion_configured' => false], ''],
            'everything reached' => [['fulfilled' => 'yes'], 'done'],
            'failed, retry now' => [$failed + ['recovery_state' => 'can_improve_now'], 'retry'],
            'failed, retry later' => [$failed + ['recovery_state' => 'can_improve_later'], 'later'],
            'failed, teacher' => [$failed + ['recovery_state' => 'teacher_dependent'], 'teacher'],
            'failed, final' => [$failed + ['recovery_state' => 'cannot_improve_final'], 'final'],
            'failed, rules unknown' => [$failed + ['recovery_state' => 'unknown'], 'failed'],
            'failed completion without a grade' => [['completion_state' => 3, 'recovery_state' => 'can_improve_now'], 'retry'],
            'completed but failed' => [$failed + ['fulfilled' => 'partial', 'recovery_state' => 'can_improve_now'], 'retry'],
            'completed, grade to come' => [['grade_configured' => true, 'grade_state' => 'pending', 'fulfilled' => 'partial'],
                'waiting'],
            'graded, completion missing' => [['grade_configured' => true, 'grade_state' => 'received_passed',
                'fulfilled' => 'partial'], 'partial'],
            'hidden grade' => [['grade_configured' => true, 'grade_state' => 'hidden_or_unavailable', 'fulfilled' => 'unknown'],
                'unknown'],
            'hidden completion, no fail mark' => [$failed + ['completion_disclosed' => false, 'completion_state' => null],
                'unknown'],
        ];
    }

    /**
     * Same course, same facts: every tile follows from the status of the evidence graph.
     */
    public function test_tiles_follow_the_graph(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student');
        $quiz = $gen->create_module('quiz', ['course' => $course->id, 'name' => 'Failed quiz', 'grade' => 100, 'gradepass' => 50,
            'attempts' => 0, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $gen->create_module('page', ['course' => $course->id, 'name' => 'Locked', 'completion' => COMPLETION_TRACKING_MANUAL,
            'availability' => json_encode(['op' => '&', 'showc' => [true],
                'c' => [['type' => 'completion', 'cm' => (int) $quiz->cmid, 'e' => 1]]])]);
        $gen->create_module('label', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_NONE]);
        \grade_item::fetch(['itemmodule' => 'quiz', 'iteminstance' => $quiz->id, 'courseid' => $course->id])
            ->update_final_grade((int) $student->id, 20);

        $structure = \local_coursectrl\local\evidence\course_structure::load((int) $course->id);
        $graph = (new \local_coursectrl\local\evidence\activity_evidence_graph_service($structure))->build(
            new \local_coursectrl\local\evidence\real_learner_context($structure, (int) $student->id)
        );
        $data = (new recommendation_backend())->fetch((int) $course->id, (int) $student->id)['data'];
        $marks = [];
        foreach ($data['activities'] as $activity) {
            $expected = tile_state::from_status($graph->status($activity['cmid']));
            $actual = tile_state::from_status($activity['status']);
            $this->assertSame($expected, $actual, $activity['name']);
            $marks[] = $actual['mark'];
        }
        $this->assertSame(['retry', '', ''], $marks);
        $html = $this->render($data);
        $this->assertStringContainsString('lt-fill lt-m-retry', $html);
        $this->assertStringContainsString('waits for &quot;Failed quiz&quot;', $html);
        $this->assertSame(3, substr_count($html, 'data-region="block_coursectrllearntip-tile"'));
        $this->assertSame(1, substr_count($html, 'data-open="1"'));
        $this->assertSame(3, substr_count($html, 'data-reachable="1"'));
        $this->assertStringContainsString('Open now (1)', $html);
    }

    /**
     * Details offer the activity only when it can be opened, never a settings form.
     */
    public function test_links(): void {
        global $CFG;
        $this->resetAfterTest();
        $view = $CFG->wwwroot . '/mod/page/view.php?id=5';
        $position = $CFG->wwwroot . '/course/view.php?id=2#module-5';
        $links = ['url' => $view, 'positionurl' => $position];
        $open = $this->render(overview_fixture::overview(['activities' => [overview_fixture::activity($links)]]), null, true);
        $this->assertStringContainsString('href="' . $position . '"', $open);
        $this->assertStringContainsString('Preview', $open);
        $this->assertStringNotContainsString('modedit', $open);
        $details = function (string $html): array {
            preg_match('/data-details="([^"]*)"/', $html, $match);
            return json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
        };
        $this->assertSame($view, $details($open)['view']);
        $locked = $this->render(overview_fixture::overview(['tip' => null, 'activities' => [overview_fixture::activity(
            $links + ['available' => false],
            ['access_state' => 'locked', 'future_access_state' => 'scheduled', 'earliest_known_open_ts' => 1900000000]
        )], 'counts' => ['total' => 1, 'succeeded' => 0, 'open' => 0, 'locked' => 1]]));
        $this->assertSame('', $details($locked)['view']);
        $this->assertSame($position, $details($locked)['position']);
        $this->assertStringContainsString('The next activity is expected to open', $locked);
    }

    /**
     * Texts of the tip: at most two reasons, the deadline as it is, the suggested day beside it.
     */
    public function test_tip_texts(): void {
        $this->resetAfterTest();
        $due = 1900000000;
        $tip = overview_fixture::tip(['modname' => 'quiz', 'deadline' => $due, 'minutes' => 10, 'certain' => false,
            'reasons' => [['code' => 'retry', 'value' => 0, 'label' => ''], ['code' => 'unlocks', 'value' => 2, 'label' => 'Next']],
            'plan' => ['days' => 1, 'date' => '2030-03-15', 'conflict' => 'deadline_on_free_day'],
            'ranking' => [['signal' => 'recovery_possible', 'points' => 2000], ['signal' => 'unlock_impact', 'points' => 102]]]);
        $html = $this->render(overview_fixture::overview(['tip' => $tip, 'alternative' => overview_fixture::tip(['cmid' => 6,
            'name' => 'Other']), 'recent' => ['cmid' => 4, 'name' => 'Before', 'time' => 1],
            'progress' => ['total' => 5, 'done' => 3, 'unknown' => 1],
            'goals' => [['id' => 3, 'name' => 'Proof', 'chosen' => true]],
            'choices' => ['short' => true, 'aside' => 2]]));
        foreach (
            ['Try again', 'Not passed yet, you can try again.', 'Needed for 2 further activities, first &quot;Next&quot;.',
            'Due: ' . userdate($due, get_string('strftimedaydatetime', 'core_langconfig')),
            'The deadline is on a day you keep free. Suggestion: Friday, 15 March 2030', 'Takes at most 10 minutes.',
            'It is not certain', 'is needed for further activities', '1 day before', 'Another possibility:', 'Done: Before',
            '3 of 5 activities, 1 without a published result', 'Suggest all activities again', 'Put aside today: 2',
            '<option value="3" selected>Proof</option>'] as $text
        ) {
            $this->assertStringContainsString($text, $html);
        }
        // Points order the reasons, they are not shown as a score.
        $this->assertStringNotContainsString('2000', $html);
        $this->assertStringNotContainsString('%', strip_tags($html));

        // A reminder that exists replaces the question.
        $html = $this->render(overview_fixture::overview(['tip' => overview_fixture::tip(['deadline' => $due,
            'reminder' => ['status' => 'active', 'time' => $due - DAYSECS]])]));
        $this->assertStringContainsString('Reminder planned', $html);
        $this->assertStringNotContainsString('data-region="block_coursectrllearntip-remind"', $html);
        foreach (recommendation_backend::REASONS as $reason) {
            $html = $this->render(overview_fixture::overview(['tip' => overview_fixture::tip(['reasons' => [['code' => $reason,
                'value' => 1, 'label' => 'X']]])]));
            $this->assertStringContainsString('data-reason="' . $reason . '"', $html);
            $this->assertStringNotContainsString('[[', $html);
        }
    }

    /**
     * Without a tip the text says what is known: empty course, everything done, nothing open.
     */
    public function test_texts_without_a_tip(): void {
        $this->resetAfterTest();
        $counts = fn (int $total, int $succeeded) => ['total' => $total, 'succeeded' => $succeeded, 'open' => 0, 'locked' => 0];
        $empty = $this->render(overview_fixture::overview(['tip' => null, 'activities' => [], 'counts' => $counts(0, 0)]));
        $this->assertStringContainsString(get_string('notip_empty', 'block_coursectrllearntip'), $empty);
        $done = $this->render(overview_fixture::overview(['tip' => null, 'counts' => $counts(1, 1)]));
        $this->assertStringContainsString(get_string('notip_alldone', 'block_coursectrllearntip'), $done);
        $this->assertStringNotContainsString('course completed', strtolower(strip_tags($done)));
        $none = $this->render(overview_fixture::overview(['tip' => null, 'counts' => $counts(1, 0)]));
        $this->assertStringContainsString(get_string('notip_nothingopen', 'block_coursectrllearntip'), $none);
    }

    /**
     * XP line: only complete and permitted data, no line otherwise, no prediction and no effect on the tip.
     */
    public function test_xp_line(): void {
        $this->resetAfterTest();
        $xp = fn (callable $world) => new class ($world) extends xp_status {
            /** @var callable World factory. */
            private $world;

            /**
             * Constructor.
             *
             * @param callable $world World factory.
             */
            public function __construct(callable $world) {
                $this->world = $world;
            }

            /**
             * Fake world.
             *
             * @param int $courseid Course.
             * @return object|null
             */
            protected function get_world(int $courseid): ?object {
                return ($this->world)();
            }
        };
        $data = overview_fixture::overview();
        $without = $this->render($data, $xp(fn () => null));
        $this->assertStringNotContainsString('block_coursectrllearntip-xp"', $without);
        $faulty = $this->render($data, $xp(fn () => throw new \Error('Another version')));
        $this->assertSame(preg_replace('/lt-[a-z]+-\w+/', '', $without), preg_replace('/lt-[a-z]+-\w+/', '', $faulty));
        $cases = [[true, true, 120, true], [false, true, 120, false], [true, false, 120, false], [true, true, 'many', false]];
        foreach ($cases as $case) {
            [$enabled, $access, $points, $shown] = $case;
            $html = $this->render($data, $xp(fn () => new xp_world_fixture($enabled, $access, $points)));
            $this->assertSame($shown, str_contains($html, 'Level 3, 120 points'), json_encode($case));
        }
        $this->assertSame(xp_status::UNKNOWN, (new xp_status())->get_statement(5));
    }

    /**
     * With the real block_xp installed its own objects are read; without it there is no line.
     */
    public function test_xp_with_the_real_plugin(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        if (!\core_component::get_component_directory('block_xp')) {
            $this->assertNull((new xp_status())->get((int) $course->id, (int) $student->id));
            return;
        }
        // The class name is a string because block_xp is optional.
        $di = '\block_xp\di';
        $world = $di::get('course_world_factory')->get_world($course->id);
        $this->assertNull((new xp_status())->get((int) $course->id, (int) $student->id), 'Not switched on in the course');
        $world->get_config()->set('enabled', true);
        $world->get_store()->increase($student->id, 130);
        $values = (new xp_status())->get((int) $course->id, (int) $student->id);
        $this->assertIsArray($values);
        $this->assertSame([130, true], [$values['xp'] ?? null, ($values['level'] ?? 0) >= 2]);
        $world->get_config()->set('enabled', false);
        $this->assertNull((new xp_status())->get((int) $course->id, (int) $student->id));
    }

    /**
     * Large courses: every activity has its tile in the order of the course, one tab stop, bounded size.
     *
     * @dataProvider size_provider
     * @param int $count Activities.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('size_provider')]
    public function test_large_courses(int $count): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $activities = [];
        for ($i = 1; $i <= $count; $i++) {
            $activities[] = overview_fixture::activity(['cmid' => $i, 'name' => 'Activity ' . $i]);
        }
        $start = microtime(true);
        $html = $this->render(overview_fixture::overview(['activities' => $activities,
            'counts' => ['total' => $count] + overview_fixture::overview()['counts']]));
        $ms = (microtime(true) - $start) * 1000;
        preg_match_all('/-tile" data-cmid="(\d+)"/', $html, $match);
        $ids = array_map('intval', $match[1]);
        $this->assertSame(range(1, $count), $ids);
        $this->assertLessThan(2000 * $count + 20000, strlen($html), 'Size per tile');
        fwrite(STDERR, sprintf("\nMEASURE learn tip %d tiles: %.1f ms, %d KB\n", $count, $ms, strlen($html) / 1024));
    }

    /**
     * Sizes of courses.
     *
     * @return array[]
     */
    public static function size_provider(): array {
        return ['100' => [100], '300' => [300], '500' => [500]];
    }
}
