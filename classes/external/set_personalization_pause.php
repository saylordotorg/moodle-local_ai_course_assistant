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

namespace local_ai_course_assistant\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_ai_course_assistant\conversation_manager;
use local_ai_course_assistant\personalization_pause;

/**
 * Pause or resume saved personalization for the caller's own chat in a course (8.5.0, issue #383).
 *
 * Takes no conversation id: the chat is always the caller's own, resolved from the session user, so there is no
 * identifier a learner could point at someone else's chat. personalization_pause::set_paused() checks ownership as
 * well. The browser only shows the toggle; sse.php, send_message and the live voice token read the flag on every turn.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_personalization_pause extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'paused' => new external_value(PARAM_BOOL, 'True to pause saved personalization for this chat'),
        ]);
    }

    /**
     * Set the flag on the caller's chat in the course.
     *
     * @param int $courseid
     * @param bool $paused
     * @return array
     */
    public static function execute(int $courseid, bool $paused): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'paused' => $paused,
        ]);

        // Same access rule as clear_history: enrolment through validate_context, or the support course's own rule.
        $context = \context_course::instance($params['courseid']);
        self::validate_context(
            \local_ai_course_assistant\support_mode::validation_context((int) $params['courseid'], $context)
        );
        \local_ai_course_assistant\support_mode::require_use((int) $params['courseid'], $context);

        if (!personalization_pause::available()) {
            throw new \moodle_exception('personalization:unavailable', 'local_ai_course_assistant');
        }

        $userid = (int) $USER->id;
        $conv = conversation_manager::get_or_create_conversation($userid, (int) $params['courseid']);
        personalization_pause::set_paused((int) $conv->id, $userid, (bool) $params['paused']);

        return ['paused' => personalization_pause::is_paused($userid, (int) $params['courseid'])];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'paused' => new external_value(PARAM_BOOL, 'Whether saved personalization is now paused for this chat'),
        ]);
    }
}
