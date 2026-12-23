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
 * Optional line about experience points of Level Up XP (Learn Tip #4).
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip\local;

/**
 * Reads the learner's own points and level from block_xp, if it is installed and visible to the
 * learner. Only the objects block_xp uses for its own displays are read; no tables. Learn Tip never awards
 * points and never uses them for the order of its tips.
 *
 * Statements about the points of an activity:
 *
 *  - EXPECTED_EXACT needs an interface that evaluates rule, order, scope, limits and cheat guard for
 *    one action. block_xp offers none, so it is never stated.
 *  - AWARDED_CONFIRMED needs a record that links points to this activity and action. Comparing two totals
 *    is no such record, so it is never stated from a difference.
 *  - Everything else is UNKNOWN, and nothing is shown.
 */
class xp_status {
    /** @var string Points are possible, without a number. */
    public const POSSIBLE = 'xp_possible';

    /** @var string The exact number is certain in advance. */
    public const EXPECTED_EXACT = 'xp_expected_exact';

    /** @var string Points were awarded for this action. */
    public const AWARDED_CONFIRMED = 'xp_awarded_confirmed';

    /** @var string No statement. */
    public const UNKNOWN = 'xp_unknown';

    /**
     * Own points and level.
     *
     * @param int $courseid Course; with site-wide points block_xp itself returns the site's record.
     * @param int $userid Learner.
     * @return array|null xp, level, inlevel, needed; null when there is nothing reliable to show.
     */
    public function get(int $courseid, int $userid): ?array {
        try {
            $world = $this->get_world($courseid);
            if ($world === null || !$world->get_config()->get('enabled')) {
                return null;
            }
            if (!$world->get_access_permissions()->can_access($userid)) {
                return null;
            }
            $state = $world->get_store()->get_state($userid);
            $values = [
                'xp' => $state->get_xp(),
                'level' => $state->get_level()->get_level(),
                'inlevel' => $state->get_xp_in_level(),
                'needed' => $state->get_total_xp_in_level(),
            ];
        } catch (\Throwable $e) {
            // Another version of block_xp: the tip works without this line.
            return null;
        }
        foreach ($values as $value) {
            if (!is_numeric($value) || $value < 0) {
                return null;
            }
        }
        return array_map('intval', $values);
    }

    /**
     * What can be said about the points for an activity.
     *
     * @param int $cmid Activity.
     * @return string UNKNOWN, see the class description.
     */
    public function get_statement(int $cmid): string {
        return self::UNKNOWN;
    }

    /**
     * The course as block_xp sees it.
     *
     * @param int $courseid Course.
     * @return object|null Null without block_xp.
     */
    protected function get_world(int $courseid): ?object {
        if (!\core_component::get_component_directory('block_xp') || !class_exists('\block_xp\di')) {
            return null;
        }
        return \block_xp\di::get('course_world_factory')->get_world($courseid);
    }
}
