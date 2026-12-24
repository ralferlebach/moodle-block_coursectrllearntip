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

/**
 * Consumer of the learner service of local_coursectrl (Local #61, Learn Tip #2).
 *
 * Learn Tip never builds its own availability engine. It asks local_coursectrl's learner
 * service for the current user's own data and shows it only when a real, version-compatible
 * answer arrived. A registered function alone is not enough: missing classes, an old or
 * newer contract, a missing capability or an exception all lead to an honest fallback
 * instead of an empty block.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class recommendation_backend {
    /** @var string Name of the external function Learn Tip consumes. */
    public const FUNCTION_NAME = 'local_coursectrl_get_my_recommendations';

    /** @var string Class of the learner service. */
    public const SERVICE_CLASS = '\\local_coursectrl\\local\\learner\\learner_service';

    /** @var int Contract version Learn Tip understands. */
    public const SUPPORTED_VERSION = 2;

    /** @var string The service is registered. */
    public const STATUS_AVAILABLE = 'available';

    /** @var string local_coursectrl is installed, but without the learner service. */
    public const STATUS_MISSING = 'missing';

    /** @var string local_coursectrl is not installed, or its contract is not supported. */
    public const STATUS_UNSUPPORTED = 'unsupported';

    /** @var string The user may not read learner recommendations in this course. */
    public const STATUS_NOT_PERMITTED = 'not_permitted';

    /** @var string The service failed for this request. */
    public const STATUS_ERROR = 'error';

    /** @var string[] Reasons a recommendation may give (one language string each). */
    public const REASONS = ['criterion', 'due_soon', 'goal', 'learning_need', 'milestone', 'next_in_course', 'retry',
        'short_step', 'unlocks'];

    /** @var array[] Values of the learner status (#61) the block relies on. */
    public const STATUS_VALUES = [
        'currently_actionable' => ['yes', 'no', 'unknown'],
        'access_state' => ['always_open', 'conditional_open_now', 'locked', 'expired', 'unknown'],
        'grade_state' => ['not_graded', 'pending', 'received_passed', 'received_failed', 'received_unknown_pass_status',
            'hidden_or_unavailable'],
        'fulfilled' => ['yes', 'no', 'partial', 'unknown', 'not_applicable'],
        'recovery_state' => ['not_needed', 'can_improve_now', 'can_improve_later', 'teacher_dependent',
            'cannot_improve_final', 'unknown'],
    ];

    /** @var string[] Completion states of a matrix tile. */
    public const COMPLETION_STATES = ['none', 'incomplete', 'complete', 'complete_pass', 'complete_fail', 'unknown'];

    /** @var string[] Grade states of a matrix tile. */
    public const GRADE_STATES = ['none', 'pending', 'passed', 'failed', 'graded', 'hidden'];

    /** @var string[] Outcomes of an activity. */
    public const OUTCOMES = ['succeeded', 'failed_recoverable', 'failed_final', 'pass_unknown', 'open'];

    /**
     * Status of the learner service on this site.
     *
     * @return string One of STATUS_AVAILABLE, STATUS_MISSING, STATUS_UNSUPPORTED.
     */
    public function get_status(): string {
        global $DB;
        if (!\core_component::get_component_directory('local_coursectrl')) {
            return self::STATUS_UNSUPPORTED;
        }
        $registered = $DB->record_exists('external_functions', [
            'name' => self::FUNCTION_NAME,
            'component' => 'local_coursectrl',
        ]);
        if (!$registered || !class_exists(self::SERVICE_CLASS)) {
            return self::STATUS_MISSING;
        }
        $class = self::SERVICE_CLASS;
        return (int) $class::API_VERSION === self::SUPPORTED_VERSION ? self::STATUS_AVAILABLE : self::STATUS_UNSUPPORTED;
    }

    /**
     * Fetch the current user's overview.
     *
     * @param int $courseid Course id.
     * @param int $userid   User id (the current user).
     * @return array{status: string, data: ?array}
     */
    public function fetch(int $courseid, int $userid): array {
        $status = $this->get_status();
        if ($status !== self::STATUS_AVAILABLE) {
            return ['status' => $status, 'data' => null];
        }
        $context = \context_course::instance($courseid);
        if (!has_capability('local/coursectrl:viewownrecommendations', $context, $userid)) {
            return ['status' => self::STATUS_NOT_PERMITTED, 'data' => null];
        }
        try {
            $data = self::behat_fault($this->create_service()->get_overview($courseid, $userid));
        } catch (\Throwable $e) {
            // Class and error code only: the message may carry learner data (Learn Tip #12, AK2).
            $code = $e instanceof \moodle_exception ? ' (' . $e->errorcode . ')' : '';
            self::report('Learn Tip: learner service failed: ' . get_class($e) . $code);
            return ['status' => self::STATUS_ERROR, 'data' => null];
        }
        if (!is_array($data) || ($data['version'] ?? null) !== self::SUPPORTED_VERSION) {
            return ['status' => self::STATUS_UNSUPPORTED, 'data' => null];
        }
        $problem = self::validate_overview($data);
        if ($problem !== null) {
            // An answer of the right version that breaks the contract is a service fault, not an old plugin.
            self::report('Learn Tip: learner service returned a malformed answer: ' . $problem);
            return ['status' => self::STATUS_ERROR, 'data' => null];
        }
        return ['status' => self::STATUS_AVAILABLE, 'data' => $data];
    }

    /**
     * Diagnose a service fault for developers.
     *
     * Not reported while a Behat scenario injects a fault: Behat fails every page that shows a
     * debugging message, and the diagnosis itself is covered by PHPUnit.
     *
     * @param string $message Message without learner data.
     */
    private static function report(string $message): void {
        if (defined('BEHAT_SITE_RUNNING') && get_config('block_coursectrllearntip', 'behat_fault')) {
            return;
        }
        debugging($message, DEBUG_DEVELOPER);
    }

    /**
     * Fault injection for the Behat smoke test of the fallback (Learn Tip #12, DoD2).
     *
     * Only on a Behat test site, where the scenario sets the config value behat_fault;
     * never on a production site.
     *
     * @param mixed $data Answer of the learner service.
     * @return mixed The answer, or a broken one.
     */
    private static function behat_fault($data) {
        if (!defined('BEHAT_SITE_RUNNING')) {
            return $data;
        }
        $fault = get_config('block_coursectrllearntip', 'behat_fault');
        if ($fault === 'exception') {
            throw new \coding_exception('Fault injected by Behat');
        }
        if ($fault === 'malformed' && is_array($data)) {
            unset($data['counts'], $data['tip']);
            $data['activities'] = [['cmid' => 'x']];
        }
        return $data;
    }

    /**
     * Check an overview against the contract, field by field (Learn Tip #12).
     *
     * Only an answer that passes completely is shown; the block never renders a partial
     * or malformed answer as if it were real data.
     *
     * @param array $data Overview returned by the learner service.
     * @return string|null Path and reason of the first violation, or null when valid.
     */
    public static function validate_overview(array $data): ?string {
        foreach (['tip', 'alternative', 'activities', 'counts', 'progress', 'recent', 'goals', 'leads', 'choices'] as $key) {
            if (!array_key_exists($key, $data)) {
                return $key . ': missing';
            }
        }
        foreach (['tip', 'alternative'] as $key) {
            if ($data[$key] !== null) {
                $problem = is_array($data[$key]) ? self::validate_tip($data[$key]) : 'not an object';
                if ($problem !== null) {
                    return $key . '.' . $problem;
                }
            }
        }
        if ($data['tip'] === null && $data['alternative'] !== null) {
            return 'alternative: present without a tip';
        }
        if (!is_array($data['activities']) || !array_is_list($data['activities'])) {
            return 'activities: not a list';
        }
        foreach ($data['activities'] as $index => $activity) {
            $problem = is_array($activity) ? self::validate_activity($activity) : 'not an object';
            if ($problem !== null) {
                return 'activities[' . $index . '].' . $problem;
            }
        }
        $counts = $data['counts'];
        if (!is_array($counts)) {
            return 'counts: not an object';
        }
        foreach (['total', 'succeeded', 'open', 'locked'] as $key) {
            if (!is_int($counts[$key] ?? null) || $counts[$key] < 0) {
                return 'counts.' . $key . ': not a non-negative integer';
            }
        }
        if ($counts['total'] !== count($data['activities'])) {
            return 'counts.total: does not match the activities';
        }
        foreach (['succeeded', 'open', 'locked'] as $key) {
            if ($counts[$key] > $counts['total']) {
                return 'counts.' . $key . ': larger than the total';
            }
        }
        foreach (['total', 'done', 'unknown'] as $key) {
            if (!is_int($data['progress'][$key] ?? null) || $data['progress'][$key] < 0) {
                return 'progress.' . $key . ': not a non-negative integer';
            }
        }
        if ($data['recent'] !== null && !is_string($data['recent']['name'] ?? null)) {
            return 'recent.name: not a string';
        }
        if ($data['recent'] !== null && (!is_int($data['recent']['cmid'] ?? null) || !is_int($data['recent']['time'] ?? null))) {
            return 'recent: cmid or time is not an integer';
        }
        foreach (is_array($data['goals']) ? $data['goals'] : [null] as $goal) {
            if (!is_int($goal['id'] ?? null) || !is_string($goal['name'] ?? null) || !is_bool($goal['chosen'] ?? null)) {
                return 'goals: malformed entry';
            }
        }
        foreach (is_array($data['leads']) ? $data['leads'] : [null] as $lead) {
            if (!is_int($lead) || $lead <= 0) {
                return 'leads: not a positive integer';
            }
        }
        if (!is_bool($data['choices']['short'] ?? null) || !is_int($data['choices']['aside'] ?? null)) {
            return 'choices: malformed';
        }
        return null;
    }

    /**
     * Check one recommendation.
     *
     * @param array $tip Recommendation.
     * @return string|null Field and reason of the first violation, or null when valid.
     */
    private static function validate_tip(array $tip): ?string {
        $problem = self::validate_common($tip);
        if ($problem !== null) {
            return $problem;
        }
        $reasons = $tip['reasons'] ?? null;
        if (!is_array($reasons) || !$reasons || count($reasons) > 2) {
            return 'reasons: not one or two';
        }
        foreach ($reasons as $reason) {
            if (!in_array($reason['code'] ?? null, self::REASONS, true)) {
                return 'reasons.code: unknown value';
            }
            if (!is_int($reason['value'] ?? null) || !is_string($reason['label'] ?? null)) {
                return 'reasons: malformed entry';
            }
        }
        foreach (['minutes', 'plan', 'reminder', 'ranking', 'certain', 'aside', 'modname'] as $key) {
            if (!array_key_exists($key, $tip)) {
                return $key . ': missing';
            }
        }
        if (!array_key_exists('deadline', $tip) || ($tip['deadline'] !== null && !is_int($tip['deadline']))) {
            return 'deadline: not an integer or null';
        }
        if (!is_int($tip['unlocks'] ?? null) || $tip['unlocks'] < 0) {
            return 'unlocks: not a non-negative integer';
        }
        return null;
    }

    /**
     * Check one activity of the matrix.
     *
     * @param array $activity Activity.
     * @return string|null Field and reason of the first violation, or null when valid.
     */
    private static function validate_activity(array $activity): ?string {
        $problem = self::validate_common($activity);
        if ($problem !== null) {
            return $problem;
        }
        foreach (['available', 'opens_later'] as $key) {
            if (!is_bool($activity[$key] ?? null)) {
                return $key . ': not a boolean';
            }
        }
        $enums = ['completion' => self::COMPLETION_STATES, 'grade' => self::GRADE_STATES, 'outcome' => self::OUTCOMES];
        foreach ($enums as $key => $allowed) {
            if (!in_array($activity[$key] ?? null, $allowed, true)) {
                return $key . ': unknown value';
            }
        }
        foreach (['still_reachable', 'still_open'] as $key) {
            if (!is_bool($activity[$key] ?? null)) {
                return $key . ': not a boolean';
            }
        }
        if (!is_string($activity['sectionname'] ?? null) || !is_int($activity['sectionnum'] ?? null)) {
            return 'section: malformed';
        }
        $status = $activity['status'] ?? null;
        foreach (self::STATUS_VALUES as $key => $allowed) {
            if (!in_array($status[$key] ?? null, $allowed, true)) {
                return 'status.' . $key . ': unknown value';
            }
        }
        foreach (['completion_configured', 'grade_configured', 'completion_disclosed'] as $key) {
            if (!is_bool($status[$key] ?? null)) {
                return 'status.' . $key . ': not a boolean';
            }
        }
        if (!is_array($status['blocking_reasons'] ?? null) || !is_int($status['unlock_impact_count'] ?? null)) {
            return 'status: malformed';
        }
        return null;
    }

    /**
     * Check the fields shared by recommendations and activities.
     *
     * The URL must point into this site: it is used as a link target in the block.
     *
     * @param array $item Recommendation or activity.
     * @return string|null Field and reason of the first violation, or null when valid.
     */
    private static function validate_common(array $item): ?string {
        if (!is_int($item['cmid'] ?? null) || $item['cmid'] <= 0) {
            return 'cmid: not a positive integer';
        }
        if (!is_string($item['name'] ?? null) || trim($item['name']) === '') {
            return 'name: not a non-empty string';
        }
        $url = $item['url'] ?? null;
        if (!is_string($url)) {
            return 'url: not a string';
        }
        if ($url !== '' && clean_param($url, PARAM_LOCALURL) !== $url) {
            return 'url: not a link into this site';
        }
        $position = $item['positionurl'] ?? null;
        if (!is_string($position) || ($position !== '' && clean_param($position, PARAM_LOCALURL) !== $position)) {
            return 'positionurl: not a link into this site';
        }
        return null;
    }

    /**
     * The learner service instance (overridable in tests).
     *
     * @return object Service with get_overview(int $courseid, int $userid): array.
     */
    protected function create_service(): object {
        $class = self::SERVICE_CLASS;
        return new $class();
    }
}
