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
 * How an activity looks in the matrix (Learn Tip #8).
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip\local;

/**
 * A pure function from the learner status of local_coursectrl to the parts of a tile. It
 * renders decisions that are already made and evaluates nothing itself.
 *
 *  - outline: completion is configured (its result does not change the outline);
 *  - fill: the activity is graded (its result does not change the fill);
 *  - access: colour of the fill, or of the stripe of an unfilled tile;
 *  - mark: tick, exclamation mark and others; every mark also has a text.
 */
final class tile_state {
    /** @var string Everything that is configured is reached. */
    public const MARK_DONE = 'done';

    /** @var string Not passed, another attempt is possible now. */
    public const MARK_RETRY = 'retry';

    /** @var string Not passed, another attempt is possible later. */
    public const MARK_LATER = 'later';

    /** @var string Not passed, a teacher has to allow another attempt. */
    public const MARK_TEACHER = 'teacher';

    /** @var string Not passed, and nothing can change that. */
    public const MARK_FINAL = 'final';

    /** @var string Not passed; whether it can be repeated is not known. */
    public const MARK_FAILED = 'failed';

    /** @var string Completed, the grade is still to come. */
    public const MARK_WAITING = 'waiting';

    /** @var string One of completion and pass grade is reached. */
    public const MARK_PARTIAL = 'partial';

    /** @var string The result is not published or not known. */
    public const MARK_UNKNOWN = 'unknown';

    /** @var string[] Symbols of the marks. */
    public const SYMBOLS = [self::MARK_DONE => '✓', self::MARK_RETRY => '!', self::MARK_LATER => '!', self::MARK_TEACHER => '!',
        self::MARK_FINAL => '×', self::MARK_FAILED => '!', self::MARK_WAITING => '…', self::MARK_PARTIAL => '½',
        self::MARK_UNKNOWN => '?'];

    /**
     * Parts of a tile.
     *
     * @param array $status Learner status (#61).
     * @return array outline (bool), fill (bool), access (open | conditional | locked | expired | unknown),
     *               mark (MARK_* or ''), symbol
     */
    public static function from_status(array $status): array {
        $access = ['always_open' => 'open', 'conditional_open_now' => 'conditional'][$status['access_state']]
            ?? $status['access_state'];
        $mark = self::mark($status);
        return [
            'outline' => $status['completion_configured'],
            'fill' => $status['grade_configured'],
            'access' => $access,
            'mark' => $mark,
            'symbol' => self::SYMBOLS[$mark] ?? '',
        ];
    }

    /**
     * Mark of a tile. A result that is not disclosed never leads to a pass or fail mark.
     *
     * @param array $status Learner status.
     * @return string
     */
    private static function mark(array $status): string {
        if ($status['fulfilled'] === 'yes') {
            return self::MARK_DONE;
        }
        if ($status['fulfilled'] === 'unknown' || !$status['completion_disclosed']) {
            return self::MARK_UNKNOWN;
        }
        $failed = $status['grade_state'] === 'received_failed' || ($status['completion_state'] ?? null) === 3;
        if ($failed) {
            return [
                'can_improve_now' => self::MARK_RETRY,
                'can_improve_later' => self::MARK_LATER,
                'teacher_dependent' => self::MARK_TEACHER,
                'cannot_improve_final' => self::MARK_FINAL,
            ][$status['recovery_state']] ?? self::MARK_FAILED;
        }
        if ($status['fulfilled'] === 'partial') {
            return $status['grade_state'] === 'pending' ? self::MARK_WAITING : self::MARK_PARTIAL;
        }
        return '';
    }
}
