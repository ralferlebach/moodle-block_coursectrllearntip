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
        return [
            'exception' => [new \moodle_exception('error'), recommendation_backend::STATUS_ERROR],
            'newer contract' => [['version' => 2, 'activities' => []], recommendation_backend::STATUS_UNSUPPORTED],
            'no activities' => [['version' => 1], recommendation_backend::STATUS_UNSUPPORTED],
            'not an array' => ['nonsense', recommendation_backend::STATUS_UNSUPPORTED],
        ];
    }
}
