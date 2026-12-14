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
 * Per-chat pause of saved personalization, and the "which saved information did this reply use" note (8.5.0, #383).
 *
 * "Saved personalization" means exactly three things and nothing else: the learner's saved goals
 * (learner_goals_manager), their learning profile (student_profile_manager) and their carryover memory notes
 * (learner_memory_manager). While a chat is paused none of the three reaches the system prompt, and nothing is
 * written to the profile or the memory notes from that chat.
 *
 * Deliberately NOT paused: mastery tracking and objective steering, usage and spend counting and caps, rate limits,
 * safety and crisis handling, integrity routing, audit rows, conversation storage and retention, and instructor
 * analytics. A paused chat is stored exactly like any other chat.
 *
 * The flag lives on the chat's own row (convs.personalization_paused). A course has one chat row per learner, and
 * clearing the chat deletes that row, so a new chat always starts unpaused, and a reload keeps the pause. The server
 * enforces it on every turn; the browser only shows the toggle. The saved data is read fresh on every turn and never
 * cached across a pause, so resuming sees whatever the learner edited or deleted in the meantime.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class personalization_pause {
    /** Site setting that makes the control available (default on). */
    const SETTING = 'personalization_pause_enabled';

    /** Conversation column holding the flag. */
    const FIELD = 'personalization_paused';

    /** Source key: the learner's saved goals. */
    const SOURCE_GOALS = 'goals';

    /** Source key: the learner's learning profile. */
    const SOURCE_PROFILE = 'profile';

    /** Source key: the learner's carryover memory notes. */
    const SOURCE_MEMORY = 'memory';

    /** Prompt section name => source key, in the order the note names them. */
    const SECTION_SOURCES = [
        'learner_goals' => self::SOURCE_GOALS,
        'student_profile' => self::SOURCE_PROFILE,
        'learner_memory' => self::SOURCE_MEMORY,
    ];

    /**
     * Whether any of the three saved-personalization features is switched on.
     *
     * Goals: goals_feature_enabled. Memory notes: memory_feature_enabled. Profile: profile_update_interval above 0
     * (unset means the default of 10, so on).
     *
     * @return bool
     */
    public static function sources_enabled(): bool {
        if ((bool) get_config('local_ai_course_assistant', 'goals_feature_enabled')) {
            return true;
        }
        if ((bool) get_config('local_ai_course_assistant', 'memory_feature_enabled')) {
            return true;
        }
        $interval = get_config('local_ai_course_assistant', 'profile_update_interval');
        return ($interval === false || $interval === '') ? true : ((int) $interval > 0);
    }

    /**
     * Whether learners get the pause control and the note: the site setting is on (unset counts as on, its default)
     * and at least one of the three features is on.
     *
     * @return bool
     */
    public static function available(): bool {
        $setting = get_config('local_ai_course_assistant', self::SETTING);
        if ($setting !== false && $setting !== '' && !(bool) $setting) {
            return false;
        }
        return self::sources_enabled();
    }

    /**
     * Whether this learner's chat in this course is paused. Never creates a chat row.
     *
     * False whenever the control is not available, so a chat left paused when an admin turns the feature off goes
     * back to the normal behavior instead of staying paused with no way for the learner to see or undo it.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool
     */
    public static function is_paused(int $userid, int $courseid): bool {
        global $DB;
        if ($userid <= 0 || $courseid <= 0 || !self::available()) {
            return false;
        }
        $flag = $DB->get_field(
            'local_ai_course_assistant_convs',
            self::FIELD,
            ['userid' => $userid, 'courseid' => $courseid],
            IGNORE_MISSING
        );
        return (int) $flag === 1;
    }

    /**
     * Pause or resume saved personalization for one chat. Only the chat's owner may change it.
     *
     * @param int $conversationid
     * @param int $userid The user asking (ownership check).
     * @param bool $paused
     * @throws \moodle_exception nopermissions when the chat belongs to someone else.
     */
    public static function set_paused(int $conversationid, int $userid, bool $paused): void {
        global $DB;
        $conv = $DB->get_record(
            'local_ai_course_assistant_convs',
            ['id' => $conversationid],
            'id, userid, courseid',
            MUST_EXIST
        );
        if ((int) $conv->userid !== $userid) {
            throw new \moodle_exception('nopermissions', 'error', '', 'pause personalization');
        }
        $DB->set_field('local_ai_course_assistant_convs', self::FIELD, $paused ? 1 : 0, ['id' => $conversationid]);
        audit_logger::log(
            $paused ? 'personalization_paused' : 'personalization_resumed',
            $userid,
            (int) $conv->courseid,
            ['conversation_id' => (int) $conversationid]
        );
    }

    /**
     * The source keys a prompt actually carried, read from the assembler's breakdown, so a section the budget
     * dropped is not claimed.
     *
     * @param array $breakdown prompt\builder::assemble() breakdown
     * @return string[] source keys in SECTION_SOURCES order
     */
    public static function used_from_breakdown(array $breakdown): array {
        $used = [];
        foreach (self::SECTION_SOURCES as $section => $source) {
            if (!empty($breakdown[$section]['used'])) {
                $used[] = $source;
            }
        }
        return $used;
    }

    /**
     * The learner-facing note for a reply: which saved information it used, in plain language. Names the kind of
     * information only, never its text.
     *
     * @param string[] $used source keys
     * @return string empty when nothing was used
     */
    public static function describe_used(array $used): string {
        $labels = [];
        foreach (self::SECTION_SOURCES as $source) {
            if (in_array($source, $used, true)) {
                $labels[] = get_string('personalization:source_' . $source, 'local_ai_course_assistant');
            }
        }
        if (!$labels) {
            return '';
        }
        $sep = get_string('listsep', 'langconfig') . ' ';
        return get_string('personalization:used', 'local_ai_course_assistant', implode($sep, $labels));
    }

    /**
     * Where the learner manages their saved information (the existing My data page).
     *
     * @param int $courseid
     * @return string
     */
    public static function manage_url(int $courseid): string {
        return (new \moodle_url('/local/ai_course_assistant/settings_user.php', ['courseid' => $courseid]))->out(false);
    }

    /**
     * What the chat endpoint adds to its done event: whether the chat is paused and, when it is not, which saved
     * information the reply used. Null when the control is not available, so the event is unchanged.
     *
     * @param int $courseid
     * @param bool $paused whether the chat is paused now (read fresh, so the switch matches the server)
     * @param string[] $used source keys
     * @param bool|null $turnpaused whether the chat was paused when this turn started; defaults to $paused. A turn
     *     that started unpaused did use the saved data, so its note stays accurate even if the learner paused mid-reply.
     * @return array|null
     */
    public static function done_payload(int $courseid, bool $paused, array $used, ?bool $turnpaused = null): ?array {
        if (!self::available()) {
            return null;
        }
        $used = ($turnpaused ?? $paused) ? [] : array_values($used);
        return [
            'paused' => $paused,
            'used' => $used,
            'note' => self::describe_used($used),
            'manageurl' => self::manage_url($courseid),
            'managelabel' => get_string('personalization:manage', 'local_ai_course_assistant'),
        ];
    }
}
