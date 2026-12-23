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

/**
 * Database upgrade steps for local_ai_course_assistant.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025-2026 Tom Caswell & David Ta / Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the local_ai_course_assistant plugin.
 *
 * @param int $oldversion The old version of the plugin.
 * @return bool
 */
function xmldb_local_ai_course_assistant_upgrade($oldversion) {
    // Every Moodle global a step reads is declared here. Step 2026100102 read $CFG without it, which on
    // every site bound a null host id and claimed nothing (#339, reported from a Moodle 5.2.3 log); a test now scans this function for it.
    global $DB, $CFG;

    $dbman = $DB->get_manager();

    if ($oldversion < 2025011400) {
        // Add offtopic_count to conversations table.
        $table = new xmldb_table('local_ai_course_assistant_convs');
        $field = new xmldb_field('offtopic_count', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'title');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add offtopic_locked_until to conversations table.
        $field = new xmldb_field('offtopic_locked_until', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'offtopic_count');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Create study plans table.
        $table = new xmldb_table('local_ai_course_assistant_plans');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('hours_per_week', XMLDB_TYPE_NUMBER, '5, 1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('plan_data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('preferred_days', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('preferred_time', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create reminders table.
        $table = new xmldb_table('local_ai_course_assistant_reminders');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('channel', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('destination', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('country_code', XMLDB_TYPE_CHAR, '2', null, null, null, null);
        $table->add_field('frequency', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'daily');
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('unsubscribe_token', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('last_sent', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('userid_courseid_channel', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'channel']);
        $table->add_index('unsubscribe_token', XMLDB_INDEX_UNIQUE, ['unsubscribe_token']);
        $table->add_index('enabled_lastsent', XMLDB_INDEX_NOTUNIQUE, ['enabled', 'last_sent']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2025011400, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2025011500) {
        // Create audit log table for SOC2 compliance.
        $table = new xmldb_table('local_ai_course_assistant_audit');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('action', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('ipaddress', XMLDB_TYPE_CHAR, '45', null, null, null, null);
        $table->add_field('useragent', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('details', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('action_time', XMLDB_INDEX_NOTUNIQUE, ['action', 'timecreated']);
        $table->add_index('userid_time', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
        $table->add_index('courseid_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2025011500, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2025011600) {
        // Create per-course AI provider configuration table.
        $table = new xmldb_table('local_ai_course_assistant_course_cfg');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('provider', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('apikey', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('apibaseurl', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('systemprompt', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('temperature', XMLDB_TYPE_NUMBER, '3, 2', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('courseid', XMLDB_INDEX_UNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2025011600, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2025011700) {
        // Add 'provider' field to messages table for per-provider analytics.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field('provider', XMLDB_TYPE_CHAR, '50', null, null, null, null, 'tokens_used');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add index on provider for analytics queries.
        $index = new xmldb_index('provider', XMLDB_INDEX_NOTUNIQUE, ['provider']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2025011700, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2025011800) {
        // No schema changes — this version registers the generate_quiz external function.
        upgrade_plugin_savepoint(true, 2025011800, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2025022600) {
        // Create RAG content chunks table.
        $table = new xmldb_table('local_ai_course_assistant_chunks');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('modtype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null);
        $table->add_field('chunkindex', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('content', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('contenthash', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('embedding', XMLDB_TYPE_TEXT, 'big', null, null, null, null);
        $table->add_field('embed_model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeindexed', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('cmid', XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        $table->add_index('courseid_contenthash', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'contenthash']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2025022600, 'local', 'ai_course_assistant');
    }

    // Note: versions 2026030701 through 2026030805 had no schema changes
    // and do not need savepoints. Moodle handles version bumps without them.

    if ($oldversion < 2026030900) {
        // v1.1.0: Token usage tracking and cost estimation.
        // Add prompt_tokens, completion_tokens, model_name to the messages table.
        $table = new xmldb_table('local_ai_course_assistant_msgs');

        $field = new xmldb_field('prompt_tokens', XMLDB_TYPE_INTEGER, '10', null, false, null, null, 'tokens_used');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('completion_tokens', XMLDB_TYPE_INTEGER, '10', null, false, null, null, 'prompt_tokens');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('model_name', XMLDB_TYPE_CHAR, '100', null, false, null, null, 'completion_tokens');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026030900, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026030905) {
        // Create feedback table.
        $table = new xmldb_table('local_ai_course_assistant_feedback');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('rating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, null);
        $table->add_field('comment', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('browser', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('os', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('device', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('screen_size', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('user_agent', XMLDB_TYPE_CHAR, '500', null, null, null, null);
        $table->add_field('page_url', XMLDB_TYPE_CHAR, '500', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('courseid_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026030905, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026031200) {
        // Create surveys table.
        $table = new xmldb_table('local_ai_course_assistant_surveys');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('questions', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('courseid_active', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'active']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create survey responses table.
        $table = new xmldb_table('local_ai_course_assistant_survey_resp');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('surveyid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('question_index', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('answer', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('surveyid_fk', XMLDB_KEY_FOREIGN, ['surveyid'], 'local_ai_course_assistant_surveys', ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('surveyid_userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['surveyid', 'userid', 'courseid']);
        $table->add_index('courseid_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Seed the default global survey.
        if (!$DB->record_exists('local_ai_course_assistant_surveys', ['courseid' => 0])) {
            $now = time();
            $DB->insert_record('local_ai_course_assistant_surveys', (object) [
                'courseid' => 0,
                'title' => 'AI Tutor Experience Survey',
                'questions' => json_encode([
                    ['type' => 'multiple_choice', 'text' => 'How often did you use the AI tutor in this course?',
                     'options' => ['Daily', 'Several times per week', 'Once per week', 'Less than once per week', 'Never']],
                    ['type' => 'long_text', 'text' => 'How did interacting with the AI tutor impact your motivation or confidence in completing the course?'],
                    ['type' => 'long_text', 'text' => 'How did the AI tutor help you understand difficult ideas or lessons better?'],
                    ['type' => 'long_text', 'text' => 'Was the AI tutor a helpful part of your learning? Do you have any ideas to make it more useful or more trustworthy?'],
                    ['type' => 'rating', 'text' => 'Overall, how happy were you with the AI tutor?', 'min' => 1, 'max' => 5],
                ]),
                'active' => 1,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        upgrade_plugin_savepoint(true, 2026031200, 'local', 'ai_course_assistant');
    }

    // v3.0.2: Update default survey rating question to include scale labels.
    if ($oldversion < 2026031202) {
        $surveys = $DB->get_records('local_ai_course_assistant_surveys');
        foreach ($surveys as $survey) {
            $questions = json_decode($survey->questions, true);
            if (!is_array($questions)) {
                continue;
            }
            $changed = false;
            foreach ($questions as &$q) {
                if (($q['type'] ?? '') === 'rating' && strpos($q['text'], '1 = ') === false) {
                    $q['text'] = $q['text'] . ' (1 = not at all, 5 = very happy)';
                    $q['min_label'] = 'Not at all';
                    $q['max_label'] = 'Very happy';
                    $changed = true;
                }
            }
            unset($q);
            if ($changed) {
                $DB->set_field(
                    'local_ai_course_assistant_surveys',
                    'questions',
                    json_encode($questions),
                    ['id' => $survey->id]
                );
            }
        }
        upgrade_plugin_savepoint(true, 2026031202, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026031204) {
        // Create user testing task sets table.
        $table = new xmldb_table('local_ai_course_assistant_ut_tasks');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('tasks', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('external_url', XMLDB_TYPE_CHAR, '500', null, null, null, null);
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('courseid_active', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'active']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create user testing responses table.
        $table = new xmldb_table('local_ai_course_assistant_ut_resp');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('tasksetid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('task_index', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('rating', XMLDB_TYPE_INTEGER, '2', null, null, null, null);
        $table->add_field('answer', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('message_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('session_minutes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('tasksetid_fk', XMLDB_KEY_FOREIGN, ['tasksetid'], 'local_ai_course_assistant_ut_tasks', ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('tasksetid_userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['tasksetid', 'userid', 'courseid']);
        $table->add_index('courseid_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Seed the default global task set.
        if (!$DB->record_exists('local_ai_course_assistant_ut_tasks', ['courseid' => 0])) {
            $now = time();
            $DB->insert_record('local_ai_course_assistant_ut_tasks', (object) [
                'courseid' => 0,
                'title' => \local_ai_course_assistant\branding::str('usertesting_admin:default_title'),
                'tasks' => json_encode(\local_ai_course_assistant\usertesting_manager::default_tasks()),
                'external_url' => '',
                'active' => 1,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        upgrade_plugin_savepoint(true, 2026031204, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026031712) {
        $dbman = $DB->get_manager();

        // Create rubrics table.
        $table = new xmldb_table('local_ai_course_assistant_rubrics');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
            $table->add_field('criteria', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('courseid_type_active', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'type', 'active']);
            $dbman->create_table($table);
        }

        // Create practice_scores table.
        $table = new xmldb_table('local_ai_course_assistant_practice_scores');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('rubricid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('session_type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('scores', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('overall_score', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('ai_feedback', XMLDB_TYPE_TEXT);
            $table->add_field('session_duration', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('rubricid_fk', XMLDB_KEY_FOREIGN, ['rubricid'], 'local_ai_course_assistant_rubrics', ['id']);
            $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_index('userid_courseid_type', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid', 'session_type']);
            $table->add_index('courseid_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
            $dbman->create_table($table);
        }

        // Seed default rubrics.
        $now = time();
        if (!$DB->record_exists('local_ai_course_assistant_rubrics', ['courseid' => 0, 'type' => 'conversation'])) {
            $DB->insert_record('local_ai_course_assistant_rubrics', (object) [
                'courseid' => 0, 'type' => 'conversation',
                'title' => 'Conversation Practice Rubric',
                'criteria' => json_encode(\local_ai_course_assistant\rubric_manager::DEFAULT_CONVERSATION_CRITERIA),
                'active' => 1, 'timecreated' => $now, 'timemodified' => $now,
            ]);
        }
        if (!$DB->record_exists('local_ai_course_assistant_rubrics', ['courseid' => 0, 'type' => 'pronunciation'])) {
            $DB->insert_record('local_ai_course_assistant_rubrics', (object) [
                'courseid' => 0, 'type' => 'pronunciation',
                'title' => 'Pronunciation Practice Rubric',
                'criteria' => json_encode(\local_ai_course_assistant\rubric_manager::DEFAULT_PRONUNCIATION_CRITERIA),
                'active' => 1, 'timecreated' => $now, 'timemodified' => $now,
            ]);
        }

        upgrade_plugin_savepoint(true, 2026031712, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026031713) {
        $dbman = $DB->get_manager();

        // Fix embedding field type on chunks table (longtext → text).
        $table = new xmldb_table('local_ai_course_assistant_chunks');
        if ($dbman->table_exists($table)) {
            $field = new xmldb_field('embedding', XMLDB_TYPE_TEXT, null, null, null, null, null, 'contenthash');
            if ($dbman->field_exists($table, $field)) {
                $dbman->change_field_type($table, $field);
            }
        }

        // Make userid_courseid index unique on convs table to prevent race condition duplicates.
        $table = new xmldb_table('local_ai_course_assistant_convs');
        $index = new xmldb_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if ($dbman->index_exists($table, $index)) {
            // Remove duplicates before making index unique — keep the oldest conversation per user+course.
            $dupes = $DB->get_records_sql(
                "SELECT MIN(id) AS keepid, userid, courseid
                   FROM {local_ai_course_assistant_convs}
               GROUP BY userid, courseid
                 HAVING COUNT(*) > 1"
            );
            foreach ($dupes as $dupe) {
                // Move orphaned messages from duplicate conversations to the kept one.
                $dupconvids = $DB->get_fieldset_select(
                    'local_ai_course_assistant_convs',
                    'id',
                    'userid = ? AND courseid = ? AND id > ?',
                    [$dupe->userid, $dupe->courseid, $dupe->keepid]
                );
                if (!empty($dupconvids)) {
                    [$insql, $inparams] = $DB->get_in_or_equal($dupconvids);
                    $DB->execute(
                        "UPDATE {local_ai_course_assistant_msgs} SET conversationid = ? WHERE conversationid $insql",
                        array_merge([$dupe->keepid], $inparams)
                    );
                }
                $DB->delete_records_select(
                    'local_ai_course_assistant_convs',
                    'userid = ? AND courseid = ? AND id > ?',
                    [$dupe->userid, $dupe->courseid, $dupe->keepid]
                );
            }
            $dbman->drop_index($table, $index);
        }
        $index = new xmldb_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026031713, 'local', 'ai_course_assistant');
    }

    // v3.4.0: Analytics expansion — new columns on msgs, new tables for ratings and keywords.
    if ($oldversion < 2026033001) {
        // Add interaction_type column to msgs table.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field('interaction_type', XMLDB_TYPE_CHAR, '20', null, null, null, 'chat', 'provider');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add cmid column to msgs table.
        $field = new xmldb_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'interaction_type');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add indexes for analytics queries.
        $index = new xmldb_index('courseid_interaction_type', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'interaction_type']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        $index = new xmldb_index('courseid_cmid', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'cmid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Create msg_ratings table (per-message thumbs up/down + hallucination flags).
        $table = new xmldb_table('local_ai_course_assistant_msg_ratings');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('messageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('rating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, null);
        $table->add_field('is_hallucination', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('comment', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('messageid_fk', XMLDB_KEY_FOREIGN_UNIQUE, ['messageid'], 'local_ai_course_assistant_msgs', ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('courseid_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
        $table->add_index('rating', XMLDB_INDEX_NOTUNIQUE, ['rating']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create keywords table (cached keyword extraction for thematic analysis).
        $table = new xmldb_table('local_ai_course_assistant_keywords');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('keyword', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('frequency', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('category', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'concept');
        $table->add_field('period_start', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('period_end', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('courseid_period', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'period_start']);
        $table->add_index('keyword_courseid', XMLDB_INDEX_NOTUNIQUE, ['keyword', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026033001, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026041600) {
        // 3.5.0 introduces a new setting, default_course_mode, that controls
        // whether SOLA shows on a course when no per-course override is set.
        // New installs default to 'per_course' (opt-in) for a sane first-run
        // experience. Existing sites are set to 'all' here to preserve their
        // current behaviour — SOLA keeps appearing on every course unless it
        // was explicitly disabled via the Analytics toggle.
        if (get_config('local_ai_course_assistant', 'default_course_mode') === false) {
            set_config('default_course_mode', 'all', 'local_ai_course_assistant');
        }
        upgrade_plugin_savepoint(true, 2026041600, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026041802) {
        $dbman = $DB->get_manager();

        $table = new xmldb_table('local_ai_course_assistant_profiles');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('profile_summary', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026041802, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026042400) {
        $dbman = $DB->get_manager();

        $objstable = new xmldb_table('local_ai_course_assistant_objs');
        if (!$dbman->table_exists($objstable)) {
            $objstable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $objstable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $objstable->add_field('sortorder', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '0');
            $objstable->add_field('code', XMLDB_TYPE_CHAR, '40', null, null, null, null);
            $objstable->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
            $objstable->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $objstable->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'manual');
            $objstable->add_field('external_ref', XMLDB_TYPE_CHAR, '64', null, null, null, null);
            $objstable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $objstable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $objstable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $objstable->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $objstable->add_index('courseid_sortorder', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'sortorder']);
            $dbman->create_table($objstable);
        }

        $attstable = new xmldb_table('local_ai_course_assistant_obj_att');
        if (!$dbman->table_exists($attstable)) {
            $attstable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $attstable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $attstable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $attstable->add_field('objectiveid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $attstable->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'quiz');
            $attstable->add_field('msgid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $attstable->add_field('iscorrect', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $attstable->add_field('weight', XMLDB_TYPE_NUMBER, '5,2', null, XMLDB_NOTNULL, null, '1.00');
            $attstable->add_field('confidence', XMLDB_TYPE_NUMBER, '5,2', null, null, null, null);
            $attstable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $attstable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $attstable->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $attstable->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $attstable->add_key(
                'objectiveid_fk',
                XMLDB_KEY_FOREIGN,
                ['objectiveid'],
                'local_ai_course_assistant_objs',
                ['id']
            );
            $attstable->add_index(
                'userid_objective_time',
                XMLDB_INDEX_NOTUNIQUE,
                ['userid', 'objectiveid', 'timecreated']
            );
            $attstable->add_index(
                'courseid_time',
                XMLDB_INDEX_NOTUNIQUE,
                ['courseid', 'timecreated']
            );
            $dbman->create_table($attstable);
        }

        upgrade_plugin_savepoint(true, 2026042400, 'local', 'ai_course_assistant');
    }

    // v3.9.22: spaced-repetition flashcards table.
    if ($oldversion < 2026042406) {
        $table = new xmldb_table('local_ai_course_assistant_flashcards');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('question', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('answer', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('ease', XMLDB_TYPE_NUMBER, '5,2', null, XMLDB_NOTNULL, null, '2.50');
            $table->add_field('interval_days', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('repetitions', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('next_review', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index(
                'user_course_review',
                XMLDB_INDEX_NOTUNIQUE,
                ['userid', 'courseid', 'next_review']
            );
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026042406, 'local', 'ai_course_assistant');
    }

    // v3.9.24: prereq_ids column on objs table (prerequisite gap detection).
    if ($oldversion < 2026042408) {
        $table = new xmldb_table('local_ai_course_assistant_objs');
        $field = new xmldb_field(
            'prereq_ids',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'external_ref'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026042408, 'local', 'ai_course_assistant');
    }

    // v4.0 / M5: optional objectiveid column on flashcards. When the card
    // generator can match a card to a course objective, the SM-2 scheduler
    // halves the next interval for cards whose objective is currently weak,
    // surfacing them earlier than vanilla SM-2 would. Untagged cards (NULL)
    // fall back to vanilla SM-2 — backwards-compatible.
    if ($oldversion < 2026042700) {
        $table = new xmldb_table('local_ai_course_assistant_flashcards');
        $field = new xmldb_field(
            'objectiveid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'cmid'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026042700, 'local', 'ai_course_assistant');
    }

    // v4.2.0: multiple Learning Radar scheduled queries (replaces the single
    // metaai_cron_* config). Existing single-schedule config is migrated into
    // the first row of the new table.
    if ($oldversion < 2026042800) {
        $table = new xmldb_table('local_ai_course_assistant_radar_sched');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
            $table->add_field('query', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
            $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
            $table->add_field('frequency', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'weekly');
            $table->add_field('recipient_email', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('slack_webhook', XMLDB_TYPE_CHAR, '500', null, null, null, null);
            $table->add_field('teams_webhook', XMLDB_TYPE_CHAR, '500', null, null, null, null);
            $table->add_field('format', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'text');
            $table->add_field('courseids', XMLDB_TYPE_CHAR, '500', null, null, null, null);
            $table->add_field('filterprovider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
            $table->add_field('range_days', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $table->add_field('last_run', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('last_status', XMLDB_TYPE_CHAR, '20', null, null, null, null);
            $table->add_field('last_error', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('creator', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('creator_fk', XMLDB_KEY_FOREIGN, ['creator'], 'user', ['id']);
            $table->add_index('enabled_frequency', XMLDB_INDEX_NOTUNIQUE, ['enabled', 'frequency']);
            $dbman->create_table($table);
        }

        // Migrate the legacy single-schedule config into the new table if a
        // query was configured. metaai_cron_enabled determines whether the
        // imported row is enabled. Keep the config rows intact so a downgrade
        // would still work without losing the schedule definition.
        $legacyquery = get_config('local_ai_course_assistant', 'metaai_cron_query');
        if (!empty($legacyquery)) {
            $existing = $DB->count_records('local_ai_course_assistant_radar_sched');
            if ($existing === 0) {
                $admin = get_admin();
                $now = time();
                $row = new \stdClass();
                $row->name = 'Legacy scheduled report';
                $row->query = (string) $legacyquery;
                $row->provider = (string) (get_config('local_ai_course_assistant', 'metaai_cron_provider') ?: '');
                $row->model = (string) (get_config('local_ai_course_assistant', 'metaai_cron_model') ?: '');
                $row->frequency = (string) (get_config('local_ai_course_assistant', 'metaai_cron_frequency') ?: 'weekly');
                $row->recipient_email = (string) (get_config('local_ai_course_assistant', 'metaai_cron_email') ?: '');
                $row->format = (string) (get_config('local_ai_course_assistant', 'metaai_cron_format') ?: 'text');
                $row->courseids = (string) (get_config('local_ai_course_assistant', 'metaai_cron_courseids') ?: '');
                $row->filterprovider = (string) (get_config('local_ai_course_assistant', 'metaai_cron_filterprovider') ?: '');
                $row->enabled = (int) (get_config('local_ai_course_assistant', 'metaai_cron_enabled') ?: 0);
                $row->creator = (int) $admin->id;
                $row->timecreated = $now;
                $row->timemodified = $now;
                $DB->insert_record('local_ai_course_assistant_radar_sched', $row);
            }
        }

        upgrade_plugin_savepoint(true, 2026042800, 'local', 'ai_course_assistant');
    }

    // v4.5.0: clear stale legacy "force off" overrides on per-course pedagogy
    // toggles. Pre-v4.5.0, these stored '0' on every form save (default
    // checkbox-unchecked state), so upgrading installs would have most
    // courses pinned to "force off" and the new global defaults would not
    // take effect. Delete every per-course key whose value is '0' for the
    // six pedagogy features. '1' rows (deliberate force-on) and absent rows
    // (already inherit) are untouched.
    if ($oldversion < 2026042920) {
        $features = [
            'mastery_enabled',
            'socratic_mode',
            'worked_examples_enabled',
            'flashcards_enabled',
            'code_sandbox_enabled',
            'essay_feedback_enabled',
        ];
        // Use the configuration API rather than touching the config_plugins
        // table directly: read all plugin settings once, then unset each
        // matching "force off" per-course key via unset_config().
        $settings = (array) get_config('local_ai_course_assistant');
        foreach ($features as $feature) {
            $prefix = $feature . '_course_';
            foreach ($settings as $name => $value) {
                if (strpos($name, $prefix) === 0 && (string) $value === '0') {
                    unset_config($name, 'local_ai_course_assistant');
                }
            }
        }
        upgrade_plugin_savepoint(true, 2026042920, 'local', 'ai_course_assistant');
    }

    // v4.8.0: needs-review queue resolution table.
    if ($oldversion < 2026043010) {
        $table = new xmldb_table('local_ai_course_assistant_review_res');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('sourceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('resolved_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('resolved_by_fk', XMLDB_KEY_FOREIGN, ['resolved_by'], 'user', ['id']);
            $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_index('source_sourceid', XMLDB_INDEX_UNIQUE, ['source', 'sourceid']);
            $table->add_index('courseid_timecreated', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026043010, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026043030) {
        // v4.10.0: talking-avatar streaming session log + per-minute cost.
        $table = new xmldb_table('local_ai_course_assistant_avatar_sess');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('provider', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('persona_id', XMLDB_TYPE_CHAR, '255', null, null);
            $table->add_field('upstream_session_id', XMLDB_TYPE_CHAR, '255', null, null);
            $table->add_field('started_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('ended_at', XMLDB_TYPE_INTEGER, '10', null, null);
            $table->add_field('duration_sec', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('est_cost_usd', XMLDB_TYPE_NUMBER, '10, 4', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'open');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_index('course_started', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'started_at']);
            $table->add_index('upstream_session', XMLDB_INDEX_NOTUNIQUE, ['provider', 'upstream_session_id']);
            $table->add_index('open_sessions', XMLDB_INDEX_NOTUNIQUE, ['ended_at', 'started_at']);
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026043030, 'local', 'ai_course_assistant');
    }

    // v5.2.0 (2026050600): per-quiz assistance level table.
    if ($oldversion < 2026050600) {
        $table = new xmldb_table('local_ai_course_assistant_quiz_cfg');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('assistance_level', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'default');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_key('cmid_fk_uniq', XMLDB_KEY_FOREIGN_UNIQUE, ['cmid'], 'course_modules', ['id']);
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026050600, 'local', 'ai_course_assistant');
    }

    // v5.3.0 (2026050700): empathetic communications + carryover memory.
    // Adds learner_goals, streak, learner_memory, struggle_signal, and
    // outreach_log tables. Struggle classifier writes private memory
    // notes (never email). Milestones email through outreach_sender.
    if ($oldversion < 2026050700) {
        // Goals.
        $table = new xmldb_table('local_ai_course_assistant_learner_goals');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('q1_answer', XMLDB_TYPE_TEXT, null, null, null);
            $table->add_field('q2_answer', XMLDB_TYPE_TEXT, null, null, null);
            $table->add_field('q3_answer', XMLDB_TYPE_TEXT, null, null, null);
            $table->add_field('consented_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('dismissed_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_key('user_course_uniq', XMLDB_KEY_UNIQUE, ['userid', 'courseid']);
            $dbman->create_table($table);
        }

        // Streak.
        $table = new xmldb_table('local_ai_course_assistant_streak');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('current_streak_days', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('longest_streak_days', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('last_active_date', XMLDB_TYPE_CHAR, '10', null, null, null, null);
            $table->add_field('last_milestone_kind', XMLDB_TYPE_CHAR, '20', null, null, null, null);
            $table->add_field('last_milestone_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_key('user_course_streak_uniq', XMLDB_KEY_UNIQUE, ['userid', 'courseid']);
            $dbman->create_table($table);
        }

        // Learner memory (carryover personalisation across sessions).
        $table = new xmldb_table('local_ai_course_assistant_learner_memory');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('notes_json', XMLDB_TYPE_TEXT, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk_mem', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('courseid_fk_mem', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_key('user_course_mem_uniq', XMLDB_KEY_UNIQUE, ['userid', 'courseid']);
            $dbman->create_table($table);
        }

        // Struggle signal.
        $table = new xmldb_table('local_ai_course_assistant_struggle_signal');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('session_id', XMLDB_TYPE_CHAR, '64', null, null, null, null);
            $table->add_field('topic_hint', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('stage1_score', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('stage2_label', XMLDB_TYPE_CHAR, '20', null, null, null, null);
            $table->add_field('followup_sent_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk_strug', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('courseid_fk_strug', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_index('user_course_session', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid', 'session_id']);
            $table->add_index('time_label', XMLDB_INDEX_NOTUNIQUE, ['timecreated', 'stage2_label']);
            $dbman->create_table($table);
        }

        // Outreach log.
        $table = new xmldb_table('local_ai_course_assistant_outreach_log');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('channel', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL);
            $table->add_field('trigger_reason', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $table->add_field('message_id', XMLDB_TYPE_CHAR, '80', null, null, null, null);
            $table->add_field('timesent', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('userid_fk_out', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_index('user_time_outreach', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timesent']);
            $table->add_index('channel_time', XMLDB_INDEX_NOTUNIQUE, ['channel', 'timesent']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026050700, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026050837) {
        // v5.3.37: lower the default mastery_threshold from 0.85 to 0.75.
        // The previous default (0.85) was mathematically unreachable given
        // the PRIOR_ALPHA/BETA=2/2 + DEFAULT_WINDOW=8 combination — the
        // best achievable score is ≈ 0.79, so no learner could ever reach
        // `mastered` status with the default settings. The new 0.75
        // default crosses on 5 perfect attempts.
        //
        // Only update the stored value when it equals the legacy default
        // (or is unset). Admin customisations other than 0.85 are left
        // alone. Callers who explicitly set 0.85 ARE migrated; that is
        // intentional since 0.85 produced the unreachable-mastery bug.
        $stored = get_config('local_ai_course_assistant', 'mastery_threshold');
        if ($stored === false || $stored === '' || (string) $stored === '0.85') {
            set_config('mastery_threshold', '0.75', 'local_ai_course_assistant');
        }

        upgrade_plugin_savepoint(true, 2026050837, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026050843) {
        // v5.4.3: per-recipient email opt-out table. Stores (email,
        // optout_type) pairs so SOLA can suppress sends for admins / staff /
        // learners who have unsubscribed from a specific email family. The
        // unique key on (email, optout_type) makes "is opted out?" a single
        // record_exists call and idempotent re-record on duplicate links.
        $table = new xmldb_table('local_ai_course_assistant_email_optout');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('email', XMLDB_TYPE_CHAR, '190', null, XMLDB_NOTNULL);
            $table->add_field('optout_type', XMLDB_TYPE_CHAR, '60', null, XMLDB_NOTNULL);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('email_type_uniq', XMLDB_KEY_UNIQUE, ['email', 'optout_type']);
            $table->add_index('userid_idx', XMLDB_INDEX_NOTUNIQUE, ['userid']);
            $table->add_index('optout_type_idx', XMLDB_INDEX_NOTUNIQUE, ['optout_type']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026050843, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026051246) {
        // v5.4.6: instrument rag_retriever latency.
        // Add a nullable rag_latency_ms column to the messages table so we
        // can spot courses approaching the chunk-count threshold where the
        // in-PHP cosine-similarity loop starts to degrade (~3,000 chunks).
        // Null means RAG didn't run for this turn (off, not used, or pre-v5.4.6 row).
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field(
            'rag_latency_ms',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'cmid'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026051246, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026060100) {
        // v5.7.0: cross-course mastery rollup. Precomputed link table pairing
        // objectives in different courses judged to be the same competency.
        $table = new xmldb_table('local_ai_course_assistant_obj_links');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('objectiveida', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('objectiveidb', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('method', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
            $table->add_field('score', XMLDB_TYPE_NUMBER, '5, 4', null, XMLDB_NOTNULL, null, '1.0000');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key(
                'objectiveida_fk',
                XMLDB_KEY_FOREIGN,
                ['objectiveida'],
                'local_ai_course_assistant_objs',
                ['id']
            );
            $table->add_key(
                'objectiveidb_fk',
                XMLDB_KEY_FOREIGN,
                ['objectiveidb'],
                'local_ai_course_assistant_objs',
                ['id']
            );
            $table->add_key('pair_uniq', XMLDB_KEY_UNIQUE, ['objectiveida', 'objectiveidb']);
            // objectiveidb is already indexed by its foreign key; no extra index.
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026060100, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026060900) {
        // v5.11.0: wire the previously-orphaned mastery_classifier_model setting
        // by adding a paired mastery_classifier_provider. Default 'openai' lets
        // the classifier route to gpt-4o-mini (saving ~$220/mo at 100k MAU vs
        // running on the chat tier). Only set if unset; never overwrite admin choice.
        $existing = get_config('local_ai_course_assistant', 'mastery_classifier_provider');
        if ($existing === false || $existing === '') {
            set_config('mastery_classifier_provider', 'openai', 'local_ai_course_assistant');
        }

        upgrade_plugin_savepoint(true, 2026060900, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026061000) {
        // v6.0.1: add composite (role, timecreated) index on the msgs table so
        // the v6.0.0 cost_anomaly_check daily scan does not turn into a full
        // table scan at scale. The detector queries WHERE m.role='assistant'
        // AND m.timecreated >= :daystart AND m.timecreated < :dayend; without
        // this index the planner falls back to a scan that grows linearly
        // with corpus size.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $index = new xmldb_index('role_timecreated', XMLDB_INDEX_NOTUNIQUE, ['role', 'timecreated']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026061000, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026061001) {
        // v6.1.0: persist per-call cached-token counts. v5.11.0 captured
        // OpenAI's prompt_tokens_details.cached_tokens (and Claude's
        // cache_read_input_tokens) in the provider layer but never wrote
        // them to the DB, so the cache-hit visibility feature was
        // unobservable in token analytics. One nullable int column.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field(
            'cached_tokens',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'rag_latency_ms'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026061001, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026061014) {
        // v6.6.0: composite (courseid, role, timecreated) index on msgs.
        // Analytics, spend-guard, and the cost-anomaly task all filter on
        // courseid + role + a timecreated range; the prior single-column
        // courseid index forced a range scan over the whole course's rows for
        // the time filter, which degrades badly at production scale.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $index = new xmldb_index(
            'courseid_role_timecreated',
            XMLDB_INDEX_NOTUNIQUE,
            ['courseid', 'role', 'timecreated']
        );
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026061014, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026061500) {
        // v6.7.0 (Soapbox): optional JSON metadata column on practice scores.
        // Soapbox stores the learner-chosen name/topic/target-time blob here
        // (never audio or transcript text) so the speech-history list can label
        // and filter past attempts. Nullable text; pre-existing rows stay NULL.
        $table = new xmldb_table('local_ai_course_assistant_practice_scores');
        $field = new xmldb_field(
            'session_meta',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'session_duration'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026061500, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026071001) {
        // v6.8.12 (Soapbox video): the per-assignment framework tables. Video/
        // audio presentation assignments, their student-selectable topics, and
        // the per-attempt recording rows (video auto-deleted after retention;
        // transcript and score kept). Created only when absent so a fresh
        // install (which gets them from install.xml) is untouched.

        // Assignments.
        $table = new xmldb_table('local_ai_course_assistant_sbx_assign');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('intro', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('introformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('ptype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'informative');
        $table->add_field('mode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'video');
        $table->add_field('min_seconds', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '300');
        $table->add_field('max_seconds', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '420');
        $table->add_field('max_attempts', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('stored_attempts', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '2');
        $table->add_field('rubricid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('speaking_level', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('visible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid_fk_sbxa', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_key(
            'rubricid_fk_sbxa',
            XMLDB_KEY_FOREIGN,
            ['rubricid'],
            'local_ai_course_assistant_rubrics',
            ['id']
        );
        $table->add_index('course_visible', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'visible']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Topics.
        $table = new xmldb_table('local_ai_course_assistant_sbx_topic');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('assignid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('instructions', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('instructionsformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('pdf_itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key(
            'assignid_fk_sbxt',
            XMLDB_KEY_FOREIGN,
            ['assignid'],
            'local_ai_course_assistant_sbx_assign',
            ['id']
        );
        $table->add_index('assign_sort', XMLDB_INDEX_NOTUNIQUE, ['assignid', 'sortorder']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Recordings.
        $table = new xmldb_table('local_ai_course_assistant_sbx_rec');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('assignid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('topicid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('mode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'video');
        $table->add_field('storage_key', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('duration_seconds', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('size_bytes', XMLDB_TYPE_INTEGER, '19', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'uploading');
        $table->add_field('transcript', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('scoreid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('expires_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key(
            'assignid_fk_sbxr',
            XMLDB_KEY_FOREIGN,
            ['assignid'],
            'local_ai_course_assistant_sbx_assign',
            ['id']
        );
        $table->add_key('userid_fk_sbxr', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key(
            'scoreid_fk_sbxr',
            XMLDB_KEY_FOREIGN,
            ['scoreid'],
            'local_ai_course_assistant_practice_scores',
            ['id']
        );
        $table->add_index('assign_user', XMLDB_INDEX_NOTUNIQUE, ['assignid', 'userid']);
        $table->add_index('status_expires', XMLDB_INDEX_NOTUNIQUE, ['status', 'expires_at']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026071001, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026071010) {
        // v6.8.21 (Soapbox slides, Phase 2): a slides flag on the assignment and
        // the deck key + slide-advance timeline on the recording.
        $table = new xmldb_table('local_ai_course_assistant_sbx_assign');
        $field = new xmldb_field(
            'slides_enabled',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'speaking_level'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_ai_course_assistant_sbx_rec');
        $field = new xmldb_field(
            'deck_key',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'transcript'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field(
            'slide_timeline',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'deck_key'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026071010, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026071100) {
        // v6.8.29: partial-credit (continuous) mastery observations. A nullable
        // score column on obj_att; when set (0-1) it contributes fractionally to
        // the mastery estimate instead of the binary iscorrect.
        $table = new xmldb_table('local_ai_course_assistant_obj_att');
        $field = new xmldb_field(
            'score',
            XMLDB_TYPE_NUMBER,
            '4, 3',
            null,
            null,
            null,
            null,
            'confidence'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026071100, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026071102) {
        // v6.8.31 (Soapbox slide vision, Phase 2 issue 15): a per-assignment flag
        // enabling an optional gpt-4o-mini vision pass over the rendered slide
        // images for visual-design feedback. Off by default; also gated on the
        // site soapbox_slide_vision toggle.
        $table = new xmldb_table('local_ai_course_assistant_sbx_assign');
        $field = new xmldb_field(
            'slide_vision',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'slides_enabled'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026071102, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026080300) {
        // Packed float32 vectors alongside the JSON `embedding` column.
        // Measured on dev: decoding 793 chunks took 262 ms from JSON versus
        // 65 ms from packed binary (4x), and storage fell from 22.3 MB to
        // 4.6 MB (4.8x). There is no precision cost -- the embeddings are
        // already float32, so a round trip through pack('g*') reproduces
        // every element exactly and cosine scores are bit-identical.
        //
        // The JSON column is deliberately left in place and still written, so
        // this release can be rolled back without a reindex. Backfill is a
        // separate, resumable step (admin/cli/backfill_embedding_bin.php)
        // rather than an upgrade-time loop, because converting a large
        // catalog inside the upgrade would block the site.
        $table = new xmldb_table('local_ai_course_assistant_chunks');
        $field = new xmldb_field(
            'embedding_bin',
            XMLDB_TYPE_BINARY,
            null,
            null,
            null,
            null,
            null,
            'embedding'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026080300, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082000) {
        // v7.0.0: drop three settings that were registered but never read.
        //
        //   failover_timeout_voice        — voice failover was never wired up;
        //                                   the value was also remotely settable
        //                                   via a signed policy bundle.
        //   talking_avatar_provider_url   — v4.8.1 placeholders whose documented
        //   talking_avatar_provider_api_key  upgrade fallback looked up a
        //                                   different config name and so could
        //                                   never fire.
        //
        // Unsetting rather than leaving them costs nothing and stops a stale
        // credential sitting in config for a field that no longer exists. This
        // is not guarded on existence because unset_config() is a no-op for a
        // key that is already absent, so a partial rerun is safe.
        foreach (
            [
                'failover_timeout_voice',
                'talking_avatar_provider_url',
                'talking_avatar_provider_api_key',
            ] as $orphan
        ) {
            unset_config($orphan, 'local_ai_course_assistant');
        }

        upgrade_plugin_savepoint(true, 2026082000, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082001) {
        // v7.0.0 re-tag: settings.php titles and descriptions moved from
        // hardcoded English into lang strings. No schema or config change — the
        // version bump exists so sites already running 2026082000 pick up the
        // new language files, which Moodle only re-reads on upgrade.
        upgrade_plugin_savepoint(true, 2026082001, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082002) {
        // v7.0.0 re-tag: analytics no longer hides hidden courses, and the demo
        // seeder now enables the assistant on the course it creates. No schema
        // or config change; the bump exists so installs already on 2026082001
        // re-read the language files, which gained one string.
        upgrade_plugin_savepoint(true, 2026082002, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082200) {
        // v7.0.3: record how each chunk's packed vector is encoded.
        //
        // Nullable with no default, deliberately. Every existing row holds
        // float32 in embedding_bin, and null is read as float by
        // embedding_compat::normalize_dtype(), so existing indexes keep scoring
        // without a backfill. Writing a default of 'float' across a
        // hundred-thousand-row table would be a long UPDATE that buys nothing.
        $table = new xmldb_table('local_ai_course_assistant_chunks');
        $field = new xmldb_field(
            'embed_dtype',
            XMLDB_TYPE_CHAR,
            '10',
            null,
            null,
            null,
            null,
            'embed_model'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026082200, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082500) {
        // v7.0.6: migrate saved conversation-starter config.
        //
        // Two changes, both applied ONLY where the site is still on the
        // superseded default, so an admin who wrote their own copy keeps it:
        //
        //  1. study-plan's prompt asked the assistant to open with two
        //     questions. Learners who opened with that chip bounced at 43.9%
        //     against 24.2% for learners who typed their own question
        //     (measured on learn.saylor.org, 90 days to 2026-08-24, and
        //     replicated on degrees.saylor.org). The new copy proposes a plan
        //     first and asks afterwards.
        //
        //  2. help-page gains conditional='activity' so it is not offered on
        //     the course home page, where its {page} placeholder expands to
        //     the whole course name and the answer is a catalog summary.
        //
        // Sites that never touched starters have no stored value and simply
        // pick up the new get_defaults(); nothing to migrate there.
        $saved = get_config('local_ai_course_assistant', 'custom_starters');
        if (!empty($saved)) {
            $starters = json_decode($saved, true);
            if (is_array($starters)) {
                $oldstudyplan = "I'd like to plan my current study session. Please ask me: "
                    . '(1) what I want to accomplish today, and (2) how much time I have '
                    . "available. If we've discussed a study plan before, build on it.";
                $newstudyplan = 'Suggest a focused plan for my study session in this course '
                    . 'right now. Propose a concrete first step and a realistic 30-minute '
                    . 'sequence based on where I am in the course, and cite the specific '
                    . 'activities to work through. Then ask if I want to adjust the time '
                    . 'or the focus.';

                $changed = false;
                foreach ($starters as $i => $starter) {
                    $key = $starter['key'] ?? '';
                    if ($key === 'study-plan'
                            && trim((string) ($starter['prompt'] ?? '')) === $oldstudyplan) {
                        $starters[$i]['prompt'] = $newstudyplan;
                        $changed = true;
                    }
                    if ($key === 'help-page' && (string) ($starter['conditional'] ?? '') === '') {
                        $starters[$i]['conditional'] = 'activity';
                        $changed = true;
                    }
                }

                if ($changed) {
                    set_config(
                        'custom_starters',
                        json_encode($starters),
                        'local_ai_course_assistant'
                    );
                }
            }
        }

        upgrade_plugin_savepoint(true, 2026082500, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082501) {
        // v7.1.0 introduces the quiz lock. Nothing to migrate: quiz_lock_enabled
        // defaults to on in code when unset, and quiz_cfg rows are untouched --
        // an explicit per-quiz 'full' still opts that quiz out. The behaviour
        // change is documented in the release notes rather than encoded here.
        upgrade_plugin_savepoint(true, 2026082501, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082600) {
        // v7.1.1: make two questions answerable that were previously only
        // answerable by inference.
        //
        // stream_outcome — 9.5% of conversations contain a turn where the learner
        // asked and no reply was stored. Until now a provider error and a learner
        // closing the tab mid-answer produced byte-identical evidence: no row at
        // all. Nullable, so every pre-existing row stays honestly unknown rather
        // than being back-filled with a guess.
        //
        // chunk_count / top_score — whether retrieval found anything was being
        // inferred from prompt_tokens, a proxy that turned out to be invalid
        // because different providers report that field differently.
        $table = new xmldb_table('local_ai_course_assistant_msgs');

        $fields = [
            new xmldb_field('stream_outcome', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'cached_tokens'),
            new xmldb_field('chunk_count', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'stream_outcome'),
            new xmldb_field('top_score', XMLDB_TYPE_NUMBER, '10, 6', null, null, null, null, 'chunk_count'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_plugin_savepoint(true, 2026082600, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082700) {
        // v7.2.0 is the Marketplace review remediation: removals, a backup/
        // restore implementation, template and AMD migrations, and string
        // extraction. No schema change of its own.
        //
        // One tidy-up: the self-updater's settings are gone with the feature, so
        // their stored values are dead weight. github_token in particular held a
        // credential for a feature that no longer exists, and leaving it in
        // config_plugins would keep it on disk indefinitely.
        foreach (['github_token', 'update_link', 'updates_heading'] as $dead) {
            unset_config($dead, 'local_ai_course_assistant');
        }

        upgrade_plugin_savepoint(true, 2026082700, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082800) {
        // v7.2.1: raise the system-prompt character budget for sites still on
        // the old default.
        //
        // A stock prompt with retrieval on measures about 23,800 characters, so
        // the previous 12,000 default could never hold it: the assembler dropped
        // or truncated sections on every single turn. Combined with course
        // content being charged to the wrong budget bucket (see
        // context_builder::build_system_prompt), retrieved passages were cut out
        // of the prompt entirely while the model was still instructed to cite
        // them, and it cited passages it had never been shown.
        //
        // Only sites still sitting on the literal old default are moved. An
        // admin who deliberately tuned this -- down for cost, or up already --
        // keeps their value; raising a configured budget would change their spend
        // without asking.
        $budget = get_config('local_ai_course_assistant', 'prompt_budget_chars');
        if ((string) $budget === '12000') {
            set_config('prompt_budget_chars', 24000, 'local_ai_course_assistant');
        }

        upgrade_plugin_savepoint(true, 2026082800, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026082802) {
        // v7.2.3: raise the prompt budget again, 24,000 -> 36,000.
        //
        // The 24,000 figure was measured against a stock prompt at the default
        // retrieval depth and cleared it by about 200 characters. On real turns
        // that margin was 46 characters and roughly a third of the retrieved
        // course material was being discarded -- the exact payload the release
        // before it existed to deliver.
        //
        // As before, only sites still sitting on the previous default are moved.
        // An admin who tuned this keeps their value.
        $budget = get_config('local_ai_course_assistant', 'prompt_budget_chars');
        if ((string) $budget === '24000') {
            set_config('prompt_budget_chars', 36000, 'local_ai_course_assistant');
        }

        upgrade_plugin_savepoint(true, 2026082802, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026090400) {
        // v7.3.0 (F31): create the per-course spend cap column that
        // spend_guard::get_cap() has been reading since v5.13.
        //
        // The read was `$coursecfg['spend_cap_monthly']` against
        // course_config_manager::get_effective_config(), which returns exactly six
        // keys -- provider, apikey, model, apibaseurl, systemprompt, temperature.
        // spend_cap_monthly was never one of them, there was no column to hold it
        // and no UI to set it, so the branch was unreachable and every course fell
        // through to the site-wide default. A per-course cap could be documented,
        // expected and believed in, and it did nothing.
        $table = new xmldb_table('local_ai_course_assistant_course_cfg');
        $field = new xmldb_field(
            'spend_cap_monthly',
            XMLDB_TYPE_NUMBER,
            '10, 2',
            null,
            null,
            null,
            null,
            'temperature'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026090400, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026090500) {
        // v7.3.1 (F11): remove the chat attachment feature.
        //
        // The paperclip shipped enabled by default and could never work: the
        // endpoint amd/src/repository.js posted to,
        // /local/ai_course_assistant/upload_attachment.php, does not exist in
        // the plugin and never has. Learners saw a control that failed every
        // time. The settings are dropped here so they stop appearing in
        // config_log and in the settings export.
        unset_config('allow_student_attachments', 'local_ai_course_assistant');
        unset_config('attachment_max_size_mb', 'local_ai_course_assistant');
        unset_config('attachment_allowed_types', 'local_ai_course_assistant');

        // sse.php would promote a client-supplied draftitemid into the
        // permanent message_attachments area, so a crafted request could leave
        // files behind even though the UI upload path was dead. Those files are
        // now unreachable (the pluginfile handler is gone) and were never
        // covered by the privacy provider's export or erasure paths, so leaving
        // them would be orphaned learner data with no way to see or delete it.
        $fs = get_file_storage();
        $deleted = 0;
        $areas = $DB->get_records_sql(
            "SELECT DISTINCT contextid
               FROM {files}
              WHERE component = :component AND filearea = :filearea",
            ['component' => 'local_ai_course_assistant', 'filearea' => 'message_attachments']
        );
        foreach ($areas as $area) {
            $fs->delete_area_files((int) $area->contextid, 'local_ai_course_assistant', 'message_attachments');
            $deleted++;
        }
        if ($deleted > 0) {
            mtrace("local_ai_course_assistant: removed orphaned chat attachments in {$deleted} context(s)");
        }

        upgrade_plugin_savepoint(true, 2026090500, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026090700) {
        // v7.3.3 (F25): mark dry-run outreach rows so they never trip the
        // 7-day cooldown or burn a milestone. The insert was identical in both
        // modes apart from a message_id prefix that nothing ever read: a
        // dry-run row armed the real cooldown, and a dry-run "send" returning
        // true drove streak_tracker::mark_sent(), which is terminal -- so every
        // learner who crossed a milestone while the admin previewed in dry-run
        // mode lost that email permanently. The setting's own description said
        // to use dry-run "to verify the cooldown and consent logic before
        // going live", which is precisely the trap.
        $table = new xmldb_table('local_ai_course_assistant_outreach_log');
        $field = new xmldb_field('dryrun', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'timesent');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Backfill: dry-run rows are identifiable by their message_id prefix.
        $DB->execute(
            "UPDATE {local_ai_course_assistant_outreach_log}
                SET dryrun = 1
              WHERE " . $DB->sql_like('message_id', ':pfx'),
            ['pfx' => 'dryrun_%']
        );
        upgrade_plugin_savepoint(true, 2026090700, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026091000) {
        // v7.4.0: the no-deploy model registry. Three tables land together so
        // the schema change is atomic.
        //
        // Why this exists: token_cost_manager's committed rate card had no
        // 'gemini-2.5-flash' prefix, get_rates() returned null for it, and
        // every consumer treats null as "skip" -- so 100% of production chat
        // spend computed as $0.00 with no error anywhere. A price fix must not
        // require a code deploy, so pricing moves into a table an admin can
        // edit, and pricing SOURCES become rows with a declarative parse spec
        // rather than a PHP class per vendor.
        $table = new xmldb_table('local_ai_course_assistant_models');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('modelkey', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('capability', XMLDB_TYPE_CHAR, '32', null, null, null, null);
        $table->add_field('input_rate', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('output_rate', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('context_tokens', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'active');
        $table->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'manual');
        $table->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('addedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('addedby_fk_mdl', XMLDB_KEY_FOREIGN, ['addedby'], 'user', ['id']);
        $table->add_index('modelkey_uq', XMLDB_INDEX_UNIQUE, ['modelkey']);
        $table->add_index('status_capability', XMLDB_INDEX_NOTUNIQUE, ['status', 'capability']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ai_course_assistant_pricesrc');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('url', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('format', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('spec', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('lastfetch', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('laststatus', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('lastmessage', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('addedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('addedby_fk_psrc', XMLDB_KEY_FOREIGN, ['addedby'], 'user', ['id']);
        $table->add_index('enabled', XMLDB_INDEX_NOTUNIQUE, ['enabled']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ai_course_assistant_bench');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('runid', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('harness', XMLDB_TYPE_CHAR, '32', null, null, null, null);
        $table->add_field('sola_function', XMLDB_TYPE_CHAR, '32', null, null, null, null);
        $table->add_field('registry_key', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('model_name', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('fixture_set', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('fixture_n', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('params', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('judge_provider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('judge_model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('quality_metric', XMLDB_TYPE_CHAR, '32', null, null, null, null);
        $table->add_field('quality_raw', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('quality_max', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('quality_score', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('quality_n', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('cost_cents_per_call', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('p50_ttft_ms', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('p95_ttft_ms', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('p50_total_ms', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('calls', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('errors', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('plugin_release', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'complete');
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecompleted', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('createdby_fk_bench', XMLDB_KEY_FOREIGN, ['createdby'], 'user', ['id']);
        $table->add_index('runid_uq', XMLDB_INDEX_UNIQUE, ['runid']);
        $table->add_index('function_model_time', XMLDB_INDEX_NOTUNIQUE, ['sola_function', 'model_name', 'timecreated']);
        $table->add_index('registrykey_time', XMLDB_INDEX_NOTUNIQUE, ['registry_key', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026091000, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026091002) {
        // v7.4.2: persist per-call reasoning ("thinking") token counts.
        //
        // The spend pipeline reads these msgs rows, so anything the provider
        // reports but we never write is spend the AI Spend dashboard cannot
        // see. Reasoning tokens were the biggest such hole: reconciling the
        // logs against the Gemini invoice showed 0.35M completion tokens
        // logged against 1.78M billed, because Gemini bills thinking as output
        // and its OpenAI-compatibility shim reports it in
        // completion_tokens_details.reasoning_tokens, which nothing read.
        //
        // Its own nullable column rather than being summed into
        // completion_tokens, because whether reasoning is ALREADY inside
        // completion_tokens is vendor-specific (OpenAI: yes; Gemini shim: not
        // reliably). Storing it raw lets the consumer, which knows the
        // provider, decide -- and keeps every pre-existing row honestly
        // unknown instead of back-filled with a guess.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field(
            'reasoning_tokens',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'cached_tokens'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026091002, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026091004) {
        // v7.4.4: in-flight OpenAI Batch API jobs for scheduled Learning Radar
        // reports.
        //
        // Batch is half price on input and output, in exchange for a completion
        // window of up to 24 hours. That turnaround is the whole reason this
        // table has to exist: submit, poll and collect happen in three different
        // cron runs and three different PHP processes, so the batch id and the
        // context needed to deliver the finished report cannot be held in
        // memory. One row per submitted schedule run.
        //
        // since_time is stored rather than recomputed on collection. The report
        // window is `time() - rangedays * 86400`; recomputing that a day later
        // would silently slide the reported period by the batch turnaround, so
        // a "last 7 days" report would quietly cover days 2-8.
        $table = new xmldb_table('local_ai_course_assistant_radar_batch');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('scheduleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('batchid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('query', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('format', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'text');
        $table->add_field('frequency', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('range_days', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('since_time', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseids', XMLDB_TYPE_CHAR, '500', null, null, null, null);
        $table->add_field('filterprovider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'submitted');
        $table->add_field('lasterror', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timesubmitted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecompleted', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('scheduleid_fk', XMLDB_KEY_FOREIGN, ['scheduleid'],
            'local_ai_course_assistant_radar_sched', ['id']);
        $table->add_index('status_submitted', XMLDB_INDEX_NOTUNIQUE, ['status', 'timesubmitted']);
        $table->add_index('batchid', XMLDB_INDEX_NOTUNIQUE, ['batchid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026091004, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026091005) {
        // v7.4.4: model lifecycle tracking on the registry.
        //
        // The drift check watches PRICE and the re-open rule watches price and
        // adoption. Neither watched LIFECYCLE, so a genuine model retirement
        // would have arrived as a production outage rather than as a warning:
        // the first symptom of a shut-off model is every chat turn failing, and
        // nothing in the plugin was looking at a calendar.
        //
        // eol_date is a DATE, not another status word. `status` can already say
        // 'deprecated', but a lifecycle label carries no horizon: it cannot say
        // "and the shutoff is 2026-11-15", which is exactly what a check needs
        // in order to decide when to start shouting and when to stop.
        //
        // eol_surface exists because of a real near-miss in the 2026-09-08 model
        // review. gemini-2.5-flash was reported as retiring 2026-10-16 -- true,
        // but of the VERTEX AI lifecycle, which is not the Gemini Developer API
        // this plugin calls. A bare date would have raised a production-outage
        // alarm for a model that was never going anywhere. Recording which
        // surface the date applies to is what turns that alarm back into
        // information, so the two columns are added together and
        // model_registry_page::save_model refuses a date without a surface.
        $table = new xmldb_table('local_ai_course_assistant_models');

        $field = new xmldb_field('eol_date', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'context_tokens');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('eol_surface', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'eol_date');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026091005, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026091007) {
        // v7.4.5: give _radar_batch the table COMMENT that install.xml declares.
        //
        // The 2026091004 block builds this table with new xmldb_table() and never
        // calls setComment(), so a site that UPGRADED into 7.4.4 got the table
        // without a comment while a FRESH install got it with one. Found by
        // diffing a rehearsed 7.4.1 -> 7.4.5 upgrade against a fresh 7.4.5
        // install: the two agreed on all 38 tables, 416 columns and 226 index
        // rows, and differed on exactly this one line of DDL.
        //
        // Nothing reads the comment, so this is documentation parity rather than
        // a behaviour fix. It takes its own savepoint instead of an edit to the
        // 2026091004 block because that block already shipped in v7.4.4: a site
        // that has run it will never run it again, so repairing it in place
        // would reach only the sites that had not upgraded yet.
        //
        // Routed through the generator rather than raw SQL so each database gets
        // its own dialect: MySQL emits ALTER TABLE ... COMMENT=, PostgreSQL emits
        // COMMENT ON TABLE, and SQLite and MSSQL emit nothing because they do not
        // carry table comments. MySQL truncates to 60 characters, which is also
        // what a fresh install stores, so both paths converge on one value.
        $table = new xmldb_table('local_ai_course_assistant_radar_batch');
        $table->setComment('v7.4.4: in-flight OpenAI Batch API jobs for scheduled Learning Radar reports. One row per submitted schedule run; the poller task collects it on a later cron pass, up to 24h later.');

        if ($dbman->table_exists($table) && !empty($dbman->generator->add_table_comments)) {
            foreach ($dbman->generator->getCommentSQL($table) as $statement) {
                if (trim($statement) !== '') {
                    $DB->execute($statement);
                }
            }
        }

        upgrade_plugin_savepoint(true, 2026091007, 'local', 'ai_course_assistant');
    }
    if ($oldversion < 2026091800) {
        // v7.5.1: still frames sampled from the recording in the browser, for
        // body-language feedback. Nullable because every existing row has none,
        // and because an audio-only attempt never gets one.
        $table = new xmldb_table('local_ai_course_assistant_sbx_rec');
        $field = new xmldb_field(
            'frames_key',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'slide_timeline'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026091800, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100100) {
        // CONTRIB-10574 #267: remote configuration becomes opt-in.
        //
        // Until now this setting shipped with the Saylor repository's raw
        // GitHub URL as its default, and an empty value fell back to the same
        // URL, so clearing it did not switch the feature off. Every site
        // therefore fetched a file from one organisation's branch once an hour
        // and applied its system prompt, instruction blocks and default model
        // to the assistant its learners talk to.
        //
        // The default is now empty and empty means disabled. Sites that still
        // carry the old default never chose it, so it is removed here. A site
        // that set its OWN url made a deliberate choice and keeps it: this
        // compares against the exact historic default and touches nothing else.
        // The comparison and the cache purge live in remote_config_manager so
        // that a test can exercise the real logic. An inline copy here could
        // only be covered by a test that reimplements it, and that test would
        // pass whatever this step actually did.
        \local_ai_course_assistant\remote_config_manager::clear_historic_default();

        upgrade_plugin_savepoint(true, 2026100100, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100102) {
        // Issue #284: backfill the owner of each email opt-out.
        //
        // The only thing that writes these rows is the unsubscribe link, which
        // is followed by someone who is not logged in, so every real opt-out
        // stored a null userid. Discovery, export and both erasure paths key on
        // userid, so an address a learner had asked us to stop emailing could
        // not be exported on a subject access request, could not be erased on
        // request, and survived deletion of the account.
        //
        // record() fills it going forward. This fills what already exists,
        // using the same rule: a row is claimed only when exactly one live
        // local account holds that address. Two accounts means no single owner
        // and guessing would attach one person's opt-out to another person's
        // data request. No account means an administrator or mailing
        // destination that is not a Moodle user, which is what the nullable
        // column is for.
        // email_optout::claim_owners() holds the rule and the query, so this step and the repair in 2026101902
        // run the same code.
        $claimed = \local_ai_course_assistant\email_optout::claim_owners();
        if ($claimed > 0) {
            mtrace("SOLA: claimed {$claimed} email opt-out row(s) for their owner (#284).");
        }

        upgrade_plugin_savepoint(true, 2026100102, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100103) {
        // Issue #283: keep the rated text with the rating.
        //
        // add_message() caps a conversation at 100 messages and deletes the
        // oldest beyond that. It never touched msg_ratings, so a rating on a
        // trimmed message kept a messageid that no longer resolved. Every
        // consumer joins through that column with an INNER JOIN, so a learner's
        // thumbs-down silently stopped appearing in the instructor review queue
        // and in the negative-rating counts once the conversation got long
        // enough. The longer and more active the conversation, the more likely
        // the feedback was lost, which is backwards.
        //
        // The row keeps a copy of the text it was reacting to, so the feedback
        // survives the trim with enough context for an instructor to act on.
        $table = new xmldb_table('local_ai_course_assistant_msg_ratings');
        $field = new xmldb_field('rated_excerpt', XMLDB_TYPE_TEXT, null, null, null, null, null, 'comment');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);

            // Backfill from the messages that are still there. Ratings already
            // orphaned cannot be recovered; this stops the ones that still have
            // a message from being lost at the next trim.
            $sql = "UPDATE {local_ai_course_assistant_msg_ratings}
                       SET rated_excerpt = (
                           SELECT " . $DB->sql_substr('m.message', 1, 1000) . "
                             FROM {local_ai_course_assistant_msgs} m
                            WHERE m.id = {local_ai_course_assistant_msg_ratings}.messageid)
                     WHERE rated_excerpt IS NULL";
            try {
                $DB->execute($sql);
            } catch (\Throwable $e) {
                // A correlated UPDATE is not portable everywhere. Fall back to
                // a row-by-row backfill rather than leaving the column empty.
                $rs = $DB->get_recordset_sql(
                    "SELECT r.id, " . $DB->sql_substr('m.message', 1, 1000) . " AS excerpt
                       FROM {local_ai_course_assistant_msg_ratings} r
                       JOIN {local_ai_course_assistant_msgs} m ON m.id = r.messageid
                      WHERE r.rated_excerpt IS NULL");
                foreach ($rs as $row) {
                    $DB->set_field('local_ai_course_assistant_msg_ratings',
                        'rated_excerpt', $row->excerpt, ['id' => $row->id]);
                }
                $rs->close();
            }
        }

        upgrade_plugin_savepoint(true, 2026100103, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100106) {
        // Issue #288: rating scales were stored with no range check, so rows
        // can hold min > max (which renders a question with no buttons at all)
        // or a scale wide enough to build one button per step for every
        // learner who opens the survey.
        //
        // The save path now refuses those, and the learner-facing read path
        // repairs them, but a repair that only happens at render time is
        // invisible and undated. Doing it once here means the stored data
        // matches what is shown, and the change is logged with the old and new
        // bounds so the survey responses recorded under the old scale stay
        // interpretable afterwards.
        $surveys = $DB->get_recordset('local_ai_course_assistant_surveys', null, '', 'id, questions');
        $repaired = 0;
        foreach ($surveys as $survey) {
            $decoded = json_decode($survey->questions, true);
            if (!is_array($decoded)) {
                continue;
            }

            $fixed = \local_ai_course_assistant\survey_manager::normalize_questions($decoded);
            if ($fixed === $decoded) {
                continue;
            }

            foreach ($fixed as $i => $q) {
                $was = $decoded[$i] ?? [];
                if (($q['type'] ?? '') !== 'rating') {
                    continue;
                }
                if (($was['min'] ?? null) === ($q['min'] ?? null)
                        && ($was['max'] ?? null) === ($q['max'] ?? null)) {
                    continue;
                }
                mtrace("  survey {$survey->id} question {$i}: rating scale "
                    . json_encode($was['min'] ?? null) . '..' . json_encode($was['max'] ?? null)
                    . " repaired to {$q['min']}..{$q['max']}");
            }

            $DB->set_field('local_ai_course_assistant_surveys', 'questions',
                json_encode($fixed), ['id' => $survey->id]);
            $repaired++;
        }
        $surveys->close();

        if ($repaired > 0) {
            mtrace("local_ai_course_assistant: repaired rating scales on {$repaired} survey(s).");
        }

        upgrade_plugin_savepoint(true, 2026100106, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100114) {
        // Issue #302: provider keys and other secrets were stored as plain text.
        // The settings are now admin_setting_encryptedpassword; this encrypts the
        // values already stored, site-wide and per course. Idempotent: anything
        // already carrying \core\encryption's prefix is left alone, and a key
        // forced in config.php is left to config.php.
        $settings = \local_ai_course_assistant\secrets::encrypt_stored_settings();
        $courses = \local_ai_course_assistant\secrets::encrypt_course_keys();
        if ($settings + $courses > 0) {
            mtrace("local_ai_course_assistant: encrypted {$settings} stored key setting(s) "
                . "and {$courses} per-course key(s). They now depend on this site's key in dataroot.");
        }
        upgrade_plugin_savepoint(true, 2026100114, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100700) {
        // v7.8.0: learned model capability facts. A provider that rejects a
        // request with a 400 naming a parameter teaches SOLA the fix; the fact
        // is kept here so the next call is built right the first time.
        $table = new xmldb_table('local_ai_course_assistant_model_caps');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('modelkey', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('field', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('value', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('evidence', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('hits', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('provider_model_field_uq', XMLDB_INDEX_UNIQUE, ['provider', 'modelkey', 'field']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026100700, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100701) {
        // v7.8.0: automatic model upgrades. Candidates per role, evaluations
        // with their gate verdict and spend, and switches with their rollback
        // data. Site configuration and aggregates only.
        $table = new xmldb_table('local_ai_course_assistant_model_cand');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('role', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('variant', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'candidate');
        $table->add_field('passes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('lastevalid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timestatus', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('role_provider_model_variant_uq', XMLDB_INDEX_UNIQUE, ['role', 'provider', 'model', 'variant']);
        $table->add_index('status', XMLDB_INDEX_NOTUNIQUE, ['status']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ai_course_assistant_model_eval');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('candidateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('role', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('variant', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('inc_provider', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('inc_model', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('inc_variant', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'queued');
        $table->add_field('est_cost_usd', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('actual_cost_usd', XMLDB_TYPE_NUMBER, '12, 6', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('cand_runid', XMLDB_TYPE_CHAR, '40', null, null, null, null);
        $table->add_field('inc_runid', XMLDB_TYPE_CHAR, '40', null, null, null, null);
        $table->add_field('metrics', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('gate_passed', XMLDB_TYPE_INTEGER, '1', null, null, null, null);
        $table->add_field('gate_detail', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timestarted', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecompleted', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('createdby_fk_eval', XMLDB_KEY_FOREIGN, ['createdby'], 'user', ['id']);
        $table->add_index('candidate_status', XMLDB_INDEX_NOTUNIQUE, ['candidateid', 'status']);
        $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_ai_course_assistant_model_switch');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('role', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('from_provider', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('from_model', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('from_variant', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('to_provider', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('to_model', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('to_variant', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('candidateid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('evalid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('mode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'auto');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'watching');
        $table->add_field('prevconfig', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('newconfig', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('baseline', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('livemetrics', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('watchuntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('rolledbackby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeresolved', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('createdby_fk_switch', XMLDB_KEY_FOREIGN, ['createdby'], 'user', ['id']);
        $table->add_key('rolledbackby_fk_switch', XMLDB_KEY_FOREIGN, ['rolledbackby'], 'user', ['id']);
        $table->add_index('role_status', XMLDB_INDEX_NOTUNIQUE, ['role', 'status']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // From this release failed turns record their provider and model. The
        // watcher's error baseline starts here, so a switch in the first week
        // is not compared with a past that could not record its errors.
        set_config('autoupgrade_failed_turns_since', (string) time(), 'local_ai_course_assistant');

        upgrade_plugin_savepoint(true, 2026100701, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026100901) {
        // v7.8.4: remember which source pill an answer showed. The copy stored in
        // msgs.message has every protocol marker removed (so the teacher CSV and
        // the history are clean), which also removed the [SOURCE:] marker, so a
        // reloaded answer lost the "From: ..." link the live one showed (#310).
        // Nullable: rows written before this release honestly do not know.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field('source', XMLDB_TYPE_CHAR, '24', null, null, null, null, 'top_score');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026100901, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026101601) {
        // v7.9.0: provider keys move into one encrypted "Providers and keys" table. Encrypt the stored
        // table and secrets, give the default provider a keyed row, and leave every other setting alone.
        // Idempotent: a second run changes nothing. The trace names counts and provider ids, never a key.
        $summary = \local_ai_course_assistant\provider_keys::upgrade();
        mtrace('local_ai_course_assistant: provider keys: encrypted ' . $summary['settings'] . ' stored secret(s)'
            . ($summary['encrypted'] ? ' and the provider table' : '')
            . ($summary['row_added'] !== '' ? ', added a row for ' . $summary['row_added'] : '')
            . ($summary['conflict'] !== '' ? ', resolved a key conflict (see the settings page notice)' : '') . '.');
        upgrade_plugin_savepoint(true, 2026101601, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026101803) {
        // v7.12.0: the deprecated prompt_budget_auto_tune flag is gone with its daily task. The stored value
        // would otherwise sit in config_plugins for good, read by nothing. Core drops the task's schedule
        // itself once db/tasks.php stops listing it. The budget itself (prompt_budget_chars and the mode) is
        // the administrator's and stays exactly as the last tune left it. unset_config() is called without
        // its log argument: this is an upgrade, not an admin edit, so config_log gets no row.
        unset_config('prompt_budget_auto_tune', 'local_ai_course_assistant');

        upgrade_plugin_savepoint(true, 2026101803, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026101902) {
        // Issue #339 (7.12.2): claim the email opt-outs again.
        //
        // Step 2026100102 reads the host id of this site from the config, and the function that holds it had not
        // declared that global, so on every Moodle version the query bound a null host and matched no account (the reviewer's log happened to be from 5.2.3). A site that
        // ran the step there passed its savepoint having claimed nothing, and that step will never run again.
        // This one runs the same back-fill once more for every site that is below this build, whether it ran the
        // old step with the null host or has not reached it yet. Only rows that still have no owner are looked
        // at, a row with two live accounts behind its address stays unowned, and a repeat claims nothing.
        $claimed = \local_ai_course_assistant\email_optout::claim_owners();
        if ($claimed > 0) {
            mtrace("SOLA: claimed {$claimed} email opt-out row(s) for their owner (#339).");
        }

        upgrade_plugin_savepoint(true, 2026101902, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026101903) {
        // Issue #341 (7.12.2): course-level chunks (course and section summaries) indexed before this build can
        // carry the summary of a hidden or restricted section, which every learner in the course could retrieve.
        // The extractor now leaves those sections out, but an existing chunk would only be replaced by a clean
        // reindex. Delete them and queue one rebuild per affected course: the nightly index only visits visible
        // courses with an active enrolment, which would leave a shared supplemental course without its summaries.
        // FAQ and activity chunks are untouched. A repeat deletes only what has been rebuilt since, which is
        // already correct, and doesn't queue a course twice.
        $reset = \local_ai_course_assistant\content_indexer::reset_course_level_chunks();
        if ($reset['deleted'] > 0) {
            mtrace("SOLA: removed {$reset['deleted']} course-level RAG chunk(s) for rebuilding (#341); "
                . "queued {$reset['queued']} course rebuild(s).");
        }

        upgrade_plugin_savepoint(true, 2026101903, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026112200) {
        // 8.3.1: Gemini Live stops listening after 5 seconds of silence by default (it was 90), and the other voice
        // modes after 10. A site that still has exactly the old default of 90 never chose it, so it moves to the
        // new default; any other value was chosen and stays. See voice_idle::migrate_old_gemini_live_default().
        if (\local_ai_course_assistant\voice\voice_idle::migrate_old_gemini_live_default()) {
            mtrace('SOLA: Gemini Live silence limit moved from the old default of 90 seconds to 5 (8.3.1).');
        }

        upgrade_plugin_savepoint(true, 2026112200, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026112301) {
        // 8.4.0: the answer audit. One append-only row per assistant answer, and one per background verdict
        // (supersedes = the answer row), chained per course by rowhash. See \local_ai_course_assistant\answer_audit.
        $table = new xmldb_table('local_ai_course_assistant_answer_audit');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('kind', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'answer');
        $table->add_field('supersedes', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('messageid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('conversationid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('mode', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('provider', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('question', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('answer', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('chunks', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('citations', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('categories', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('rules', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('validators', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('severity', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('claims', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('judge_model', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('judge_cost', XMLDB_TYPE_NUMBER, '12, 6', null, null, null, null);
        $table->add_field('texthash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('redacted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeredacted', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('prevhash', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('rowhash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('course_id', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'id']);
        $table->add_index('messageid', XMLDB_INDEX_NOTUNIQUE, ['messageid']);
        $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        $table->add_index('conversationid', XMLDB_INDEX_NOTUNIQUE, ['conversationid']);
        $table->add_index('supersedes', XMLDB_INDEX_NOTUNIQUE, ['supersedes']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026112301, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026112302) {
        // 8.4.0: the review queue's outcome column (confirmed_bad, false_alarm, content_gap, rule_too_strict).
        \local_ai_course_assistant\review_queue::add_outcome_field();

        upgrade_plugin_savepoint(true, 2026112302, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026112610) {
        // 8.4.1: the answer audit's chain stops covering the raw learner, message and conversation ids. Each row
        // gets a random linksalt and linkhash = sha256(salt:userid:messageid:conversationid), and rowhash covers
        // linkhash instead, so a redaction (erasure included) can clear the ids and the salt and the chain still
        // verifies. Rows written by 8.4.0 are re-sealed once, course by course: the old chain is checked first and
        // the result is logged (answer_audit_resealed), then every rowhash is rewritten; rows already redacted are
        // unlinked at the same time. See answer_audit::reseal_course().
        $table = new xmldb_table('local_ai_course_assistant_answer_audit');
        $field = new xmldb_field('linksalt', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'timecreated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('linkhash', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'linksalt');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $courseids = $DB->get_fieldset_sql('SELECT DISTINCT courseid FROM {local_ai_course_assistant_answer_audit}');
        foreach ($courseids as $courseid) {
            $r = \local_ai_course_assistant\answer_audit::reseal_course((int) $courseid);
            if ($r['rows'] > 0) {
                mtrace("SOLA: answer audit chain re-sealed for course {$courseid} ({$r['rows']} rows, "
                    . "{$r['unlinked']} unlinked; 8.4.0 chain " . ($r['legacy_ok'] ? 'verified' : 'BROKEN at row '
                    . $r['legacy_brokenat']) . ' before the re-seal).');
            }
        }

        // 8.4.1: Saylor's values are no longer anyone's defaults. On Saylor's own sites (saylor.org, sylr.org) a
        // setting never set, or blank where blank used to mean the Saylor value, gets the old value written so
        // nothing visibly changes; on other sites a setting still holding exactly the old Saylor default is
        // replaced with the neutral one. See site_defaults::migrate().
        $moved = \local_ai_course_assistant\site_defaults::migrate();
        if ($moved) {
            mtrace('SOLA: Saylor defaults ' . (\local_ai_course_assistant\site_defaults::is_saylor_host()
                ? 'kept as saved values on this Saylor site' : 'replaced with neutral defaults')
                . ': ' . implode(', ', array_keys($moved)) . '.');
        }

        upgrade_plugin_savepoint(true, 2026112610, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026121400) {
        // 8.5.0 (issue #383): a learner can pause saved personalization for one chat. The flag lives on the chat's
        // own row so a reload keeps it and clearing the chat (which deletes the row) resets it. Default 0 keeps every
        // existing chat exactly as it was.
        $table = new xmldb_table('local_ai_course_assistant_convs');
        $field = new xmldb_field(
            'personalization_paused',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'offtopic_locked_until'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Messages written while paused are marked, so a profile regenerated after the learner resumes never reads
        // them. Default 0: every existing message counts exactly as before.
        $table = new xmldb_table('local_ai_course_assistant_msgs');
        $field = new xmldb_field(
            'personalization_paused',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'source'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026121400, 'local', 'ai_course_assistant');
    }

    if ($oldversion < 2026122300) {
        // 8.8.0. Enable only anonymous Knowledge lookup on Learn and Degrees.
        \local_ai_course_assistant\site_defaults::enable_sis_knowledge();
        upgrade_plugin_savepoint(true, 2026122300, 'local', 'ai_course_assistant');
    }

    return true;
}
