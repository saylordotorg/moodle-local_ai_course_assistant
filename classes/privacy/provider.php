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

namespace local_ai_course_assistant\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;
use local_ai_course_assistant\answer_audit;
use local_ai_course_assistant\conversation_manager;
use local_ai_course_assistant\study_planner;
use local_ai_course_assistant\reminder_manager;

/**
 * Privacy API implementation for GDPR compliance.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * The plugin's user preferences, by name, with the suffix of their privacy string.
     */
    private const PREFERENCES = [
        'local_ai_course_assistant_avatar' => 'avatar',
        'local_ai_course_assistant_last_courseid' => 'last_courseid',
        'local_ai_course_assistant_intro_dismissed' => 'intro_dismissed',
        'aica_sola_consent_given' => 'consent_given',
        'sola_outreach_milestones' => 'outreach_milestones',
    ];

    /** The per-course digest opt-in preference is this prefix followed by the course id. */
    private const DIGEST_OPTIN_PREFIX = 'local_ai_course_assistant_digest_optin_';

    /**
     * Describe the type of data stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_ai_course_assistant_convs',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_convs:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_convs:courseid',
                'title' => 'privacy:metadata:local_ai_course_assistant_convs:title',
                'personalization_paused' => 'privacy:metadata:local_ai_course_assistant_convs:personalization_paused',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_convs:timecreated',
                'timemodified' => 'privacy:metadata:local_ai_course_assistant_convs:timemodified',
            ],
            'privacy:metadata:local_ai_course_assistant_convs'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_msgs',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_msgs:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_msgs:courseid',
                'role' => 'privacy:metadata:local_ai_course_assistant_msgs:role',
                'message' => 'privacy:metadata:local_ai_course_assistant_msgs:message',
                'personalization_paused' => 'privacy:metadata:local_ai_course_assistant_msgs:personalization_paused',
                'tokens_used' => 'privacy:metadata:local_ai_course_assistant_msgs:tokens_used',
                'prompt_tokens' => 'privacy:metadata:local_ai_course_assistant_msgs:prompt_tokens',
                'completion_tokens' => 'privacy:metadata:local_ai_course_assistant_msgs:completion_tokens',
                'model_name' => 'privacy:metadata:local_ai_course_assistant_msgs:model_name',
                'provider' => 'privacy:metadata:local_ai_course_assistant_msgs:provider',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_msgs:timecreated',
            ],
            'privacy:metadata:local_ai_course_assistant_msgs'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_plans',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_plans:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_plans:courseid',
                'hours_per_week' => 'privacy:metadata:local_ai_course_assistant_plans:hours_per_week',
                'plan_data' => 'privacy:metadata:local_ai_course_assistant_plans:plan_data',
            ],
            'privacy:metadata:local_ai_course_assistant_plans'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_reminders',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_reminders:userid',
                'channel' => 'privacy:metadata:local_ai_course_assistant_reminders:channel',
                'destination' => 'privacy:metadata:local_ai_course_assistant_reminders:destination',
                'country_code' => 'privacy:metadata:local_ai_course_assistant_reminders:country_code',
            ],
            'privacy:metadata:local_ai_course_assistant_reminders'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_feedback',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_feedback:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_feedback:courseid',
                'rating' => 'privacy:metadata:local_ai_course_assistant_feedback:rating',
                'comment' => 'privacy:metadata:local_ai_course_assistant_feedback:comment',
                'browser' => 'privacy:metadata:local_ai_course_assistant_feedback:browser',
                'os' => 'privacy:metadata:local_ai_course_assistant_feedback:os',
                'device' => 'privacy:metadata:local_ai_course_assistant_feedback:device',
                'screen_size' => 'privacy:metadata:local_ai_course_assistant_feedback:screen_size',
                'user_agent' => 'privacy:metadata:local_ai_course_assistant_feedback:user_agent',
                'page_url' => 'privacy:metadata:local_ai_course_assistant_feedback:page_url',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_feedback:timecreated',
            ],
            'privacy:metadata:local_ai_course_assistant_feedback'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_survey_resp',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_survey_resp:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_survey_resp:courseid',
                'question_index' => 'privacy:metadata:local_ai_course_assistant_survey_resp:question_index',
                'answer' => 'privacy:metadata:local_ai_course_assistant_survey_resp:answer',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_survey_resp:timecreated',
            ],
            'privacy:metadata:local_ai_course_assistant_survey_resp'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_ut_resp',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_ut_resp:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_ut_resp:courseid',
                'task_index' => 'privacy:metadata:local_ai_course_assistant_ut_resp:task_index',
                'rating' => 'privacy:metadata:local_ai_course_assistant_ut_resp:rating',
                'answer' => 'privacy:metadata:local_ai_course_assistant_ut_resp:answer',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_ut_resp:timecreated',
            ],
            'privacy:metadata:local_ai_course_assistant_ut_resp'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_audit',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_audit:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_audit:courseid',
                'action' => 'privacy:metadata:local_ai_course_assistant_audit:action',
                'ipaddress' => 'privacy:metadata:local_ai_course_assistant_audit:ipaddress',
                'useragent' => 'privacy:metadata:local_ai_course_assistant_audit:useragent',
                'details' => 'privacy:metadata:local_ai_course_assistant_audit:details',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_audit:timecreated',
            ],
            'privacy:metadata:local_ai_course_assistant_audit'
        );

        $collection->add_database_table(
            'local_ai_course_assistant_practice_scores',
            [
                'userid' => 'privacy:metadata:local_ai_course_assistant_practice_scores:userid',
                'courseid' => 'privacy:metadata:local_ai_course_assistant_practice_scores:courseid',
                'session_type' => 'privacy:metadata:local_ai_course_assistant_practice_scores:session_type',
                'overall_score' => 'privacy:metadata:local_ai_course_assistant_practice_scores:overall_score',
                'scores' => 'privacy:metadata:local_ai_course_assistant_practice_scores:scores',
                'ai_feedback' => 'privacy:metadata:local_ai_course_assistant_practice_scores:ai_feedback',
                'session_meta' => 'privacy:metadata:local_ai_course_assistant_practice_scores:session_meta',
                'timecreated' => 'privacy:metadata:local_ai_course_assistant_practice_scores:timecreated',
            ],
            'privacy:metadata:local_ai_course_assistant_practice_scores'
        );

        // v5.3.17: privacy metadata for tables added in v5.0–v5.3 that had
        // not yet been declared. Without these the core_privacy
        // table-coverage test fails because every table with a userid
        // field must be either declared here or explicitly excluded.
        $collection->add_database_table(
            'local_ai_course_assistant_msg_ratings',
            ['userid' => 'privacy:metadata:msg_ratings:userid'],
            'privacy:metadata:msg_ratings'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_profiles',
            ['userid' => 'privacy:metadata:profiles:userid'],
            'privacy:metadata:profiles'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_obj_att',
            ['userid' => 'privacy:metadata:obj_att:userid'],
            'privacy:metadata:obj_att'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_flashcards',
            ['userid' => 'privacy:metadata:flashcards:userid'],
            'privacy:metadata:flashcards'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_review_res',
            [
                'resolved_by' => 'privacy:metadata:review_res:resolved_by',
                'note' => 'privacy:metadata:review_res:note',
                'outcome' => 'privacy:metadata:review_res:outcome',
            ],
            'privacy:metadata:review_res'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_radar_sched',
            ['creator' => 'privacy:metadata:radar_sched:creator'],
            'privacy:metadata:radar_sched'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_avatar_sess',
            ['userid' => 'privacy:metadata:avatar_sess:userid'],
            'privacy:metadata:avatar_sess'
        );
        // v5.3.0 carryover-personalisation tables.
        $collection->add_database_table(
            'local_ai_course_assistant_learner_goals',
            ['userid' => 'privacy:metadata:learner_goals:userid'],
            'privacy:metadata:learner_goals'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_learner_memory',
            ['userid' => 'privacy:metadata:learner_memory:userid'],
            'privacy:metadata:learner_memory'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_streak',
            ['userid' => 'privacy:metadata:streak:userid'],
            'privacy:metadata:streak'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_struggle_signal',
            ['userid' => 'privacy:metadata:struggle_signal:userid'],
            'privacy:metadata:struggle_signal'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_outreach_log',
            [
                'userid' => 'privacy:metadata:outreach_log:userid',
                'dryrun' => 'privacy:metadata:outreach_log:dryrun',
            ],
            'privacy:metadata:outreach_log'
        );
        // v5.10.x: per-recipient email opt-out (user-global; courseid may be null).
        $collection->add_database_table(
            'local_ai_course_assistant_email_optout',
            [
                'email' => 'privacy:metadata:email_optout:email',
                'optout_type' => 'privacy:metadata:email_optout:optout_type',
                'userid' => 'privacy:metadata:email_optout:userid',
            ],
            'privacy:metadata:email_optout'
        );
        // v6.8.20 Soapbox video: per-attempt recording rows. The recording
        // object itself is retention-deleted; the transcript is stored here for
        // feedback and subject-access, so it is declared.
        $collection->add_database_table(
            'local_ai_course_assistant_sbx_rec',
            [
                'userid' => 'privacy:metadata:sbx_rec:userid',
                'transcript' => 'privacy:metadata:sbx_rec:transcript',
                'duration_seconds' => 'privacy:metadata:sbx_rec:duration_seconds',
                // v7.5.1: the object keys are declared because they locate
                // personal data (a recording of the learner, and stills of
                // their face) even though the bytes live outside Moodle.
                'storage_key' => 'privacy:metadata:sbx_rec:storage_key',
                'deck_key' => 'privacy:metadata:sbx_rec:deck_key',
                'frames_key' => 'privacy:metadata:sbx_rec:frames_key',
                'timecreated' => 'privacy:metadata:sbx_rec:timecreated',
            ],
            'privacy:metadata:sbx_rec'
        );

        // v7.5.2: the v7.4.0 model-registry tables. Each carries one column that
        // core reads as a user identifier, and none of them holds learner data:
        // the column records WHICH SITE ADMINISTRATOR performed an act of site
        // configuration. Every writer of a non-null value sits behind
        // require_capability('moodle/site:config'); the automated price feed
        // writes null on purpose.
        //
        // DECLARED but deliberately not exported and not erased. An erasure
        // request that deleted these rows would delete the site's model pricing,
        // its price feeds and its benchmark history, which is configuration
        // belonging to the institution rather than personal data belonging to
        // the requester. The lang strings say so, so the reason is visible on
        // the site's data registry page and not only here.
        //
        // Undeclared, these failed core's own privacy/tests/provider_test.php,
        // which the plugin's suite never runs.
        $collection->add_database_table(
            'local_ai_course_assistant_models',
            ['addedby' => 'privacy:metadata:models:addedby'],
            'privacy:metadata:models'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_pricesrc',
            ['addedby' => 'privacy:metadata:pricesrc:addedby'],
            'privacy:metadata:pricesrc'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_bench',
            ['createdby' => 'privacy:metadata:bench:createdby'],
            'privacy:metadata:bench'
        );
        // v7.8.0: automatic model evaluations and switches. The same class of
        // row as the bench table above: site configuration, with the id of the
        // administrator who asked, declared but not exported or erased.
        $collection->add_database_table(
            'local_ai_course_assistant_model_eval',
            ['createdby' => 'privacy:metadata:model_eval:createdby'],
            'privacy:metadata:model_eval'
        );
        $collection->add_database_table(
            'local_ai_course_assistant_model_switch',
            [
                'createdby' => 'privacy:metadata:model_switch:createdby',
                'rolledbackby' => 'privacy:metadata:model_switch:rolledbackby',
            ],
            'privacy:metadata:model_switch'
        );
        // 8.4.0: the answer audit. Discovered through COURSE_USER_TABLES, exported by export_answer_audit(),
        // and on erasure REDACTED rather than deleted: the question, answer and claim text go, and (8.4.1) the row is
        // unlinked: userid becomes 0, messageid and conversationid are cleared and linksalt is dropped, so linkhash no
        // longer ties it to anyone. The verdicts and hashes stay so the course's hash chain can still be checked.
        $collection->add_database_table(
            'local_ai_course_assistant_answer_audit',
            [
                'userid' => 'privacy:metadata:answer_audit:userid',
                'courseid' => 'privacy:metadata:answer_audit:courseid',
                'messageid' => 'privacy:metadata:answer_audit:messageid',
                'conversationid' => 'privacy:metadata:answer_audit:conversationid',
                'cmid' => 'privacy:metadata:answer_audit:cmid',
                'mode' => 'privacy:metadata:answer_audit:mode',
                'question' => 'privacy:metadata:answer_audit:question',
                'answer' => 'privacy:metadata:answer_audit:answer',
                'categories' => 'privacy:metadata:answer_audit:categories',
                'rules' => 'privacy:metadata:answer_audit:rules',
                'status' => 'privacy:metadata:answer_audit:status',
                'claims' => 'privacy:metadata:answer_audit:claims',
                'timecreated' => 'privacy:metadata:answer_audit:timecreated',
                'linkhash' => 'privacy:metadata:answer_audit:linkhash',
            ],
            'privacy:metadata:answer_audit'
        );
        // Same class of row, found by the guard below rather than by core:
        // which staff member last edited a Soapbox assignment. Course
        // configuration, not learner data, and erasing it would silently
        // reshape an assignment other learners are still working against.
        $collection->add_database_table(
            'local_ai_course_assistant_sbx_assign',
            ['usermodified' => 'privacy:metadata:sbx_assign:usermodified'],
            'privacy:metadata:sbx_assign'
        );

        // External systems that personal data may be transmitted to. The plugin
        // forwards learner-authored content to the admin-configured AI provider
        // to generate tutoring responses; voice content to the configured speech
        // provider; and, when escalation is enabled, contact details to Zendesk.
        //
        // CONTRIB-10574 #340 (7.12.2): an audit of every outbound call found data
        // these three sent that their fields didn't name. The AI provider also
        // gets the learner's first name, the earlier turns, the saved goals,
        // memory, profile and mastery (context_builder), essays and Soapbox
        // transcripts and slides (score_essay, score_speech, slide vision) and
        // the still frames of a Soapbox video (soapbox_gesture_vision). The voice
        // provider also gets a whole Soapbox recording for transcription
        // (soapbox_scorer) and, for live voice, the tutoring instructions built
        // for the learner (get_realtime_token). Zendesk also gets the course name
        // and the page the learner was on (zendesk_client::format_ticket_body).
        $collection->add_external_location_link('ai_provider', [
            'message' => 'privacy:metadata:ai_provider:message',
            'coursecontext' => 'privacy:metadata:ai_provider:coursecontext',
            'firstname' => 'privacy:metadata:ai_provider:firstname',
            'history' => 'privacy:metadata:ai_provider:history',
            'learnerprofile' => 'privacy:metadata:ai_provider:learnerprofile',
            'submission' => 'privacy:metadata:ai_provider:submission',
            'videoframes' => 'privacy:metadata:ai_provider:videoframes',
            'otherproviders' => 'privacy:metadata:ai_provider:otherproviders',
            // 8.7.0 (#384): sent for one message only and never stored, so no export or erasure path is needed.
            'image' => 'privacy:metadata:ai_provider:image',
        ], 'privacy:metadata:ai_provider');

        $collection->add_external_location_link('voice_provider', [
            'audio' => 'privacy:metadata:voice_provider:audio',
            'text' => 'privacy:metadata:voice_provider:text',
            'recording' => 'privacy:metadata:voice_provider:recording',
            'instructions' => 'privacy:metadata:voice_provider:instructions',
            'ipaddress' => 'privacy:metadata:voice_provider:ipaddress',
        ], 'privacy:metadata:voice_provider');

        $collection->add_external_location_link('mysaylor', [
            'account' => 'privacy:metadata:mysaylor:account',
            'message' => 'privacy:metadata:mysaylor:message',
            'request' => 'privacy:metadata:mysaylor:request',
        ], 'privacy:metadata:mysaylor');
        $collection->add_external_location_link('zendesk', [
            'name' => 'privacy:metadata:zendesk:name',
            'email' => 'privacy:metadata:zendesk:email',
            'message' => 'privacy:metadata:zendesk:message',
            'coursecontext' => 'privacy:metadata:zendesk:coursecontext',
            'ticket' => 'privacy:metadata:zendesk:ticket',
        ], 'privacy:metadata:zendesk');

        $collection->add_external_location_link('radar_webhook', [
            'report' => 'privacy:metadata:radar_webhook:report',
            'email' => 'privacy:metadata:radar_webhook:email',
        ], 'privacy:metadata:radar_webhook');

        // CONTRIB-10574 #271. The Python sandbox loads its runtime straight
        // into the learner's browser from the location an administrator
        // configures, which may be a third-party CDN. No learner content ever
        // leaves the device, but the request itself discloses the learner's IP
        // address and user agent to whoever serves that location, so it is
        // declared here. A site that leaves the location unset never makes the
        // request: the sandbox is off.
        $collection->add_external_location_link('code_sandbox_runtime', [
            'ipaddress' => 'privacy:metadata:code_sandbox_runtime:ipaddress',
            'useragent' => 'privacy:metadata:code_sandbox_runtime:useragent',
        ], 'privacy:metadata:code_sandbox_runtime');

        // CONTRIB-10574 #340 (7.12.2). Every destination below was found by
        // auditing each outbound call; tests/privacy/external_locations_test.php
        // pins the list field by field and fails when a file starts calling out
        // without being accounted for.
        //
        // Soapbox object storage (soapbox_storage): the browser PUTs the
        // recording, the slide deck and the still-frame sheet to presigned URLs
        // on the administrator's S3 bucket, and plays them back from it. Object
        // keys are prefix/courseid/userid/random (make_object_key() and friends).
        $collection->add_external_location_link('soapbox_storage', [
            'recording' => 'privacy:metadata:soapbox_storage:recording',
            'slidedeck' => 'privacy:metadata:soapbox_storage:slidedeck',
            'frames' => 'privacy:metadata:soapbox_storage:frames',
            'objectkey' => 'privacy:metadata:soapbox_storage:objectkey',
            'ipaddress' => 'privacy:metadata:soapbox_storage:ipaddress',
        ], 'privacy:metadata:soapbox_storage');

        // WhatsApp reminders (reminder_manager::send_whatsapp_reminder()): the
        // learner's number and the reminder text, to Twilio or to the generic
        // provider at whatsapp_api_url.
        $collection->add_external_location_link('whatsapp_delivery', [
            'phonenumber' => 'privacy:metadata:whatsapp_delivery:phonenumber',
            'message' => 'privacy:metadata:whatsapp_delivery:message',
        ], 'privacy:metadata:whatsapp_delivery');

        // Embedding and rerank service (rag_retriever, history_selector,
        // voyage_reranker): may be a different vendor from the chat provider.
        $collection->add_external_location_link('embedding_provider', [
            'query' => 'privacy:metadata:embedding_provider:query',
        ], 'privacy:metadata:embedding_provider');

        // The Redash analytics export: redash_export.php is pulled by the
        // configured analytics platform with a key, and redash_client pushes the
        // Learning Radar question and answer to it.
        $collection->add_external_location_link('analytics_export', [
            'learner' => 'privacy:metadata:analytics_export:learner',
            'usage' => 'privacy:metadata:analytics_export:usage',
            'feedback' => 'privacy:metadata:analytics_export:feedback',
            'survey' => 'privacy:metadata:analytics_export:survey',
            'transcript' => 'privacy:metadata:analytics_export:transcript',
            'radarreport' => 'privacy:metadata:analytics_export:radarreport',
        ], 'privacy:metadata:analytics_export');

        // Talking avatar vendors (D-ID, HeyGen, Tavus, Synthesia): the session
        // runs in an iframe allowed the microphone and camera, so the learner's
        // browser talks to the vendor directly.
        $collection->add_external_location_link('talking_avatar', [
            'audio' => 'privacy:metadata:talking_avatar:audio',
            'video' => 'privacy:metadata:talking_avatar:video',
            'ipaddress' => 'privacy:metadata:talking_avatar:ipaddress',
        ], 'privacy:metadata:talking_avatar');

        // Widget CDN mode (hook_callbacks, chat_widget.mustache): with cdn_url
        // set, every learner's browser loads sola.min.js and sola.min.css from
        // that location on each course page. Same reasoning as the sandbox
        // runtime above. Off by default (cdn_url is empty).
        $collection->add_external_location_link('widget_cdn', [
            'ipaddress' => 'privacy:metadata:widget_cdn:ipaddress',
            'useragent' => 'privacy:metadata:widget_cdn:useragent',
        ], 'privacy:metadata:widget_cdn');

        // Browser speech (speech.js, voice.js, soapbox.js, audio_player.js): when
        // the browser's own recognition or voices are used, the browser vendor
        // may process the audio or text on its servers. The plugin can't see or
        // control that, but it chooses to use it, so it is declared.
        $collection->add_external_location_link('browser_speech', [
            'audio' => 'privacy:metadata:browser_speech:audio',
            'text' => 'privacy:metadata:browser_speech:text',
        ], 'privacy:metadata:browser_speech');

        // Usability-testing external form (chat.js handleUserTesting): with
        // usertesting_external_url set, the learner's browser opens that URL with
        // {{userid}}, {{courseid}}, {{messages}} and {{session_minutes}} filled in.
        $collection->add_external_location_link('usertesting_form', [
            'userid' => 'privacy:metadata:usertesting_form:userid',
            'courseid' => 'privacy:metadata:usertesting_form:courseid',
            'usage' => 'privacy:metadata:usertesting_form:usage',
        ], 'privacy:metadata:usertesting_form');

        // The 'coreai' chat provider routes requests through Moodle's AI
        // subsystem, which sends them on and keeps its own record.
        $collection->add_subsystem_link('core_ai', [], 'privacy:metadata:core_ai');

        // User preferences (save_avatar_preference, hook_callbacks,
        // dismiss_intro, record_consent, set_digest_optin, digest_unsubscribe,
        // settings_user.php). Exported by export_user_preferences().
        foreach (self::PREFERENCES as $name => $stringid) {
            $collection->add_user_preference($name, 'privacy:metadata:preference:' . $stringid);
        }
        $collection->add_user_preference(
            self::DIGEST_OPTIN_PREFIX . 'COURSEID',
            'privacy:metadata:preference:digest_optin'
        );

        return $collection;
    }

    /**
     * Export the plugin's user preferences that this user has set.
     *
     * @param int $userid The user whose preferences are exported.
     * @return void
     */
    public static function export_user_preferences(int $userid) {
        global $DB;
        $component = 'local_ai_course_assistant';
        foreach (self::PREFERENCES as $name => $stringid) {
            $value = get_user_preferences($name, null, $userid);
            if ($value === null) {
                continue;
            }
            if ($name === 'aica_sola_consent_given' && is_numeric($value)) {
                $value = transform::datetime((int) $value);
            }
            writer::export_user_preference(
                $component,
                $name,
                $value,
                get_string('privacy:metadata:preference:' . $stringid, $component)
            );
        }
        $rows = $DB->get_records_select(
            'user_preferences',
            'userid = :userid AND ' . $DB->sql_like('name', ':prefix'),
            ['userid' => $userid, 'prefix' => $DB->sql_like_escape(self::DIGEST_OPTIN_PREFIX) . '%'],
            'name ASC',
            'id, name, value'
        );
        foreach ($rows as $row) {
            writer::export_user_preference(
                $component,
                $row->name,
                $row->value,
                get_string('privacy:metadata:preference:digest_optin', $component)
            );
        }
    }

    /**
     * Every table that links a learner to a course.
     *
     * Both discovery methods iterate this list. They used to carry one
     * copy-pasted SQL block per table, and ten tables were never added to
     * either: flashcards, obj_att, learner_goals, streak, learner_memory,
     * profiles, struggle_signal, outreach_log, avatar_sess and email_optout.
     * A learner who had only used flashcards in a course was invisible to a
     * data request, so their data was neither exported nor deleted.
     *
     * Keeping the list in one place is the control. A table added to
     * db/install.xml with a userid and a courseid belongs here, and
     * tests/privacy_discovery_coverage_test.php fails if it is missing.
     *
     * msgs and msg_ratings are listed even though both carry a
     * conversationid, because "it hangs off convs" is not a guarantee the
     * code keeps. clear_conversation() deletes msgs and the convs row and
     * leaves msg_ratings behind, and a learner reaches it through the trash
     * button (external\clear_history). Rate a reply, press Clear, never chat
     * in that course again, and you hold msg_ratings rows with no convs row:
     * neither discovery method returned the course, so export skipped the
     * rows and deletion left them in place. Listing both costs two queries
     * and stops discovery depending on every future delete path keeping the
     * tables in step.
     *
     * Reported as an approval blocker (CONTRIB-10574, issue #268); the
     * msg_ratings orphan was found in adversarial review of the first fix.
     */
    private const COURSE_USER_TABLES = [
        'local_ai_course_assistant_convs',
        'local_ai_course_assistant_msgs',
        'local_ai_course_assistant_msg_ratings',
        'local_ai_course_assistant_plans',
        'local_ai_course_assistant_reminders',
        'local_ai_course_assistant_feedback',
        'local_ai_course_assistant_survey_resp',
        'local_ai_course_assistant_ut_resp',
        'local_ai_course_assistant_audit',
        'local_ai_course_assistant_practice_scores',
        'local_ai_course_assistant_flashcards',
        'local_ai_course_assistant_obj_att',
        'local_ai_course_assistant_learner_goals',
        'local_ai_course_assistant_streak',
        'local_ai_course_assistant_learner_memory',
        'local_ai_course_assistant_profiles',
        'local_ai_course_assistant_struggle_signal',
        'local_ai_course_assistant_outreach_log',
        'local_ai_course_assistant_avatar_sess',
        'local_ai_course_assistant_email_optout',
        'local_ai_course_assistant_answer_audit',
    ];

    /**
     * Get the list of contexts that contain user data.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        foreach (self::COURSE_USER_TABLES as $table) {
            $sql = "SELECT DISTINCT ctx.id
                      FROM {" . $table . "} t
                      JOIN {context} ctx
                        ON ctx.instanceid = t.courseid AND ctx.contextlevel = :contextlevel
                     WHERE t.userid = :userid";
            $contextlist->add_from_sql($sql, [
                'contextlevel' => CONTEXT_COURSE,
                'userid' => $userid,
            ]);
        }

        // Soapbox recordings hang off an assignment rather than a course, so
        // they are joined through the assignment row rather than listed above.
        $sql = "SELECT DISTINCT ctx.id
                  FROM {local_ai_course_assistant_sbx_rec} r
                  JOIN {local_ai_course_assistant_sbx_assign} a ON a.id = r.assignid
                  JOIN {context} ctx
                    ON ctx.instanceid = a.courseid AND ctx.contextlevel = :contextlevel
                 WHERE r.userid = :userid";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_COURSE,
            'userid' => $userid,
        ]);

        // Email opt-outs live at the system context, not in a course.
        //
        // The row holds an email address and its courseid is almost always
        // null, because the only thing that writes one is the unsubscribe link,
        // which is followed by someone who is not logged in. Every query above
        // joins courseid to a course context, so these rows were returned by
        // nothing: a learner who had asked us to stop emailing them could not
        // have that address exported or erased, and deleting their account did
        // not remove it either, because delete_data_for_user only runs for a
        // context discovery returned. Issue #284.
        //
        // record() fills userid at the point of opt-out now, and an upgrade
        // step backfills the rows that already existed, so these are reachable
        // by userid. See email_optout_match() for why matching on the address
        // itself was considered and rejected.
        if (self::has_system_context_data($userid)) {
            $contextlist->add_system_context();
        }

        return $contextlist;
    }

    /**
     * Whether this user holds any system-context row.
     *
     * Kept separate because discovery, export and erasure all have to agree on
     * what "this user's email opt-outs" means, and three copies of the same
     * OR-on-email condition would drift. See the note in
     * get_contexts_for_userid() for why the email half exists.
     *
     * @param int $userid
     * @return bool
     */
    private static function has_system_context_data(int $userid): bool {
        global $DB;

        [$sql, $params] = self::email_optout_match($userid);
        if ($sql === '') {
            return false;
        }

        try {
            if ($DB->record_exists_select(
                    'local_ai_course_assistant_email_optout', $sql, $params)) {
                return true;
            }
        } catch (\Throwable $e) {
            // Table absent on an older install.
        }

        // Issue #285: audit rows written outside any course. consent_given and
        // data_download_self are learner actions recorded with courseid 0, and
        // the row carries their IP address and user agent. Every other audit
        // query joins courseid to a course context, so course 0 matched none of
        // them and a data request never reached these.
        try {
            return $DB->record_exists('local_ai_course_assistant_audit',
                ['userid' => $userid, 'courseid' => 0]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * The WHERE clause matching one user's opt-out rows.
     *
     * Deliberately userid only, which is the decision taken on issue #284.
     * Matching on the address as well would also catch rows whose userid could
     * never be resolved, but one address can belong to more than one account
     * once deleted users are counted, so erasing for one person could remove a
     * different person's suppression and start emailing them again. Filling
     * userid at the point of opt-out, and backfilling what already existed,
     * closes the gap without that risk.
     *
     * What remains uncovered is an address that matched no account, or two, at
     * the moment it unsubscribed. Those are administrator and mailing-list
     * destinations rather than learners with a Moodle account, and they stay
     * null by design; the column is nullable for exactly that case.
     *
     * Returns ['', []] for a non-user, so a caller cannot accidentally match
     * every row with a null userid.
     *
     * @param int $userid
     * @return array{0: string, 1: array}
     */
    private static function email_optout_match(int $userid): array {
        if ($userid <= 0) {
            return ['', []];
        }

        return ['userid = :userid', ['userid' => $userid]];
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }

        foreach (self::COURSE_USER_TABLES as $table) {
            $sql = "SELECT DISTINCT userid
                      FROM {" . $table . "}
                     WHERE courseid = :courseid";
            $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);
        }

        // Soapbox recordings reach the course through their assignment.
        $sql = "SELECT DISTINCT r.userid
                  FROM {local_ai_course_assistant_sbx_rec} r
                  JOIN {local_ai_course_assistant_sbx_assign} a ON a.id = r.assignid
                 WHERE a.courseid = :courseid";
        $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);
    }

    /**
     * Purge a user's Soapbox recordings in a course: delete the stored media
     * object (best-effort, so erasure removes the media not just the row) then
     * the rows. sbx_rec is keyed on the assignment, so scope via a join.
     *
     * v7.3.2: public, and $courseid is nullable. conversation_manager's
     * all-courses erasure needs the same media-deleting path -- deleting the
     * rows alone would strand the audio in object storage, which is the part of
     * a Soapbox recording that actually contains the learner's voice.
     *
     * @param int $userid
     * @param int|null $courseid null = every course
     */
    public static function purge_soapbox_recordings(int $userid, ?int $courseid = null): void {
        global $DB;
        $params = ['userid' => $userid];
        $coursejoin = '';
        if ($courseid !== null) {
            $coursejoin = ' AND a.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        try {
            $recs = $DB->get_records_sql(
                "SELECT r.id, r.storage_key, r.deck_key, r.frames_key
                   FROM {local_ai_course_assistant_sbx_rec} r
                   JOIN {local_ai_course_assistant_sbx_assign} a ON a.id = r.assignid
                  WHERE r.userid = :userid" . $coursejoin,
                $params
            );
        } catch (\Throwable $e) {
            return; // Tables absent on older installs.
        }
        if (empty($recs)) {
            return;
        }
        $storage = \local_ai_course_assistant\soapbox_storage::is_configured()
            ? new \local_ai_course_assistant\soapbox_storage() : null;
        foreach ($recs as $rec) {
            if ($storage) {
                // frames_key too: it holds a contact sheet of stills of the
                // learner's face. Deleting the row without deleting the object
                // strands it in the bucket permanently, because the cleanup task
                // walks sbx_rec rows and there would no longer be one. That is
                // the exact "erasure removes the row but leaves the media"
                // outcome this function exists to prevent, and the privacy
                // string promises these are deleted with the recording.
                foreach ([$rec->storage_key, $rec->deck_key, $rec->frames_key] as $objkey) {
                    if (!empty($objkey)) {
                        try {
                            $storage->delete_object($objkey);
                        } catch (\Throwable $e) {
                            /* backstop: bucket lifecycle rule */
                        }
                    }
                }
            }
            $DB->delete_records('local_ai_course_assistant_sbx_rec', ['id' => $rec->id]);
        }
    }

    /**
     * Export user data for approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        // GDPR subject-access export: a one-off, single-user admin request.
        // The loop walks that one learner's course contexts and, inside, their
        // conversations, so the query count is bounded by one person's history
        // rather than by site data. Reads are deliberately kept per
        // conversation so each conversation exports as its own sub-context in
        // the writer, exactly as the privacy API expects.
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_SYSTEM) {
                self::export_email_optouts($userid, $context);
                self::export_systemwide_audit($userid, $context);
                continue;
            }
            if ($context->contextlevel !== CONTEXT_COURSE) {
                continue;
            }

            $convs = $DB->get_records('local_ai_course_assistant_convs', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);

            foreach ($convs as $conv) {
                $messages = $DB->get_records('local_ai_course_assistant_msgs', [
                    'conversationid' => $conv->id,
                ], 'timecreated ASC');

                $exportedmessages = [];
                foreach ($messages as $msg) {
                    $exportedmessages[] = [
                        'role' => $msg->role,
                        'message' => $msg->message,
                        'timecreated' => transform::datetime($msg->timecreated),
                        'personalization_paused' => transform::yesno(!empty($msg->personalization_paused)),
                    ];
                }

                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), $conv->id],
                    (object) [
                        'title' => $conv->title,
                        'timecreated' => transform::datetime($conv->timecreated),
                        'personalization_paused' => transform::yesno(!empty($conv->personalization_paused)),
                        'messages' => $exportedmessages,
                    ]
                );
            }

            // Export study plans.
            $plans = $DB->get_records('local_ai_course_assistant_plans', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($plans as $plan) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'study_plans', $plan->id],
                    (object) [
                        'hours_per_week' => $plan->hours_per_week,
                        'plan_data' => $plan->plan_data,
                        'preferred_days' => $plan->preferred_days,
                        'preferred_time' => $plan->preferred_time,
                        'timecreated' => transform::datetime($plan->timecreated),
                        'timemodified' => transform::datetime($plan->timemodified),
                    ]
                );
            }

            // Export reminder preferences.
            $reminders = $DB->get_records('local_ai_course_assistant_reminders', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($reminders as $reminder) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'reminders', $reminder->id],
                    (object) [
                        'channel' => $reminder->channel,
                        'destination' => $reminder->destination,
                        'country_code' => $reminder->country_code,
                        'frequency' => $reminder->frequency,
                        'enabled' => transform::yesno($reminder->enabled),
                        'timecreated' => transform::datetime($reminder->timecreated),
                    ]
                );
            }

            // Export feedback.
            $feedbacks = $DB->get_records('local_ai_course_assistant_feedback', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($feedbacks as $feedback) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'feedback', $feedback->id],
                    (object) [
                        'rating' => $feedback->rating,
                        'comment' => $feedback->comment,
                        'browser' => $feedback->browser,
                        'os' => $feedback->os,
                        'device' => $feedback->device,
                        'screen_size' => $feedback->screen_size,
                        'user_agent' => $feedback->user_agent,
                        'page_url' => $feedback->page_url,
                        'timecreated' => transform::datetime($feedback->timecreated),
                    ]
                );
            }

            // Export survey responses.
            $surveyresps = $DB->get_records('local_ai_course_assistant_survey_resp', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($surveyresps as $resp) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'survey_responses', $resp->id],
                    (object) [
                        'surveyid' => $resp->surveyid,
                        'question_index' => $resp->question_index,
                        'answer' => $resp->answer,
                        'timecreated' => transform::datetime($resp->timecreated),
                    ]
                );
            }

            // Export user testing responses.
            $utresps = $DB->get_records('local_ai_course_assistant_ut_resp', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($utresps as $resp) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'ut_responses', $resp->id],
                    (object) [
                        'tasksetid' => $resp->tasksetid,
                        'task_index' => $resp->task_index,
                        'rating' => $resp->rating,
                        'answer' => $resp->answer,
                        'message_count' => $resp->message_count,
                        'session_minutes' => $resp->session_minutes,
                        'timecreated' => transform::datetime($resp->timecreated),
                    ]
                );
            }

            // Export audit log entries.
            $auditentries = $DB->get_records('local_ai_course_assistant_audit', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($auditentries as $entry) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'audit_log', $entry->id],
                    (object) [
                        'action' => $entry->action,
                        'ipaddress' => $entry->ipaddress,
                        'useragent' => $entry->useragent,
                        'details' => $entry->details,
                        'timecreated' => transform::datetime($entry->timecreated),
                    ]
                );
            }

            // Export practice scores.
            $scores = $DB->get_records('local_ai_course_assistant_practice_scores', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($scores as $score) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'practice_scores', $score->id],
                    (object) [
                        'session_type' => $score->session_type,
                        'overall_score' => $score->overall_score,
                        'scores' => $score->scores,
                        'ai_feedback' => $score->ai_feedback,
                        'session_duration' => $score->session_duration,
                        'session_meta' => $score->session_meta,
                        'timecreated' => transform::datetime($score->timecreated),
                    ]
                );
            }

            // Export mastery attempts (per-objective mastery signal, including the
            // conversation-derived signal written with source = conversation).
            $attempts = $DB->get_records('local_ai_course_assistant_obj_att', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($attempts as $attempt) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'mastery_attempts', $attempt->id],
                    (object) [
                        'objectiveid' => $attempt->objectiveid,
                        'source' => $attempt->source,
                        'msgid' => $attempt->msgid,
                        'iscorrect' => $attempt->iscorrect,
                        'weight' => $attempt->weight,
                        'confidence' => $attempt->confidence,
                        'timecreated' => transform::datetime($attempt->timecreated),
                    ]
                );
            }

            // Export struggle signals (short-lived engagement signal used only to
            // adjust tutor tone; 7-day TTL, never surfaced to instructors).
            $struggles = $DB->get_records('local_ai_course_assistant_struggle_signal', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            foreach ($struggles as $signal) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'struggle_signals', $signal->id],
                    (object) [
                        'session_id' => $signal->session_id,
                        'topic_hint' => $signal->topic_hint,
                        'stage1_score' => $signal->stage1_score,
                        'stage2_label' => $signal->stage2_label,
                        'followup_sent_at' => empty($signal->followup_sent_at)
                            ? null : transform::datetime($signal->followup_sent_at),
                        'timecreated' => transform::datetime($signal->timecreated),
                    ]
                );
            }

            // Export Soapbox presentation recordings (metadata + transcript;
            // the media object itself is retention-deleted). sbx_rec keys on the
            // assignment, so join to scope by course.
            $recs = $DB->get_records_sql(
                "SELECT r.*
                   FROM {local_ai_course_assistant_sbx_rec} r
                   JOIN {local_ai_course_assistant_sbx_assign} a ON a.id = r.assignid
                  WHERE r.userid = :userid AND a.courseid = :courseid",
                ['userid' => $userid, 'courseid' => $context->instanceid]
            );
            foreach ($recs as $rec) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_ai_course_assistant'), 'soapbox_recordings', $rec->id],
                    (object) [
                        'mode' => $rec->mode,
                        'status' => $rec->status,
                        'duration_seconds' => $rec->duration_seconds,
                        'transcript' => $rec->transcript,
                        'timecreated' => transform::datetime($rec->timecreated),
                        'expires_at' => empty($rec->expires_at)
                            ? null : transform::datetime($rec->expires_at),
                    ]
                );
            }

            // v7.0.5: tables that erasure purged but export never produced.
            //
            // delete_data_for_user() has covered these since v5.3.18, so an
            // Article 17 request removed them correctly. Article 15 is the other
            // half of the same right, and it was returning nothing for any of
            // them -- most consequentially _learner_memory and _profiles, which
            // hold free-text observations the model INFERRED about the learner.
            // Inferred personal data is precisely what a subject-access request
            // exists to surface, and a learner had no way to see it.
            //
            // Generic because the shapes differ but the export does not: read
            // the learner's rows for this course, hand every column except the
            // ids to the writer, and let it nest under a per-table folder.
            $latecoverage = [
                'local_ai_course_assistant_profiles',
                'local_ai_course_assistant_learner_memory',
                'local_ai_course_assistant_learner_goals',
                'local_ai_course_assistant_flashcards',
                'local_ai_course_assistant_msg_ratings',
                'local_ai_course_assistant_streak',
                'local_ai_course_assistant_outreach_log',
                'local_ai_course_assistant_avatar_sess',
                'local_ai_course_assistant_radar_sched',
                'local_ai_course_assistant_review_res',
            ];
            foreach ($latecoverage as $table) {
                if (!$DB->get_manager()->table_exists($table)) {
                    // A table added in a later release than the site is running.
                    continue;
                }
                $columns = $DB->get_columns($table);
                // v7.3.3 (F44 adjacent): review_res and radar_sched identify
                // the user as resolved_by / creator, so the userid-only guard
                // silently skipped them -- they were listed above and never
                // exported. radar_sched additionally has no courseid, which
                // the conditional below already tolerates.
                $usercol = isset($columns['userid']) ? 'userid'
                    : (isset($columns['resolved_by']) ? 'resolved_by'
                    : (isset($columns['creator']) ? 'creator' : null));
                if ($usercol === null) {
                    continue;
                }
                $conditions = [$usercol => $userid];
                if (isset($columns['courseid'])) {
                    $conditions['courseid'] = $context->instanceid;
                }
                $rows = $DB->get_records($table, $conditions);
                if (!$rows) {
                    continue;
                }
                $shortname = str_replace('local_ai_course_assistant_', '', $table);
                foreach ($rows as $row) {
                    $out = [];
                    foreach ((array) $row as $field => $value) {
                        if ($field === 'id' || $field === 'userid'
                                || $field === 'resolved_by' || $field === 'creator') {
                            continue;
                        }
                        // Any *time* column is a unix timestamp in this schema.
                        if (preg_match('/^(time|expires|last)/', $field) && is_numeric($value) && (int) $value > 0) {
                            $out[$field] = transform::datetime((int) $value);
                            continue;
                        }
                        $out[$field] = $value;
                    }
                    writer::with_context($context)->export_data(
                        [get_string('pluginname', 'local_ai_course_assistant'), $shortname, $row->id],
                        (object) $out
                    );
                }
            }

            self::export_answer_audit($userid, $context);
        }
    }

    /**
     * Export the learner's answer audit rows for one course (8.4.0).
     *
     * Every row is exported, answers and verdicts, live or redacted: the sources, rules fired, verdicts,
     * hashes and timestamps are data about the learner's own questions. A live row also carries its question,
     * answer and claim text, which are the learner's own; a redacted row has none left to export.
     *
     * @param int $userid
     * @param \context $context A course context.
     */
    private static function export_answer_audit(int $userid, \context $context): void {
        global $DB;
        if (!$DB->get_manager()->table_exists(answer_audit::TABLE)) {
            return;
        }
        $rows = answer_audit::rows_for_export((int) $context->instanceid, ['userid' => $userid]);
        foreach ($rows as $row) {
            $id = $row['id'];
            unset($row['id'], $row['userid']);
            foreach (['timecreated', 'timeredacted'] as $field) {
                if (!empty($row[$field])) {
                    $row[$field] = transform::datetime($row[$field]);
                }
            }
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_ai_course_assistant'), 'answer_audit', $id],
                (object) $row
            );
        }
    }

    /**
     * Export the user's email opt-outs at the system context.
     *
     * These were exported by nothing before issue #284, because the row's
     * courseid is null and every other export path is per course. The address
     * is the learner's own, so it belongs in their subject access response
     * along with what they unsubscribed from and when.
     *
     * @param int $userid
     * @param \context $context The system context.
     */
    private static function export_email_optouts(int $userid, \context $context): void {
        global $DB;

        [$where, $params] = self::email_optout_match($userid);
        if ($where === '') {
            return;
        }

        try {
            $rows = $DB->get_records_select(
                'local_ai_course_assistant_email_optout', $where, $params, 'timecreated ASC');
        } catch (\Throwable $e) {
            return;
        }

        if (!$rows) {
            return;
        }

        $data = [];
        foreach ($rows as $row) {
            $data[] = (object) [
                'email' => $row->email,
                'optout_type' => $row->optout_type,
                'timecreated' => transform::datetime($row->timecreated),
            ];
        }

        writer::with_context($context)->export_data(
            [get_string('privacy:path:email_optout', 'local_ai_course_assistant')],
            (object) ['optouts' => $data]
        );
    }

    /**
     * Export audit rows the learner generated outside any course.
     *
     * Issue #285. consent_given and data_download_self are recorded with
     * courseid 0, and the row holds the learner's IP address and user agent.
     * The per-course export above keys on the course context, so these were
     * disclosed to nobody. Shape matches that export deliberately, so a reader
     * of the bundle sees the same fields in both places.
     *
     * @param int $userid
     * @param \context $context The system context.
     */
    private static function export_systemwide_audit(int $userid, \context $context): void {
        global $DB;

        try {
            $entries = $DB->get_records('local_ai_course_assistant_audit',
                ['userid' => $userid, 'courseid' => 0], 'timecreated ASC');
        } catch (\Throwable $e) {
            return;
        }

        foreach ($entries as $entry) {
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_ai_course_assistant'), 'audit_log', $entry->id],
                (object) [
                    'action' => $entry->action,
                    'ipaddress' => $entry->ipaddress,
                    'useragent' => $entry->useragent,
                    'details' => $entry->details,
                    'timecreated' => transform::datetime($entry->timecreated),
                ]
            );
        }
    }

    /**
     * Delete all data for all users in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        // Also redacts the course's answer audit (8.4.0): delete_course_data() calls
        // answer_audit::redact_for_course() before it deletes any message.
        conversation_manager::delete_course_data($context->instanceid);
        $DB->delete_records('local_ai_course_assistant_plans', ['courseid' => $context->instanceid]);
        $DB->delete_records('local_ai_course_assistant_reminders', ['courseid' => $context->instanceid]);
        $DB->delete_records('local_ai_course_assistant_feedback', ['courseid' => $context->instanceid]);
        $DB->delete_records('local_ai_course_assistant_survey_resp', ['courseid' => $context->instanceid]);
        $DB->delete_records('local_ai_course_assistant_ut_resp', ['courseid' => $context->instanceid]);
        $DB->delete_records('local_ai_course_assistant_audit', ['courseid' => $context->instanceid]);
        $DB->delete_records('local_ai_course_assistant_practice_scores', ['courseid' => $context->instanceid]);

        // Soapbox recordings, which this used to leave behind entirely.
        //
        // The row carries the TRANSCRIPT, and storage_key points at the video
        // in the bucket, so a course-context purge deleted the learner's score
        // and kept the recording of them saying it. The bucket object outlived
        // the purge too: the retention task walks sbx_rec rows, so deleting the
        // row without the object strands it, and not deleting the row at all
        // left both.
        //
        // Done per learner through purge_soapbox_recordings() rather than as a
        // courseid delete, because sbx_rec has no courseid: it hangs off
        // sbx_assign, and the object deletion has to happen per row anyway.
        try {
            $userids = $DB->get_fieldset_sql(
                "SELECT DISTINCT r.userid
                   FROM {local_ai_course_assistant_sbx_rec} r
                   JOIN {local_ai_course_assistant_sbx_assign} a ON a.id = r.assignid
                  WHERE a.courseid = :courseid",
                ['courseid' => $context->instanceid]
            );
            foreach ($userids as $uid) {
                self::purge_soapbox_recordings((int) $uid, (int) $context->instanceid);
            }
            // Children before the parent. sbx_topic has no courseid: assignid is
            // its only link to a course, so deleting the assignment first leaves
            // the topic rows pointing at nothing and unreachable forever.
            // get_topics() is keyed on assignid, and observer::course_deleted()
            // resolves topics by selecting sbx_assign WHERE courseid, which by
            // then returns nothing and skips straight past them.
            //
            // Both existing deleters already do this in this order:
            // soapbox_assignment_manager::delete_assignment() and
            // observer::CHILD_TABLES, whose comment says why -- "children first:
            // their parent ids have to still be resolvable".
            $assignids = $DB->get_fieldset_select(
                'local_ai_course_assistant_sbx_assign',
                'id',
                'courseid = :courseid',
                ['courseid' => $context->instanceid]
            );
            if (!empty($assignids)) {
                [$insql, $inparams] = $DB->get_in_or_equal($assignids, SQL_PARAMS_NAMED, 'aid');
                $DB->delete_records_select(
                    'local_ai_course_assistant_sbx_topic',
                    "assignid {$insql}",
                    $inparams
                );
            }
            $DB->delete_records('local_ai_course_assistant_sbx_assign', ['courseid' => $context->instanceid]);
        } catch (\Throwable $e) {
            // Tables absent on older installs, consistent with the guard in
            // purge_soapbox_recordings() itself. Logged rather than swallowed:
            // this is the terminal statement of a data-deletion request, so a
            // failure here means core marks the request satisfied while the data
            // is still there and nobody is told. The observer solves the same
            // problem the same way.
            debugging(
                'SOLA: Soapbox purge failed for course ' . $context->instanceid . ': ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
            return;
        }
    }

    /**
     * Delete data for a specific user in approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        // Erasure for one learner: bounded by that learner's course contexts,
        // and the inner loops below are over hard-coded lists of this plugin's
        // own tables, so the statement count is fixed per context.
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_COURSE) {
                continue;
            }

            // 8.4.0: the answer audit is redacted, not deleted (see get_metadata), for this approved course
            // only, and before the conversations go: rows whose conversation no longer exists are reached too.
            answer_audit::redact_for_course((int) $context->instanceid, (int) $userid);

            $convs = $DB->get_records('local_ai_course_assistant_convs', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);

            foreach ($convs as $conv) {
                conversation_manager::clear_conversation($conv->id, $userid);
            }

            $DB->delete_records('local_ai_course_assistant_plans', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_reminders', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_feedback', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_survey_resp', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_ut_resp', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_audit', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_practice_scores', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);

            // v5.3.18: cover the tables added in v3.x–v5.3 that were
            // declared in the metadata above but were never purged here.
            // Without these, a learner who exercises Moodle's Article 17
            // erasure right via Site administration → Users → Privacy
            // would keep their carryover-memory and outreach state.
            $courseidkeyed = [
                'local_ai_course_assistant_msg_ratings',
                'local_ai_course_assistant_profiles',
                'local_ai_course_assistant_obj_att',
                'local_ai_course_assistant_flashcards',
                'local_ai_course_assistant_avatar_sess',
                'local_ai_course_assistant_learner_goals',
                'local_ai_course_assistant_learner_memory',
                'local_ai_course_assistant_streak',
                'local_ai_course_assistant_struggle_signal',
                'local_ai_course_assistant_outreach_log',
            ];
            // Bounded loop: one DELETE per hard-coded plugin table.
            foreach ($courseidkeyed as $table) {
                try {
                    $DB->delete_records($table, [
                        'userid' => $userid,
                        'courseid' => $context->instanceid,
                    ]);
                } catch (\Throwable $e) {
                    /* table absent on older installs */
                }
            }
            // Tables keyed on a different user-field name.
            try {
                $DB->delete_records('local_ai_course_assistant_review_res', [
                    'resolved_by' => $userid,
                    'courseid' => $context->instanceid,
                ]);
            } catch (\Throwable $e) {
                /* ignore */
            }
            try {
                // Keyed on creator alone: this table has no courseid column
                // (it stores a comma-separated `courseids` list), so passing one
                // raised a dml_exception straight into the swallow below and the
                // rows were never deleted by ANY path. A schedule is the
                // creator's own admin config, so user-scoped deletion is right.
                $DB->delete_records('local_ai_course_assistant_radar_sched', [
                    'creator' => $userid,
                ]);
            } catch (\Throwable $e) {
                /* ignore */
            }
            // v6.8.20 Soapbox recordings (assignid-keyed; delete the storage
            // object too so erasure removes the media, not just the row).
            self::purge_soapbox_recordings($userid, (int) $context->instanceid);
        }

        // v5.10.x: email opt-out is user-global (courseid may be null), so it
        // is purged by userid once, outside the per-course loop. Covers the
        // case the 2026-06-08 audit flagged where a hard-deleted user would
        // otherwise leave opt-out rows containing their email behind.
        // Issue #284: this runs now, because discovery returns the system
        // context for a user holding opt-out rows. Before that it could not,
        // and the address survived both erasure and account deletion.
        //
        // Erasing the row does re-subscribe that address, because the
        // suppression IS the data. That is the correct outcome for an erasure
        // request whose whole subject is the learner's email address.
        try {
            [$where, $params] = self::email_optout_match($userid);
            if ($where !== '') {
                $DB->delete_records_select(
                    'local_ai_course_assistant_email_optout', $where, $params);
            }
        } catch (\Throwable $e) {
            /* table absent on older installs */
        }

        // Issue #285: audit rows outside any course. Consistent with the
        // per-course audit deletion above, which already removes these rows
        // when they carry a course.
        try {
            $DB->delete_records('local_ai_course_assistant_audit',
                ['userid' => $userid, 'courseid' => 0]);
        } catch (\Throwable $e) {
            /* table absent on older installs */
        }
    }

    /**
     * Delete data for specific users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }

        $userids = $userlist->get_userids();
        foreach ($userids as $userid) {
            // 8.4.0: the answer audit is redacted, not deleted, in this course context only.
            answer_audit::redact_for_course((int) $context->instanceid, (int) $userid);

            $convs = $DB->get_records('local_ai_course_assistant_convs', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);

            foreach ($convs as $conv) {
                conversation_manager::clear_conversation($conv->id, $userid);
            }

            $DB->delete_records('local_ai_course_assistant_plans', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_reminders', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_feedback', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_survey_resp', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_ut_resp', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_audit', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);
            $DB->delete_records('local_ai_course_assistant_practice_scores', [
                'userid' => $userid,
                'courseid' => $context->instanceid,
            ]);

            // v5.3.18: same coverage extension as delete_data_for_user.
            $courseidkeyed = [
                'local_ai_course_assistant_msg_ratings',
                'local_ai_course_assistant_profiles',
                'local_ai_course_assistant_obj_att',
                'local_ai_course_assistant_flashcards',
                'local_ai_course_assistant_avatar_sess',
                'local_ai_course_assistant_learner_goals',
                'local_ai_course_assistant_learner_memory',
                'local_ai_course_assistant_streak',
                'local_ai_course_assistant_struggle_signal',
                'local_ai_course_assistant_outreach_log',
            ];
            // Bounded loop: one DELETE per hard-coded plugin table.
            foreach ($courseidkeyed as $table) {
                try {
                    $DB->delete_records($table, [
                        'userid' => $userid,
                        'courseid' => $context->instanceid,
                    ]);
                } catch (\Throwable $e) {
                    /* ignore */
                }
            }
            try {
                $DB->delete_records('local_ai_course_assistant_review_res', [
                    'resolved_by' => $userid,
                    'courseid' => $context->instanceid,
                ]);
            } catch (\Throwable $e) {
                /* ignore */
            }
            try {
                // Keyed on creator alone: this table has no courseid column
                // (it stores a comma-separated `courseids` list), so passing one
                // raised a dml_exception straight into the swallow below and the
                // rows were never deleted by ANY path. A schedule is the
                // creator's own admin config, so user-scoped deletion is right.
                $DB->delete_records('local_ai_course_assistant_radar_sched', [
                    'creator' => $userid,
                ]);
            } catch (\Throwable $e) {
                /* ignore */
            }
            // v6.8.20 Soapbox recordings (assignid-keyed; also drop the object).
            self::purge_soapbox_recordings($userid, (int) $context->instanceid);
            // v5.10.x: email opt-out is user-global; purge by userid.
            try {
                [$optwhere, $optparams] = self::email_optout_match((int) $userid);
                if ($optwhere !== '') {
                    $DB->delete_records_select(
                        'local_ai_course_assistant_email_optout', $optwhere, $optparams);
                }
            } catch (\Throwable $e) {
                /* ignore */
            }
        }
    }
}
