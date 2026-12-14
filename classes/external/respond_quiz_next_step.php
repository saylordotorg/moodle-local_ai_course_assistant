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
use local_ai_course_assistant\quiz_next_steps;

/**
 * Add a suggested next step to the caller's own study plan, or dismiss it (8.6.0, issue #382).
 *
 * The token must have been issued to the caller for that course, objective and activity, and the activity must still
 * be one the caller can open. Dismissing writes nothing.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class respond_quiz_next_step extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'objectiveid' => new external_value(PARAM_INT, 'Objective id of the suggestion'),
            'cmid' => new external_value(PARAM_INT, 'Course module id of the suggestion'),
            'token' => new external_value(PARAM_ALPHANUM, 'Token issued with the suggestion'),
            'response' => new external_value(PARAM_ALPHA, 'add or dismiss'),
        ]);
    }

    /**
     * Add or dismiss.
     *
     * @param int $courseid
     * @param int $objectiveid
     * @param int $cmid
     * @param string $token
     * @param string $response
     * @return array
     */
    public static function execute(int $courseid, int $objectiveid, int $cmid, string $token, string $response): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'objectiveid' => $objectiveid,
            'cmid' => $cmid,
            'token' => $token,
            'response' => $response,
        ]);
        $context = \context_course::instance((int) $params['courseid']);
        self::validate_context($context);
        require_capability('local/ai_course_assistant:use', $context);

        $added = quiz_next_steps::respond(
            (int) $USER->id,
            (int) $params['courseid'],
            (int) $params['objectiveid'],
            (int) $params['cmid'],
            (string) $params['token'],
            (string) $params['response']
        );
        return ['success' => true, 'added' => $added];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the request was accepted'),
            'added' => new external_value(PARAM_BOOL, 'Whether the step was added to the study plan'),
        ]);
    }
}
