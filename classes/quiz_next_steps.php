<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_ai_course_assistant;

/**
 * Suggested next steps in the practice-quiz summary (8.6.0, issue #382).
 *
 * Joins two things SOLA already had: the per-question review in the practice-quiz summary, and the objective and
 * mastery data behind next_best_action. From the questions the learner just missed it picks at most three actions,
 * each a link to a named course activity the learner can open right now, with a one-line reason built from their own
 * quiz result. When the evidence is too thin, or no activity the learner can open matches, it offers one clearly
 * labelled general review instead and names no skill gap.
 *
 * What it reads: the quiz result the browser reports (objective ids and right or wrong, nothing else), the course's
 * objectives and activity structure as this learner sees it, and, unless the chat is paused (#383), the learner's
 * existing mastery attempts for those objectives. It never reads saved goals, the learning profile or memory notes,
 * paused or not, and it calls no model: every reason is a translated string filled with numbers and names.
 *
 * What it writes: nothing, except when the learner adds a suggestion to their study plan, which stores the objective
 * and activity ids in that plan. Dismissing stores nothing.
 *
 * Where it shows: only in the summary of SOLA's own practice quiz, and only while mastery tracking is on for the
 * course and the site setting is on. Never while the learner has a graded quiz attempt open (quiz_lock).
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz_next_steps {
    /** Site setting: show suggested next steps (default on; effective only while mastery is on for the course). */
    const SETTING = 'quiz_next_steps_enabled';

    /** At most this many suggestions. */
    const MAX_ACTIONS = 3;

    /** A quiz with fewer answered questions than this is too little evidence to name any topic. */
    const MIN_ANSWERS = 3;

    /** Misses on one objective in this quiz that are enough on their own to suggest it. */
    const MIN_MISSES_ALONE = 2;

    /**
     * Earlier mastery attempts (beyond this quiz's own answers) needed before an existing mastery signal can back a
     * single miss.
     */
    const MIN_PRIOR_ATTEMPTS = 2;

    /** Most results accepted from the browser (the quiz caps at 10 questions). */
    const MAX_RESULTS = 20;

    /** Most saved actions kept in one study plan; the oldest drop off. */
    const MAX_PLAN_ACTIONS = 20;

    /** Kind of a suggestion that links to a course activity. */
    const KIND_ACTIVITY = 'activity';

    /** Kind of the general review option. */
    const KIND_GENERAL = 'general';

    /** General option reason: not enough evidence. */
    const GENERAL_THIN = 'thin';

    /** General option reason: evidence, but no activity the learner can open. */
    const GENERAL_NOLINK = 'nolink';

    /**
     * Whether suggestions appear in this course: the site setting is on (unset counts as on) and mastery tracking is
     * on for the course. Off means the summary is exactly what it was before 8.6.0.
     *
     * @param int $courseid
     * @return bool
     */
    public static function enabled_for_course(int $courseid): bool {
        $setting = get_config('local_ai_course_assistant', self::SETTING);
        if ($setting !== false && $setting !== '' && !(bool) $setting) {
            return false;
        }
        return objective_manager::is_enabled_for_course($courseid);
    }

    /**
     * Whether learners can add a suggestion to their study plan (study planning is on).
     *
     * @return bool
     */
    public static function plan_available(): bool {
        return (bool) get_config('local_ai_course_assistant', 'studyplan_enabled');
    }

    /**
     * Build the suggestions for one finished practice quiz.
     *
     * @param int $userid The learner (the caller; never anyone else).
     * @param int $courseid
     * @param array $results List of ['objectiveid' => int, 'correct' => bool], one per answered question.
     * @return array{enabled:bool, canaddtoplan:bool, actions:array}
     */
    public static function suggest(int $userid, int $courseid, array $results): array {
        $none = ['enabled' => false, 'canaddtoplan' => false, 'actions' => []];
        if ($userid <= 0 || !self::enabled_for_course($courseid)) {
            return $none;
        }
        // Never alongside a graded attempt: the integrity lock wins, exactly as it does for the quiz itself.
        if (quiz_lock::is_locked_for($userid, support_mode::integrity_scope($courseid))) {
            return $none;
        }
        $course = get_course($courseid);
        if (!can_access_course($course, $userid, '', true)) {
            return $none;
        }

        $out = ['enabled' => true, 'canaddtoplan' => self::plan_available(), 'actions' => []];

        // Tally this quiz per objective. Untagged questions count towards the total only.
        $results = array_slice(array_values($results), 0, self::MAX_RESULTS);
        $answered = 0;
        $misses = 0;
        $perobj = [];
        foreach ($results as $r) {
            $answered++;
            $correct = !empty($r['correct']);
            if (!$correct) {
                $misses++;
            }
            $oid = (int) ($r['objectiveid'] ?? 0);
            if ($oid <= 0) {
                continue;
            }
            $perobj[$oid] = $perobj[$oid] ?? ['asked' => 0, 'missed' => 0];
            $perobj[$oid]['asked']++;
            if (!$correct) {
                $perobj[$oid]['missed']++;
            }
        }
        if ($misses === 0) {
            // Nothing missed: nothing to suggest, and no general option either.
            return $out;
        }
        if ($answered < self::MIN_ANSWERS) {
            $out['actions'][] = self::general_action(self::GENERAL_THIN);
            return $out;
        }

        // Only objectives of this course; an id from elsewhere is ignored, not trusted.
        $objectives = [];
        foreach (objective_manager::list_for_course($courseid) as $obj) {
            $objectives[(int) $obj->id] = $obj;
        }
        // The existing mastery signal is learner history, so a paused chat (#383) does not use it: only this quiz
        // and the course structure decide.
        $usemastery = !personalization_pause::is_paused($userid, $courseid);

        $candidates = [];
        foreach ($perobj as $oid => $tally) {
            if ($tally['missed'] < 1 || !isset($objectives[$oid])) {
                continue;
            }
            $backed = false;
            $score = 1.0;
            if ($usemastery) {
                [$backed, $score] = self::earlier_signal($userid, $oid, $tally['asked']);
            }
            if ($tally['missed'] < self::MIN_MISSES_ALONE && !$backed) {
                continue;
            }
            $candidates[] = [
                'objective' => $objectives[$oid],
                'missed' => $tally['missed'],
                'asked' => $tally['asked'],
                'backed' => $backed,
                'score' => $score,
            ];
        }
        if (!$candidates) {
            $out['actions'][] = self::general_action(self::GENERAL_THIN);
            return $out;
        }

        // Strongest evidence first: more misses, then backed by earlier practice, then the lower mastery score, then
        // the course's own objective order.
        usort($candidates, function ($a, $b) {
            return [$b['missed'], (int) $b['backed'], $a['score'], (int) $a['objective']->sortorder, (int) $a['objective']->id]
                <=> [$a['missed'], (int) $a['backed'], $b['score'], (int) $b['objective']->sortorder, (int) $b['objective']->id];
        });

        $index = self::module_index($courseid, $userid);
        $used = [];
        foreach ($candidates as $c) {
            if (count($out['actions']) >= self::MAX_ACTIONS) {
                break;
            }
            $cm = self::module_for_objective($c['objective'], $index, $used);
            if (!$cm) {
                continue;
            }
            $used[$cm['cmid']] = true;
            $out['actions'][] = self::activity_action($userid, $courseid, $c, $cm);
        }
        if (!$out['actions']) {
            $out['actions'][] = self::general_action(self::GENERAL_NOLINK);
        }
        return $out;
    }

    /**
     * Whether the learner's EARLIER practice on an objective shows a weakness, leaving this quiz out.
     *
     * The quiz's own answers are recorded as mastery attempts while it runs (newest first), so the newest $asked
     * rows are this quiz and are dropped; the window is widened by $asked first so the earlier window is complete.
     * If those rows have not landed yet, real earlier rows are dropped instead, which only makes this stricter.
     *
     * Backed means: at least MIN_PRIOR_ATTEMPTS earlier attempts, at least one of them wrong (or partial credit
     * below 1), and those earlier attempts alone not at mastery. "Not mastered" on its own is not enough: with the
     * mastery prior, a handful of all-correct answers is never "mastered", so it would back almost every miss.
     *
     * @param int $userid
     * @param int $objectiveid
     * @param int $asked Questions on this objective in this quiz.
     * @return array{0: bool, 1: float} [backed, earlier mastery score (1.0 when not backed)]
     */
    private static function earlier_signal(int $userid, int $objectiveid, int $asked): array {
        $raw = get_config('local_ai_course_assistant', 'mastery_window');
        $window = ($raw === false || $raw === '' || (int) $raw <= 0) ? 8 : (int) $raw;
        $rows = array_values(objective_manager::get_attempts($userid, $objectiveid, $window + max(0, $asked)));
        $earlier = array_slice($rows, max(0, $asked), $window);
        if (count($earlier) < self::MIN_PRIOR_ATTEMPTS) {
            return [false, 1.0];
        }
        $misses = 0;
        foreach ($earlier as $att) {
            $correctness = (isset($att->score) && $att->score !== null)
                ? (float) $att->score
                : (((int) $att->iscorrect === 1) ? 1.0 : 0.0);
            if ($correctness < 1.0) {
                $misses++;
            }
        }
        if ($misses < 1) {
            return [false, 1.0];
        }
        $m = objective_manager::compute_mastery($userid, $objectiveid, $earlier);
        if ($m['status'] === 'mastered') {
            return [false, 1.0];
        }
        return [true, (float) $m['score']];
    }

    /**
     * The token for one suggestion: an HMAC of the user, course, objective and activity keyed with the session key.
     *
     * It ties a suggestion to the session that received it and stops another user's suggestion being replayed, but
     * it is not a secret from the learner (the page holds the session key), so a learner could mint a token for any
     * objective and activity pair. That is not the protection: respond() always acts on the caller's own plan, checks
     * that the objective belongs to the course, and re-checks that the caller can open the activity, so the most a
     * forged token can do is put another activity the learner can already open into their own plan.
     *
     * @param int $userid
     * @param int $courseid
     * @param int $objectiveid
     * @param int $cmid
     * @return string
     */
    public static function token(int $userid, int $courseid, int $objectiveid, int $cmid): string {
        return hash_hmac('sha256', implode('|', ['quiz_next_step', $userid, $courseid, $objectiveid, $cmid]), sesskey());
    }

    /**
     * Act on a suggestion: add it to the caller's study plan, or dismiss it.
     *
     * Ownership: the token must have been issued to this user for this course, objective and activity, and the
     * activity must still be one this user can open. Only this user's own plan is ever touched. Dismissing checks the
     * same and then writes nothing.
     *
     * @param int $userid The caller.
     * @param int $courseid
     * @param int $objectiveid
     * @param int $cmid
     * @param string $token
     * @param string $response 'add' or 'dismiss'
     * @return bool True when the action was added (false for a dismiss).
     * @throws \moodle_exception nopermissions on a token or ownership failure; when the feature or planning is off.
     */
    public static function respond(
        int $userid,
        int $courseid,
        int $objectiveid,
        int $cmid,
        string $token,
        string $response
    ): bool {
        if (!in_array($response, ['add', 'dismiss'], true)) {
            throw new \moodle_exception('invalidparameter', 'debug');
        }
        if (!self::enabled_for_course($courseid)) {
            throw new \moodle_exception('nextsteps:unavailable', 'local_ai_course_assistant');
        }
        if (quiz_lock::is_locked_for($userid, support_mode::integrity_scope($courseid))) {
            throw new \moodle_exception('nextsteps:unavailable', 'local_ai_course_assistant');
        }
        $expected = self::token($userid, $courseid, $objectiveid, $cmid);
        if ($token === '' || !hash_equals($expected, $token)) {
            throw new \moodle_exception('nopermissions', 'error', '', 'quiz next step');
        }
        $obj = objective_manager::get($objectiveid);
        if (!$obj || (int) $obj->courseid !== $courseid) {
            throw new \moodle_exception('nopermissions', 'error', '', 'quiz next step');
        }
        $index = self::module_index($courseid, $userid);
        if (!isset($index[$cmid])) {
            throw new \moodle_exception('nopermissions', 'error', '', 'quiz next step');
        }
        if ($response === 'dismiss') {
            return false;
        }
        if (!self::plan_available()) {
            throw new \moodle_exception('nextsteps:unavailable', 'local_ai_course_assistant');
        }
        study_planner::add_action($userid, $courseid, [
            'objectiveid' => $objectiveid,
            'cmid' => $cmid,
        ], self::MAX_PLAN_ACTIONS);
        return true;
    }

    /**
     * The activities in a course this user can open right now, keyed by cmid, in course order.
     *
     * Visible on the course page or not, an activity counts only when modinfo says this user can see it
     * (uservisible: visibility, availability restrictions and section visibility, for THIS user), it has a view page
     * and is not being deleted. Teachers' view-hidden capability does not widen this: a hidden activity is left out
     * even for someone who could open it, so the list is the same as a learner's.
     *
     * @param int $courseid
     * @param int $userid
     * @return array<int, array{cmid:int, name:string, url:string, normalised:string}>
     */
    public static function module_index(int $courseid, int $userid): array {
        $modinfo = get_fast_modinfo($courseid, $userid);
        $out = [];
        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->uservisible || !$cm->visible || !$cm->has_view() || !empty($cm->deletioninprogress)) {
                continue;
            }
            $url = $cm->url;
            if (!$url) {
                continue;
            }
            $name = self::plain($cm->get_formatted_name());
            if ($name === '') {
                continue;
            }
            $out[(int) $cm->id] = [
                'cmid' => (int) $cm->id,
                'name' => $name,
                'url' => $url->out(false),
                'normalised' => next_best_action::normalise_for_match($name),
            ];
        }
        return $out;
    }

    /**
     * The activity to suggest for an objective, from the course's own mapping first.
     *
     * 1. An objective imported from a Moodle competency links to the activities that competency is attached to
     *    (core competency module links), first one in course order that this user can open.
     * 2. Otherwise the same conservative title match next_best_action uses (at least two shared words).
     *
     * @param \stdClass $obj
     * @param array $index module_index() output
     * @param array $used cmids already suggested, so two suggestions do not point at one activity
     * @return array|null An index entry, or null when nothing the learner can open fits.
     */
    private static function module_for_objective(\stdClass $obj, array $index, array $used): ?array {
        global $DB;
        if (!$index) {
            return null;
        }
        $ref = (string) ($obj->external_ref ?? '');
        if (strpos($ref, 'competency:') === 0) {
            $competencyid = (int) substr($ref, strlen('competency:'));
            if ($competencyid > 0) {
                $linked = $DB->get_fieldset_select('competency_modulecomp', 'cmid', 'competencyid = ?', [$competencyid]);
                $linked = array_flip(array_map('intval', $linked));
                foreach ($index as $cmid => $entry) {
                    if (isset($linked[$cmid]) && !isset($used[$cmid])) {
                        return $entry;
                    }
                }
            }
        }
        $free = array_diff_key($index, $used);
        $match = next_best_action::find_best_module(array_values($free), $obj);
        if ($match[1] === null) {
            return null;
        }
        foreach ($free as $entry) {
            if ($entry['url'] === $match[0] && $entry['name'] === $match[1]) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * One linked suggestion. Every string is plain text (no HTML) built from translated strings, the learner's own
     * counts, the objective title and the activity name.
     *
     * @param int $userid
     * @param int $courseid
     * @param array $c candidate
     * @param array $cm module index entry
     * @return array
     */
    private static function activity_action(int $userid, int $courseid, array $c, array $cm): array {
        $obj = $c['objective'];
        $objtitle = self::plain((string) $obj->title);
        $a = (object) [
            'missed' => $c['missed'],
            'asked' => $c['asked'],
            'objective' => $objtitle,
            'activity' => $cm['name'],
        ];
        $reasonkey = $c['backed'] ? 'nextsteps:reason_backed' : 'nextsteps:reason_quiz';
        return [
            'kind' => self::KIND_ACTIVITY,
            'general' => '',
            'label' => get_string('nextsteps:review_label', 'local_ai_course_assistant', $cm['name']),
            'reason' => get_string($reasonkey, 'local_ai_course_assistant', $a),
            'objectiveid' => (int) $obj->id,
            'objective' => $objtitle,
            'cmid' => $cm['cmid'],
            'activityname' => $cm['name'],
            'url' => $cm['url'],
            'token' => self::token($userid, $courseid, (int) $obj->id, $cm['cmid']),
        ];
    }

    /**
     * The clearly labelled general option. Names no topic and claims no gap.
     *
     * @param string $why GENERAL_THIN or GENERAL_NOLINK
     * @return array
     */
    private static function general_action(string $why): array {
        return [
            'kind' => self::KIND_GENERAL,
            'general' => $why,
            'label' => get_string('nextsteps:general_label', 'local_ai_course_assistant'),
            'reason' => get_string('nextsteps:general_' . $why, 'local_ai_course_assistant'),
            'objectiveid' => 0,
            'objective' => '',
            'cmid' => 0,
            'activityname' => '',
            'url' => '',
            'token' => '',
        ];
    }

    /**
     * Plain text for names that are data: tags stripped, entities decoded, whitespace collapsed. The browser sets
     * every one of these with textContent, so nothing here is ever parsed as HTML.
     *
     * @param string $s
     * @return string
     */
    public static function plain(string $s): string {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = strip_tags($s);
        return trim(preg_replace('/\s+/u', ' ', $s));
    }
}
