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
 * Content of the Learn Tip block.
 *
 * @package    block_coursectrllearntip
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coursectrllearntip\output;

use block_coursectrllearntip\local\recommendation_backend;
use block_coursectrllearntip\local\tile_state;
use block_coursectrllearntip\local\xp_status;
use renderable;
use renderer_base;
use templatable;

/**
 * One next step with reasons, small choices, and the activity matrix.
 */
class block_content implements renderable, templatable {
    /** @var string[] Module types with an own verb for the main link. */
    private const VERBS = ['assign', 'book', 'forum', 'h5pactivity', 'lesson', 'page', 'quiz', 'scorm', 'url', 'workshop'];

    /** @var int Points recorded this long before the completion still belong to the step (seconds). */
    private const AWARD_WINDOW = 15 * MINSECS;

    /** @var recommendation_backend Backend. */
    private recommendation_backend $backend;

    /** @var int Course id. */
    private int $courseid;

    /** @var int Viewing user. */
    private int $userid;

    /** @var bool Whether the viewer may open CourseCtrl Hub. */
    private bool $canopenhub;

    /** @var int Block context for refreshing the content, 0 without. */
    private int $contextid;

    /** @var xp_status Points of block_xp. */
    private xp_status $xp;

    /**
     * Constructor.
     *
     * @param recommendation_backend $backend Backend.
     * @param int $courseid Course id.
     * @param bool $canopenhub Whether the viewer may open CourseCtrl Hub.
     * @param int $userid Viewing user (default: current user).
     * @param int $contextid Block context.
     * @param xp_status|null $xp Points of block_xp (tests).
     */
    public function __construct(
        recommendation_backend $backend,
        int $courseid,
        bool $canopenhub,
        int $userid = 0,
        int $contextid = 0,
        ?xp_status $xp = null
    ) {
        global $USER;
        $this->backend = $backend;
        $this->courseid = $courseid;
        $this->canopenhub = $canopenhub;
        $this->userid = $userid ?: (int) $USER->id;
        $this->contextid = $contextid;
        $this->xp = $xp ?? new xp_status();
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
        // The renderer reads the answer's keys directly, so it only accepts a checked answer
        // (Learn Tip #12, AK2); the backend validates already, this keeps the renderer safe on its own.
        if (
            $status === recommendation_backend::STATUS_AVAILABLE
                && (!is_array($result['data']) || recommendation_backend::validate_overview($result['data']) !== null)
        ) {
            $status = recommendation_backend::STATUS_ERROR;
        }
        $context = [
            'status' => $status,
            'available' => $status === recommendation_backend::STATUS_AVAILABLE,
            'contextid' => $this->contextid,
            'courseid' => $this->courseid,
            'preview' => $this->canopenhub,
            'previewurl' => $this->preview_url(),
            'previewactive' => $this->coursecontext() !== null && is_role_switched($this->courseid),
            'showhub' => $this->canopenhub && $status !== recommendation_backend::STATUS_UNSUPPORTED,
            'huburl' => (new \moodle_url('/local/coursectrl/index.php', ['courseid' => $this->courseid]))->out(false),
        ];
        if ($status !== recommendation_backend::STATUS_AVAILABLE) {
            $context['message'] = get_string('message_' . $status, 'block_coursectrllearntip');
            $context['detail'] = get_string('detail_' . $status, 'block_coursectrllearntip');
            // Only a passing fault is worth another try; the link also works without JavaScript.
            $context['retryurl'] = $status === recommendation_backend::STATUS_ERROR
                ? (new \moodle_url('/course/view.php', ['id' => $this->courseid]))->out(false) : '';
            return $context;
        }
        $data = $result['data'];
        $context['actionurl'] = (new \moodle_url('/local/coursectrl/mylearning.php'))->out(false);
        $settings = new \moodle_url('/local/coursectrl/mylearning.php', ['courseid' => $this->courseid]);
        $context['settingsurl'] = $settings->out(false);
        $context['sesskey'] = sesskey();
        $context['recent'] = $data['recent'] !== null
            ? get_string('recent', 'block_coursectrllearntip', $data['recent']['name']) : '';
        $award = $data['recent'] !== null ? $this->xp->get_award(
            $this->courseid,
            $this->userid,
            (int) $data['recent']['cmid'],
            (int) $data['recent']['time'] - self::AWARD_WINDOW
        ) : ['points' => null];
        $context['awarded'] = $award['points'] !== null
            ? get_string('xp_awarded', 'block_coursectrllearntip', $award['points']) : '';
        $context['hastip'] = $data['tip'] !== null;
        $context['tip'] = $data['tip'] !== null ? $this->tip($data['tip'], $data['leads']) : null;
        $context['hasalternative'] = $data['alternative'] !== null;
        $context['alternative'] = $data['alternative'] !== null ? $this->tip($data['alternative'], []) : null;
        $context['notip'] = $data['tip'] === null ? $this->empty_text($data) : '';
        $context['short'] = $data['choices']['short'];
        $context['hasaside'] = $data['choices']['aside'] > 0;
        $context['asidetext'] = get_string('aside_count', 'block_coursectrllearntip', $data['choices']['aside']);
        $context['hasgoals'] = (bool) $data['goals'];
        $context['goals'] = $data['goals'];
        $context['progress'] = $this->progress($data['progress']);
        $context['summary'] = get_string('summary', 'block_coursectrllearntip', (object) $data['counts']);
        $context['hastiles'] = (bool) $data['activities'];
        $context['sections'] = $this->sections($data['activities']);
        $context['filters'] = $this->filters($data['activities']);
        $context['legend'] = self::legend();
        $xp = $this->xp->get($this->courseid, $this->userid);
        $context['xp'] = $xp !== null ? get_string('xp', 'block_coursectrllearntip', (object) $xp) : '';
        return $context;
    }

    /**
     * Context of the course.
     *
     * @return \context_course|null Null when the course is gone.
     */
    private function coursecontext(): ?\context_course {
        return \context_course::instance($this->courseid, IGNORE_MISSING) ?: null;
    }

    /**
     * Moodle's page for switching to another role, for teachers who may do that here.
     *
     * The preview is Moodle's own: with the switched role, core decides what is visible, so tiles, counts and
     * texts are the ones a learner gets. A simulation would only imitate that. It shows the teacher's own
     * progress, never that of a learner.
     *
     * @return string Empty when there is no such role or the role is switched already.
     */
    private function preview_url(): string {
        $context = $this->coursecontext();
        if (!$this->canopenhub || $context === null || is_role_switched($this->courseid) || !get_switchable_roles($context)) {
            return '';
        }
        $return = (new \moodle_url('/course/view.php', ['id' => $this->courseid]))->out_as_local_url(false);
        return (new \moodle_url(
            '/course/switchrole.php',
            ['id' => $this->courseid, 'switchrole' => -1, 'returnurl' => $return]
        ))->out(false);
    }

    /**
     * Context of one recommendation.
     *
     * @param array $tip Tip from the learner service.
     * @param int[] $leads Lead times for a reminder in hours.
     * @return array
     */
    private function tip(array $tip, array $leads): array {
        $datetime = get_string('strftimedaydatetime', 'core_langconfig');
        $reasons = [];
        foreach ($tip['reasons'] as $reason) {
            $a = (object) ['number' => $reason['value'], 'name' => $reason['label'],
                'date' => $reason['code'] === 'due_soon' ? userdate($reason['value'], $datetime) : ''];
            $key = 'reason_' . $reason['code'];
            if ($reason['code'] === 'unlocks') {
                $key .= $reason['value'] === 1 ? '_one' : '_many';
            }
            $reasons[] = ['code' => $reason['code'], 'text' => get_string($key, 'block_coursectrllearntip', $a)];
        }
        $why = [];
        foreach ($tip['ranking'] as $signal) {
            $why[] = ['text' => get_string('signal_' . $signal['signal'], 'block_coursectrllearntip')];
        }
        $retry = in_array('retry', array_column($reasons, 'code'), true);
        $verb = in_array($tip['modname'], self::VERBS, true) ? $tip['modname'] : 'other';
        $deadline = $tip['deadline'] !== null && !in_array('due_soon', array_column($reasons, 'code'), true)
            ? get_string('deadline', 'block_coursectrllearntip', userdate($tip['deadline'], $datetime)) : '';
        $reminder = '';
        if ($tip['reminder'] !== null && in_array($tip['reminder']['status'], ['active', 'sent'], true)) {
            $reminder = get_string(
                'reminder_' . $tip['reminder']['status'],
                'block_coursectrllearntip',
                userdate($tip['reminder']['time'], $datetime)
            );
        }
        return [
            'cmid' => $tip['cmid'],
            'name' => $tip['name'],
            // Activities without an own page (labels) are worked on in the course.
            'url' => $tip['url'] !== '' ? $tip['url'] : $tip['positionurl'],
            'positionurl' => $tip['positionurl'],
            'action' => get_string($retry ? 'action_retry' : 'action_' . $verb, 'block_coursectrllearntip'),
            'reasons' => $reasons,
            'why' => $why,
            'haswhy' => (bool) $why,
            'deadline' => $deadline,
            'minutes' => $tip['minutes'] !== null ? get_string('minutes', 'block_coursectrllearntip', $tip['minutes']) : '',
            'uncertain' => !$tip['certain'],
            'aside' => $tip['aside'],
            'plan' => $this->plan($tip['plan']),
            'reminder' => $reminder,
            'canremind' => $tip['deadline'] !== null && $reminder === '' && $leads,
            'leads' => array_map(fn ($hours) => ['hours' => $hours,
                'label' => get_string('remind_lead', 'block_coursectrllearntip', format_time($hours * HOURSECS))], $leads),
        ];
    }

    /**
     * Suggested day. The deadline is always named unchanged next to it.
     *
     * @param array|null $plan Plan of the learner service.
     * @return string
     */
    private function plan(?array $plan): string {
        if ($plan === null) {
            return '';
        }
        if ($plan['conflict'] === 'free_days') {
            return get_string('plan_free_days', 'block_coursectrllearntip');
        }
        $user = \core_user::get_user($this->userid, '*', MUST_EXIST);
        $timezone = \core_date::get_user_timezone_object($user);
        $today = (new \DateTimeImmutable('now', $timezone))->format('Y-m-d');
        if ($plan['date'] === null || ($plan['date'] === $today && $plan['conflict'] === null)) {
            return '';
        }
        $day = userdate(
            (new \DateTimeImmutable($plan['date'] . ' 12:00', $timezone))->getTimestamp(),
            get_string('strftimedaydate', 'core_langconfig')
        );
        return get_string($plan['conflict'] === null ? 'plan_day' : 'plan_deadline_on_free_day', 'block_coursectrllearntip', $day);
    }

    /**
     * Text without a recommendation: says what is known, never more.
     *
     * @param array $data Overview.
     * @return string
     */
    private function empty_text(array $data): string {
        if ($data['counts']['total'] === 0) {
            return get_string('notip_empty', 'block_coursectrllearntip');
        }
        if ($data['counts']['succeeded'] === $data['counts']['total']) {
            return get_string('notip_alldone', 'block_coursectrllearntip');
        }
        $times = [];
        foreach ($data['activities'] as $activity) {
            if (!$activity['available'] && !empty($activity['status']['earliest_known_open_ts'])) {
                $times[] = $activity['status']['earliest_known_open_ts'];
            }
        }
        if ($times) {
            return get_string(
                'notip_opens',
                'block_coursectrllearntip',
                userdate(min($times), get_string('strftimedaydatetime', 'core_langconfig'))
            );
        }
        return get_string('notip_nothingopen', 'block_coursectrllearntip');
    }

    /**
     * Progress in numbers of activities, without a percentage.
     *
     * @param array $progress total, done, unknown.
     * @return string
     */
    private function progress(array $progress): string {
        if ($progress['total'] === 0) {
            return '';
        }
        $key = $progress['unknown'] > 0 ? 'progress_unknown' : 'progress';
        return get_string($key, 'block_coursectrllearntip', (object) $progress);
    }

    /**
     * Tiles in course order, by section.
     *
     * @param array[] $activities Activities.
     * @return array[]
     */
    private function sections(array $activities): array {
        $sections = [];
        foreach ($activities as $activity) {
            $key = $activity['sectionnum'];
            $sections[$key]['name'] = $activity['sectionname'];
            $sections[$key]['tiles'][] = $this->tile($activity);
        }
        return array_values($sections);
    }

    /**
     * Context of one tile.
     *
     * @param array $activity Activity from the learner service.
     * @return array
     */
    private function tile(array $activity): array {
        $state = tile_state::from_status($activity['status']);
        $lines = $this->lines($activity, $state);
        return $state + [
            'cmid' => $activity['cmid'],
            'url' => $activity['positionurl'],
            'label' => $activity['name'] . ': ' . implode('; ', $lines),
            'reachable' => $activity['still_reachable'],
            'open' => $activity['still_open'],
            // Everything the detail panel shows; the link into the activity only when it can be opened now.
            'details' => json_encode(
                ['name' => $activity['name'], 'position' => $activity['positionurl'],
                'view' => $activity['available'] ? $activity['url'] : '', 'lines' => $lines],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ),
        ];
    }

    /**
     * The state of an activity in words, one line per dimension.
     *
     * @param array $activity Activity.
     * @param array $state Parts of its tile.
     * @return string[]
     */
    private function lines(array $activity, array $state): array {
        $status = $activity['status'];
        $text = fn (string $key, $a = null) => get_string($key, 'block_coursectrllearntip', $a);
        $datetime = get_string('strftimedaydatetime', 'core_langconfig');
        $lines = [$text('access_' . $state['access'])];
        if (!$activity['available']) {
            if (!empty($status['earliest_known_open_ts'])) {
                $lines[] = $text('opens_from', userdate($status['earliest_known_open_ts'], $datetime));
            }
            foreach ($status['blocking_reasons'] as $reason) {
                // Only activities the learner sees carry a name.
                if (($reason['name'] ?? '') !== '') {
                    $lines[] = $text('blocked_by', $reason['name']);
                }
            }
            if (($status['future_access_state'] ?? '') === 'currently_unreachable' && $state['access'] !== 'expired') {
                $lines[] = $text('future_unreachable');
            } else if (($status['future_access_state'] ?? '') === 'unknown') {
                $lines[] = $text('future_unknown');
            }
        }
        $lines[] = $text('completion_' . $activity['completion']);
        $lines[] = $text('grade_' . $activity['grade']);
        if ($state['mark'] !== '') {
            $lines[] = $text('mark_' . $state['mark']);
        }
        if (isset($status['remaining_attempts']) && $status['fulfilled'] !== 'yes') {
            $lines[] = $text('attempts_left', $status['remaining_attempts']);
        }
        if (!empty($activity['deadline'])) {
            $lines[] = $text('deadline', userdate($activity['deadline'], $datetime));
        }
        if ($status['unlock_impact_count'] > 0 && $status['fulfilled'] !== 'yes') {
            $lines[] = $text($status['unlock_impact_count'] === 1 ? 'opens_one' : 'opens_many', $status['unlock_impact_count']);
        }
        return array_values(array_unique($lines));
    }

    /**
     * The three filters with their numbers.
     *
     * @param array[] $activities Activities.
     * @return array[]
     */
    private function filters(array $activities): array {
        return [
            ['key' => 'all', 'active' => true, 'count' => count($activities),
                'label' => get_string('filter_all', 'block_coursectrllearntip')],
            ['key' => 'reachable', 'active' => false, 'count' => count(array_filter(array_column($activities, 'still_reachable'))),
                'label' => get_string('filter_reachable', 'block_coursectrllearntip')],
            ['key' => 'open', 'active' => false, 'count' => count(array_filter(array_column($activities, 'still_open'))),
                'label' => get_string('filter_open', 'block_coursectrllearntip')],
        ];
    }

    /**
     * Legend entries: sample tiles with their meaning.
     *
     * @return array[]
     */
    private static function legend(): array {
        $entries = [
            ['outline', true, false, 'open', ''],
            ['fill', false, true, 'open', ''],
            ['neither', false, false, 'open', ''],
        ];
        foreach (['open', 'conditional', 'locked', 'expired'] as $access) {
            $entries[] = ['access_' . $access, true, true, $access, ''];
        }
        foreach (array_keys(tile_state::SYMBOLS) as $mark) {
            $entries[] = ['mark_' . $mark, true, true, 'open', $mark];
        }
        return array_map(function (array $row): array {
            [$key, $outline, $fill, $access, $mark] = $row;
            $string = str_starts_with($key, 'access_') || str_starts_with($key, 'mark_') ? $key : 'legend_' . $key;
            return ['outline' => $outline, 'fill' => $fill, 'access' => $access, 'mark' => $mark,
                'symbol' => tile_state::SYMBOLS[$mark] ?? '', 'text' => get_string($string, 'block_coursectrllearntip')];
        }, $entries);
    }
}
