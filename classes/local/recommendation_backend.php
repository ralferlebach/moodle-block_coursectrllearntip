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
    public const SUPPORTED_VERSION = 1;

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
            $data = $this->create_service()->get_overview($courseid, $userid);
        } catch (\Throwable $e) {
            debugging('Learn Tip: learner service failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return ['status' => self::STATUS_ERROR, 'data' => null];
        }
        if (!is_array($data) || (int) ($data['version'] ?? 0) !== self::SUPPORTED_VERSION || !isset($data['activities'])) {
            return ['status' => self::STATUS_UNSUPPORTED, 'data' => null];
        }
        return ['status' => self::STATUS_AVAILABLE, 'data' => $data];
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
