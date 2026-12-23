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
 * A complete, valid answer of the learner service for the tests.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip;

/**
 * Overview with one activity and one tip.
 */
final class overview_fixture {
    /**
     * Learner status (#61) of an open activity with manual completion.
     *
     * @param array $changes Changed fields.
     * @return array
     */
    public static function status(array $changes = []): array {
        return $changes + [
            'cmid' => 5, 'visible_to_user' => true, 'currently_actionable' => 'yes', 'access_state' => 'always_open',
            'future_access_state' => null, 'blocking_reasons' => [], 'earliest_known_open_ts' => null,
            'has_viable_path' => true, 'certainty' => 'certain', 'completion_configured' => true, 'completion_state' => 0,
            'completion_disclosed' => true, 'grade_configured' => false, 'grade_state' => 'not_graded', 'fulfilled' => 'no',
            'is_unmet_prerequisite_for' => [], 'unlock_impact_count' => 0, 'recommended_unblock_cmid' => null,
            'recovery_state' => 'not_needed', 'remaining_attempts' => null, 'grade_improvable' => null,
            'completion_can_still_be_met' => true,
        ];
    }

    /**
     * Activity of the matrix.
     *
     * @param array $changes Changed fields.
     * @param array $status Changed fields of the status.
     * @return array
     */
    public static function activity(array $changes = [], array $status = []): array {
        return $changes + [
            'cmid' => 5, 'name' => 'Intro', 'modname' => 'page', 'url' => '', 'positionurl' => '', 'sectionnum' => 0,
            'sectionname' => 'General', 'available' => true, 'opens_later' => false, 'completion' => 'incomplete',
            'grade' => 'none', 'outcome' => 'open', 'deadline' => null, 'still_reachable' => true, 'still_open' => true,
            'status' => self::status($status),
        ];
    }

    /**
     * Recommendation.
     *
     * @param array $changes Changed fields.
     * @return array
     */
    public static function tip(array $changes = []): array {
        return $changes + [
            'cmid' => 5, 'name' => 'Intro', 'modname' => 'page', 'url' => '', 'positionurl' => '', 'reason' => 'next_in_course',
            'reasons' => [['code' => 'next_in_course', 'value' => 0, 'label' => '']], 'deadline' => null, 'unlocks' => 0,
            'minutes' => null, 'certain' => true, 'aside' => false, 'plan' => null, 'ranking' => [], 'reminder' => null,
        ];
    }

    /**
     * Whole answer.
     *
     * @param array $changes Changed fields.
     * @return array
     */
    public static function overview(array $changes = []): array {
        return $changes + [
            'version' => 2, 'courseid' => 2, 'timegenerated' => 1700000000, 'coursecompletion' => 'untracked',
            'tip' => self::tip(), 'alternative' => null, 'activities' => [self::activity()],
            'counts' => ['total' => 1, 'succeeded' => 0, 'open' => 1, 'locked' => 0],
            'progress' => ['total' => 0, 'done' => 0, 'unknown' => 0], 'recent' => null, 'goals' => [], 'leads' => [24, 3],
            'choices' => ['short' => false, 'aside' => 0],
        ];
    }
}
