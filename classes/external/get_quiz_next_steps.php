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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_ai_course_assistant\quiz_next_steps;

/**
 * Suggested next steps for the caller's finished practice quiz (8.6.0, issue #382).
 *
 * Read only: builds the suggestions from the answers the browser reports and the course as the caller sees it.
 *
 * @package    local_ai_course_assistant
 * @copyright  2026 Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_quiz_next_steps extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'results' => new external_multiple_structure(
                new external_single_structure([
                    'objectiveid' => new external_value(PARAM_INT, 'Objective the question was tagged with, 0 if none'),
                    'correct' => new external_value(PARAM_BOOL, 'Whether the learner answered it correctly'),
                ]),
                'One entry per answered question',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Build the suggestions for the caller.
     *
     * @param int $courseid
     * @param array $results
     * @return array
     */
    public static function execute(int $courseid, array $results = []): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'results' => $results,
        ]);
        $context = \context_course::instance((int) $params['courseid']);
        self::validate_context($context);
        require_capability('local/ai_course_assistant:use', $context);

        return quiz_next_steps::suggest((int) $USER->id, (int) $params['courseid'], $params['results']);
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'enabled' => new external_value(PARAM_BOOL, 'Whether next steps are on for this course'),
            'canaddtoplan' => new external_value(PARAM_BOOL, 'Whether a suggestion can be added to the study plan'),
            'actions' => new external_multiple_structure(
                new external_single_structure([
                    'kind' => new external_value(PARAM_ALPHA, 'activity or general'),
                    'general' => new external_value(PARAM_ALPHA, 'For the general option: thin or nolink; else empty'),
                    'label' => new external_value(PARAM_TEXT, 'Plain-text label'),
                    'reason' => new external_value(PARAM_TEXT, 'Plain-text reason, from the learner\'s own quiz result'),
                    'objectiveid' => new external_value(PARAM_INT, 'Objective id, 0 for the general option'),
                    'objective' => new external_value(PARAM_TEXT, 'Objective title, plain text'),
                    'cmid' => new external_value(PARAM_INT, 'Course module id, 0 for the general option'),
                    'activityname' => new external_value(PARAM_TEXT, 'Activity name, plain text'),
                    'url' => new external_value(PARAM_URL, 'Activity URL, empty for the general option'),
                    'token' => new external_value(PARAM_ALPHANUM, 'Token for add or dismiss, empty for the general option'),
                ])
            ),
        ]);
    }
}
