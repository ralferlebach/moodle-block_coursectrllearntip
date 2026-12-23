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
 * The part of a block_xp world that Learn Tip reads.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip;

/**
 * World, configuration, permissions, store, state and level in one object.
 */
final class xp_world_fixture {
    /** @var bool Points enabled in the course. */
    private bool $enabled;

    /** @var bool Learner may see the points. */
    private bool $access;

    /** @var mixed Points. */
    private $points;

    /**
     * Constructor.
     *
     * @param bool $enabled Points enabled.
     * @param bool $access Learner may see them.
     * @param mixed $points Points.
     */
    public function __construct(bool $enabled, bool $access, $points) {
        $this->enabled = $enabled;
        $this->access = $access;
        $this->points = $points;
    }

    /**
     * Every getter of the chain returns this object or a value.
     *
     * @param string $name Method.
     * @param array $arguments Arguments.
     * @return mixed
     */
    public function __call(string $name, array $arguments) {
        return match ($name) {
            'get' => $this->enabled,
            'can_access' => $this->access,
            'get_xp' => $this->points,
            'get_xp_in_level' => 20,
            'get_total_xp_in_level' => 60,
            default => $this,
        };
    }

    /**
     * World and state have a method of this name: the state's level number.
     *
     * @return object|int
     */
    public function get_level() {
        return new class {
            /**
             * Level number.
             *
             * @return int
             */
            public function get_level(): int {
                return 3;
            }
        };
    }
}
