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

namespace block_coursectrllearntip\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\block_coursectrllearntip\local\recommendation_backend::class)]
/**
 * Detection of the local_coursectrl learner service.
 *
 * @package    block_coursectrllearntip
 * @category   test
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_coursectrllearntip\local\recommendation_backend
 */
final class recommendation_backend_test extends \advanced_testcase {
    /**
     * Available with the learner service of local_coursectrl; missing without its registration.
     */
    public function test_status(): void {
        global $DB;
        $this->resetAfterTest();
        $backend = new recommendation_backend();
        $this->assertSame(recommendation_backend::STATUS_AVAILABLE, $backend->get_status());

        $DB->delete_records('external_functions', ['name' => recommendation_backend::FUNCTION_NAME]);
        $this->assertSame(recommendation_backend::STATUS_MISSING, $backend->get_status());
    }

    /**
     * A function of the same name from another component does not count.
     */
    public function test_foreign_component_is_ignored(): void {
        global $DB;
        $this->resetAfterTest();
        $DB->delete_records('external_functions', ['name' => recommendation_backend::FUNCTION_NAME]);
        $DB->insert_record('external_functions', (object) [
            'name' => recommendation_backend::FUNCTION_NAME,
            'classname' => 'x',
            'methodname' => 'execute',
            'classpath' => '',
            'component' => 'local_other',
            'capabilities' => '',
            'services' => '',
        ]);
        $this->assertSame(recommendation_backend::STATUS_MISSING, (new recommendation_backend())->get_status());
    }

    /**
     * A student gets real data; without the capability nothing is fetched.
     */
    public function test_fetch_real_data_and_permission(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student');
        $page = $gen->create_module('page', ['course' => $course->id, 'name' => 'Read me',
            'completion' => COMPLETION_TRACKING_MANUAL]);

        $result = (new recommendation_backend())->fetch((int) $course->id, (int) $student->id);
        $this->assertSame(recommendation_backend::STATUS_AVAILABLE, $result['status']);
        $this->assertSame((int) $page->cmid, $result['data']['tip']['cmid']);

        $role = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability(
            'local/coursectrl:viewownrecommendations',
            CAP_PROHIBIT,
            $role,
            \context_course::instance((int) $course->id)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $denied = (new recommendation_backend())->fetch((int) $course->id, (int) $student->id);
        $this->assertSame(recommendation_backend::STATUS_NOT_PERMITTED, $denied['status']);
        $this->assertNull($denied['data']);
    }

    /**
     * A failing service or an unknown contract version never yields an empty "available" block.
     *
     * @dataProvider broken_service_provider
     * @param mixed  $answer   What the service returns (a Throwable is thrown).
     * @param string $expected Expected status.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_service_provider')]
    public function test_broken_service_falls_back($answer, string $expected): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $backend = new class ($answer) extends recommendation_backend {
            /** @var mixed */
            private $answer;

            /**
             * Constructor.
             *
             * @param mixed $answer Answer.
             */
            public function __construct($answer) {
                $this->answer = $answer;
            }

            /**
             * Fake service.
             *
             * @return object
             */
            protected function create_service(): object {
                $answer = $this->answer;
                return new class ($answer) {
                    /** @var mixed */
                    private $answer;

                    /**
                     * Constructor.
                     *
                     * @param mixed $answer Answer.
                     */
                    public function __construct($answer) {
                        $this->answer = $answer;
                    }

                    /**
                     * Return or throw the answer.
                     *
                     * @param int $courseid Course.
                     * @param int $userid User.
                     * @return mixed
                     */
                    public function get_overview(int $courseid, int $userid) {
                        if ($this->answer instanceof \Throwable) {
                            throw $this->answer;
                        }
                        return $this->answer;
                    }
                };
            }
        };
        $result = $backend->fetch((int) $course->id, (int) $student->id);
        $this->assertDebuggingCalledCount($expected === recommendation_backend::STATUS_ERROR ? 1 : 0);
        $this->assertSame($expected, $result['status']);
        $this->assertNull($result['data']);
    }

    /**
     * Broken answers.
     *
     * @return array
     */
    public static function broken_service_provider(): array {
        $error = recommendation_backend::STATUS_ERROR;
        $unsupported = recommendation_backend::STATUS_UNSUPPORTED;
        $valid = self::valid_overview();
        $broken = function (callable $change) use ($valid): array {
            $data = $valid;
            $change($data);
            return $data;
        };
        return [
            'exception' => [new \moodle_exception('error'), $error],
            'php error' => [new \TypeError('bad'), $error],
            'newer contract' => [['version' => 2, 'activities' => []], $unsupported],
            'version as string' => [$broken(function (&$d) {
                $d['version'] = '1';
            }), $unsupported],
            'not an array' => ['nonsense', $unsupported],
            'no activities' => [['version' => 1], $error],
            'activities not a list' => [$broken(function (&$d) {
                $d['activities'] = ['a' => $d['activities'][0]];
            }), $error],
            'activity is a string' => [$broken(function (&$d) {
                $d['activities'][0] = 'x';
            }), $error],
            'activity cmid as string' => [$broken(function (&$d) {
                $d['activities'][0]['cmid'] = '5';
            }), $error],
            'activity without name' => [$broken(function (&$d) {
                unset($d['activities'][0]['name']);
            }), $error],
            'activity available as int' => [$broken(function (&$d) {
                $d['activities'][0]['available'] = 1;
            }), $error],
            'activity unknown completion' => [$broken(function (&$d) {
                $d['activities'][0]['completion'] = 'done';
            }), $error],
            'activity unknown grade' => [$broken(function (&$d) {
                $d['activities'][0]['grade'] = 'A+';
            }), $error],
            'activity unknown outcome' => [$broken(function (&$d) {
                $d['activities'][0]['outcome'] = 'won';
            }), $error],
            'activity script url' => [$broken(function (&$d) {
                $d['activities'][0]['url'] = 'javascript:alert(1)';
            }), $error],
            'activity foreign url' => [$broken(function (&$d) {
                $d['activities'][0]['url'] = 'https://evil.example.com/mod/page/view.php?id=5';
            }), $error],
            'tip unknown reason' => [$broken(function (&$d) {
                $d['tip']['reason'] = 'because';
            }), $error],
            'tip deadline as string' => [$broken(function (&$d) {
                $d['tip']['deadline'] = 'tomorrow';
            }), $error],
            'tip negative unlocks' => [$broken(function (&$d) {
                $d['tip']['unlocks'] = -1;
            }), $error],
            'tip not an object' => [$broken(function (&$d) {
                $d['tip'] = 'x';
            }), $error],
            'alternative without tip' => [$broken(function (&$d) {
                $d['alternative'] = $d['tip'];
                $d['tip'] = null;
            }), $error],
            'tip missing' => [$broken(function (&$d) {
                unset($d['tip']);
            }), $error],
            'counts missing' => [$broken(function (&$d) {
                unset($d['counts']);
            }), $error],
            'counts total as string' => [$broken(function (&$d) {
                $d['counts']['total'] = '1';
            }), $error],
            'counts total mismatch' => [$broken(function (&$d) {
                $d['counts']['total'] = 2;
            }), $error],
            'counts succeeded above total' => [$broken(function (&$d) {
                $d['counts']['succeeded'] = 2;
            }), $error],
        ];
    }

    /**
     * A complete, valid version 1 overview with one activity and one tip.
     *
     * @return array
     */
    private static function valid_overview(): array {
        return [
            'version' => 1,
            'courseid' => 2,
            'timegenerated' => 1700000000,
            'tip' => ['cmid' => 5, 'name' => 'Intro', 'url' => '', 'reason' => 'due_soon',
                'deadline' => 1700086400, 'unlocks' => 0],
            'alternative' => null,
            'activities' => [[
                'cmid' => 5, 'name' => 'Intro', 'modname' => 'page', 'url' => '', 'sectionnum' => 0,
                'available' => true, 'opens_later' => false, 'completion' => 'incomplete',
                'grade' => 'none', 'outcome' => 'open', 'deadline' => 1700086400,
            ]],
            'counts' => ['total' => 1, 'succeeded' => 0, 'open' => 1, 'locked' => 0],
        ];
    }

    /**
     * The validator accepts a complete answer, site links and empty links.
     */
    public function test_validate_accepts_valid_overview(): void {
        global $CFG;
        $data = self::valid_overview();
        $this->assertNull(recommendation_backend::validate_overview($data));

        $data['activities'][0]['url'] = $CFG->wwwroot . '/mod/page/view.php?id=5';
        $data['tip']['url'] = $CFG->wwwroot . '/mod/page/view.php?id=5';
        $data['alternative'] = $data['tip'];
        $data['alternative']['reason'] = 'unlocks';
        $data['alternative']['deadline'] = null;
        $data['alternative']['unlocks'] = 3;
        $this->assertNull(recommendation_backend::validate_overview($data));

        $data['tip'] = null;
        $data['alternative'] = null;
        $data['activities'] = [];
        $data['counts'] = ['total' => 0, 'succeeded' => 0, 'open' => 0, 'locked' => 0];
        $this->assertNull(recommendation_backend::validate_overview($data));
    }

    /**
     * The real learner service of local_coursectrl satisfies the strict contract.
     */
    public function test_real_service_answer_is_valid(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student');
        $gen->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $gen->create_module('assign', ['course' => $course->id, 'duedate' => time() + DAYSECS]);
        $gen->create_module('label', ['course' => $course->id]);

        $class = recommendation_backend::SERVICE_CLASS;
        $data = (new $class())->get_overview((int) $course->id, (int) $student->id);
        $this->assertNull(recommendation_backend::validate_overview($data));
    }

    /**
     * Error logs carry the error class and code, never the message with learner data (AK2).
     */
    public function test_error_log_has_no_raw_data(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $backend = new class extends recommendation_backend {
            /**
             * Service that fails with personal data in the message.
             *
             * @return object
             */
            protected function create_service(): object {
                return new class {
                    /**
                     * Fail.
                     *
                     * @param int $courseid Course.
                     * @param int $userid User.
                     * @return array Never returns.
                     */
                    public function get_overview(int $courseid, int $userid): array {
                        throw new \moodle_exception('generalexceptionmessage', 'error', '', 'grade 42 of jane.doe@example.com');
                    }
                };
            }
        };

        $result = $backend->fetch((int) $course->id, (int) $student->id);

        $this->assertSame(recommendation_backend::STATUS_ERROR, $result['status']);
        $messages = $this->getDebuggingMessages();
        $this->resetDebugging();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('generalexceptionmessage', $messages[0]->message);
        $this->assertStringNotContainsString('jane.doe', $messages[0]->message);
    }
}
