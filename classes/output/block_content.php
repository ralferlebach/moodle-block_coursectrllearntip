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

namespace block_coursectrllearntip\output;

use block_coursectrllearntip\local\recommendation_backend;
use renderable;
use renderer_base;
use templatable;

/**
 * Content of the Learn Tip block.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_content implements renderable, templatable {
    /** @var recommendation_backend Backend. */
    private recommendation_backend $backend;

    /** @var int Course id. */
    private int $courseid;

    /** @var int Viewing user. */
    private int $userid;

    /** @var bool Whether the viewer may open CourseCtrl Hub. */
    private bool $canopenhub;

    /**
     * Constructor.
     *
     * @param recommendation_backend $backend Backend.
     * @param int $courseid Course id.
     * @param bool $canopenhub Whether the viewer may open CourseCtrl Hub.
     * @param int $userid Viewing user (default: current user).
     */
    public function __construct(recommendation_backend $backend, int $courseid, bool $canopenhub, int $userid = 0) {
        global $USER;
        $this->backend = $backend;
        $this->courseid = $courseid;
        $this->canopenhub = $canopenhub;
        $this->userid = $userid ?: (int) $USER->id;
    }

    /**
     * Template context.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $result = $this->backend->fetch($this->courseid, $this->userid);
        $status = $result['status'];
        $context = [
            'status' => $status,
            'available' => $status === recommendation_backend::STATUS_AVAILABLE,
            'showhub' => $this->canopenhub && $status !== recommendation_backend::STATUS_UNSUPPORTED,
            'huburl' => (new \moodle_url('/local/coursectrl/index.php', ['courseid' => $this->courseid]))->out(false),
        ];
        // The renderer reads the answer's keys directly, so it only accepts a checked answer
        // (Learn Tip #12, AK2); the backend validates already, this keeps the renderer safe on its own.
        if (
            $status === recommendation_backend::STATUS_AVAILABLE
                && (!is_array($result['data']) || recommendation_backend::validate_overview($result['data']) !== null)
        ) {
            $status = recommendation_backend::STATUS_ERROR;
            $context['status'] = $status;
            $context['available'] = false;
        }
        if ($status !== recommendation_backend::STATUS_AVAILABLE) {
            $context['message'] = get_string('message_' . $status, 'block_coursectrllearntip');
            $context['detail'] = get_string('detail_' . $status, 'block_coursectrllearntip');
            return $context;
        }
        $data = $result['data'];
        $context['tip'] = $data['tip'] !== null ? $this->tip($data['tip']) : null;
        $context['hastip'] = $data['tip'] !== null;
        $context['alternative'] = $data['alternative'] !== null ? $this->tip($data['alternative']) : null;
        $context['hasalternative'] = $data['alternative'] !== null;
        $context['tiles'] = array_map([$this, 'tile'], $data['activities']);
        $context['hastiles'] = !empty($data['activities']);
        $context['summary'] = get_string('summary', 'block_coursectrllearntip', (object) $data['counts']);
        $context['notip'] = get_string($data['counts']['total'] > 0 && $data['counts']['succeeded'] === $data['counts']['total']
            ? 'notip_alldone' : 'notip_nothingopen', 'block_coursectrllearntip');
        return $context;
    }

    /**
     * Context of one recommendation.
     *
     * @param array $tip Tip from the learner service.
     * @return array
     */
    private function tip(array $tip): array {
        $a = null;
        if ($tip['reason'] === 'due_soon' && !empty($tip['deadline'])) {
            $a = userdate((int) $tip['deadline'], get_string('strftimedatetimeshort', 'core_langconfig'));
        } else if ($tip['reason'] === 'unlocks') {
            $a = (int) $tip['unlocks'];
        }
        return [
            'cmid' => (int) $tip['cmid'],
            'name' => $tip['name'],
            'url' => $tip['url'],
            'reason' => $tip['reason'],
            'reasontext' => get_string('reason_' . $tip['reason'], 'block_coursectrllearntip', $a),
        ];
    }

    /**
     * Context of one matrix tile: outline = completion, fill = grade.
     *
     * @param array $activity Activity from the learner service.
     * @return array
     */
    private function tile(array $activity): array {
        $completion = get_string('completion_' . $activity['completion'], 'block_coursectrllearntip');
        $grade = get_string('grade_' . $activity['grade'], 'block_coursectrllearntip');
        $access = $activity['available'] ? ''
            : get_string($activity['opens_later'] ? 'access_later' : 'access_locked', 'block_coursectrllearntip');
        $parts = array_filter([$completion, $grade, $access]);
        return [
            'cmid' => (int) $activity['cmid'],
            'name' => $activity['name'],
            'url' => $activity['available'] ? $activity['url'] : '',
            'linked' => $activity['available'] && $activity['url'] !== '',
            'completion' => $activity['completion'],
            'grade' => $activity['grade'],
            'locked' => !$activity['available'],
            'outcome' => $activity['outcome'],
            'label' => $activity['name'] . ': ' . implode(', ', $parts),
        ];
    }
}
