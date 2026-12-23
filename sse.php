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
 * SSE streaming endpoint for AI tutor chat.
 *
 * This endpoint receives a user message, streams the AI response
 * token-by-token using Server-Sent Events.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025-2026 Tom Caswell & David Ta / Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/lib/filelib.php'); // Required for \curl class used by embedding providers.

use local_ai_course_assistant\conversation_manager;
use local_ai_course_assistant\context_builder;
use local_ai_course_assistant\provider\base_provider;
use local_ai_course_assistant\zendesk_client;
use local_ai_course_assistant\sis_knowledge;
use local_ai_course_assistant\sis_support;
use local_ai_course_assistant\rate_limiter;
use local_ai_course_assistant\audit_logger;
use local_ai_course_assistant\content_indexer;
use local_ai_course_assistant\rag_retriever;

/**
 * Scrub leaked system prompt fragments, PII, and credentials from LLM
 * output before it reaches the student. Thin wrapper: the logic lives in
 * \local_ai_course_assistant\response_safety (shared with send_message).
 *
 * @param string $response
 * @return string Cleaned response.
 */
function local_ai_course_assistant_filter_response_safety(string $response): string {
    return \local_ai_course_assistant\response_safety::filter($response);
}

/**
 * Build the provider for a chat turn: the admin LLM picker's choice, or the course's configured provider with the
 * premium escalation router on top (8.7.0: moved here unchanged from the turn body, so a turn with an image can build
 * and check it before its question is stored).
 *
 * @param string $clientprovider Admin LLM picker provider from the request ('' for none).
 * @param string $clientmodel Admin LLM picker model from the request.
 * @param int $courseid
 * @param string $message The learner's text (the premium router reads it).
 * @param \stdClass $conv The conversation row.
 * @param array|null $imageturn The checked image, or null.
 * @return array [provider, effective provider name, picker provider, picker model]
 */
function local_ai_course_assistant_sse_build_provider(
    string $clientprovider,
    string $clientmodel,
    int $courseid,
    string $message,
    $conv,
    ?array $imageturn
): array {
    global $USER;
    // Create provider. The admin LLM picker can override the provider and model for side-by-side comparison,
    // but only while the chat_show_model_picker setting is on and the user holds the manage capability in this
    // course. In every other case request_override() empties both values, so a crafted request cannot pick a
    // model, and learners always get the course or site default.
    [$clientprovider, $clientmodel] = \local_ai_course_assistant\model_picker::request_override(
        $clientprovider,
        $clientmodel,
        $courseid
    );
    if ($clientprovider !== '') {
        $provider = base_provider::create_for_comparison($clientprovider, $clientmodel, $courseid);
        $effectiveprovidername = $clientprovider;
    } else {
        $provider = base_provider::create_from_config($courseid);
        $effectiveprovidername = (\local_ai_course_assistant\course_config_manager::get_effective_config($courseid)['provider']
            ?? get_config('local_ai_course_assistant', 'provider')) ?: '';

        // v5.12.0: premium escalation tier (A.10 follow-on). When enabled,
        // per-turn routing checks the user message against admin-configured
        // regex triggers (and any course-allowlist tags); matching turns
        // route to the premium provider (Opus 4.8 by default) instead of
        // the workhorse. Admin-LLM-picker overrides skip this path —
        // explicit admin choice always wins. On any router or instantiation
        // failure, falls back to the workhorse provider.
        $premiumdecision = \local_ai_course_assistant\premium_router::decide($message, $courseid);
        if (!empty($premiumdecision['escalate'])) {
            try {
                $escalated = base_provider::create_for_comparison(
                    $premiumdecision['provider'],
                    $premiumdecision['model'],
                    $courseid
                );
                // 8.7.0 (#384): a turn with an image stays on the workhorse when the premium model can't read it.
                $imageok = $imageturn === null
                    || \local_ai_course_assistant\image_input::provider_reads_images($escalated);
                if ($imageok) {
                    $provider = $escalated;
                    $effectiveprovidername = $premiumdecision['provider'];
                    \local_ai_course_assistant\premium_router::log_decision(
                        (int) $conv->id,
                        (int) $USER->id,
                        $courseid,
                        $premiumdecision
                    );
                }
            } catch (\Throwable $e) {
                debugging('premium_router escalation failed, staying on workhorse: '
                    . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }
    return [$provider, $effectiveprovidername, $clientprovider, $clientmodel];
}

// Enforce POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die();
}

require_login();
require_sesskey();

\local_ai_course_assistant\security::send_security_headers();

$courseid   = required_param('courseid', PARAM_INT);
// PARAM_RAW is required: this is the learner's chat turn. It legitimately carries
// newlines, quotes, LaTeX, fenced code blocks and non-Latin scripts, all of which
// PARAM_TEXT/PARAM_NOTAGS would corrupt. Strict handling happens downstream: the
// string is stored via $DB (parameterised), sent to the provider as a JSON string,
// and rendered client-side through the markdown renderer, never as raw HTML.
$message    = required_param('message', PARAM_RAW);
$lang       = optional_param('lang', '', PARAM_ALPHA);      // ISO 639-1 language preference.
// Where that language came from ('saved' = the learner chose it in SOLA, anything else = a
// browser default) and a language the learner already declined to switch to this session.
$langsource = optional_param('langsource', '', PARAM_ALPHA);
$langhold   = optional_param('langhold', '', PARAM_TEXT);  // Comma-separated codes.
// 1 when the browser sends the same question again after the language question: it is already stored once.
$resend     = optional_param('resend', 0, PARAM_BOOL);
$pageid     = optional_param('pageid', 0, PARAM_INT);       // Course-module ID of the current page.
$pagetitle  = optional_param('pagetitle', '', PARAM_TEXT);  // Title of the current resource/activity.
$coachstyle = optional_param('coachingstyle', '', PARAM_ALPHA); // Coaching style: coach, buddy, tutor.
$timelimit  = optional_param('timelimit', 0, PARAM_INT);      // Time constraint in minutes (0 = none).
$firstgen        = optional_param('firstgen', 0, PARAM_BOOL);      // First-generation student mode.
$readinglevel    = optional_param('readinglevel', '', PARAM_ALPHA); // Accessibility: '', 'simple', 'standard'.
$completion      = optional_param('completion', 0, PARAM_INT);      // Course completion percentage (0-100).
$interactiontype = optional_param('interaction_type', 'chat', PARAM_ALPHA); // Interaction mode: chat, voice, quiz, etc.
// 8.4.0: 'correction' is written only by correction_notice. Taken from a request (in any case: MySQL compares
// case-insensitively) it would let a learner tag their own rows so the conversation cap skips them and real
// corrections are rate limited away. add_message() maps it again for any other caller.
$interactiontype = conversation_manager::request_interaction_type($interactiontype);
$logonly         = optional_param('log_only', 0, PARAM_BOOL);              // Log a system message without AI call.
$clientprovider  = optional_param('provider', '', PARAM_ALPHA);            // Admin LLM picker override.
// Admin LLM picker model override. Model ids are vendor slugs containing dots and
// slashes ("gemini-2.5-flash", "meta-llama/Llama-3.1-8B-Instruct") that
// PARAM_ALPHANUMEXT would strip; PARAM_TEXT is lossless for those and strips
// markup, and trim() preserves the previous PARAM_RAW_TRIMMED behaviour.
$clientmodel     = trim(optional_param('model', '', PARAM_TEXT));
// 8.7.0 (#384): one attached image, base64, or '' (the only value a browser sends while image input is off).
// PARAM_RAW because image_input::prepare() decodes it strictly itself. It is checked before anything is stored, held in
// memory for this request only and never written anywhere; the request copies are dropped at once.
$imagedata       = optional_param('image', '', PARAM_RAW);
unset($_POST['image'], $_REQUEST['image']);

// Log-only mode: record a cost/usage entry without calling the AI provider.
if ($logonly) {
    header('Content-Type: application/json');
    $context = context_course::instance($courseid);
    \local_ai_course_assistant\support_mode::require_use(
        (int) $courseid,
        $context
    );
    $userid = $USER->id;
    $conv = conversation_manager::get_or_create_conversation($userid, $courseid);
    // Parse duration from message like "[Realtime Voice Session: 120s]".
    $durationsec = 0;
    if (preg_match('/(\d+)s/', $message, $m)) {
        $durationsec = (int) $m[1];
    }
    $approxtokens = max(1, $durationsec * 50);
    conversation_manager::add_message(
        $conv->id,
        $userid,
        $courseid,
        'system',
        $message,
        0,
        'openai_realtime',
        $approxtokens,
        0,
        'gpt-4o-realtime',
        // F81: hardcoded. The only log-only client is the realtime session
        // logger, whose 'practice_pronunciation' arrives PARAM_ALPHA-mangled as
        // 'practicepronunciation' -- in no voice list, so realtime audio spend
        // landed in "other". 'voice' is the bucket both spend_guard and
        // token_analytics read.
        'voice',
        $pageid ?: null
    );
    echo json_encode(['logged' => true]);
    exit;
}

// English lock: force English for ELL courses regardless of student language preference.
$englishlock = get_config('local_ai_course_assistant', 'english_lock_course_' . $courseid);
$langsource = \local_ai_course_assistant\language_support::normalise_source($langsource);
if ($englishlock) {
    $lang = 'en';
    $langsource = \local_ai_course_assistant\language_support::SOURCE_LOCKED;
}
$lang       = \local_ai_course_assistant\language_support::normalise($lang);
$langhold   = \local_ai_course_assistant\language_support::normalise_list($langhold);

// Validate context and capability.
$context = context_course::instance($courseid);
\local_ai_course_assistant\support_mode::require_use(
    (int) $courseid,
    $context
);

// v5.5.4: derive caller role for downstream branches (e.g., post-response
// student-profile auto-update). Anyone without the manage capability is a
// student-grade caller; admins/teachers skip the profile refresh path.
//
// v5.5.5: explicit is_siteadmin() OR clause + default $doanything=true so
// site admins resolve to 'staff' via the siteadmin short-circuit. v5.5.4
// passed $doanything=false which bypassed the short-circuit and caused
// admins to be evaluated as student-grade callers, triggering an
// unnecessary student_profile_manager::generate_profile call on every
// admin chat.
$userrole = (is_siteadmin($USER->id)
    || has_capability('local/ai_course_assistant:manage', $context, $USER->id))
    ? 'staff' : 'student';

// Rate limiting checks.
if (rate_limiter::is_rate_limited($USER->id, 'sse_stream', 20, 60)) {
    http_response_code(429);
    header('Retry-After: 60');
    echo json_encode(['error' => get_string('chat:error_ratelimit', 'local_ai_course_assistant')]);
    die();
}

if (rate_limiter::is_ip_rate_limited('sse_stream', 100, 60)) {
    http_response_code(429);
    header('Retry-After: 60');
    echo json_encode(['error' => get_string('error_rate_limit_ip', 'local_ai_course_assistant')]);
    die();
}

// Disable compression — it buffers output and breaks SSE streaming.
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', 1);
}
@ini_set('zlib.output_compression', 'Off');
@ini_set('output_buffering', 'Off');

// Set SSE headers.
// v7.1.1: keep running if the learner closes the tab. The reply row is written
// only after the stream completes, so without this PHP aborts at the next flush
// and the turn vanishes -- indistinguishable from a provider error, which is why
// 9.5% of conversations had a question and no answer and no way to tell which.
// We still record that the client went away; see $streamoutcome below.
ignore_user_abort(true);

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');
header('Connection: keep-alive');

// Critical: close the session to avoid blocking other user requests.
\core\session\manager::write_close();

// Discard all output buffers (do NOT flush — that sends buffered Moodle
// init content which would corrupt the SSE stream).
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Ensure each echo/flush goes directly to the client without buffering.
ob_implicit_flush(true);

/**
 * Send the replace event a failed turn still owes the browser (8.4.0 red team, RT8).
 *
 * A guidance rule replaced an answer the learner had already seen streamed, and the turn failed before the replace
 * event went out (it is sent after the message is saved). Without it the blocked text would stay on the screen next
 * to the error. There is no saved message, so the id is 0. Never throws.
 *
 * @param array|null $replace ['text' => ..., 'reason' => ...] or null when nothing was replaced
 * @param bool $sent whether the replace event was already sent
 * @return void
 */
function local_ai_course_assistant_send_pending_replace($replace, bool $sent): void {
    try {
        if (!$sent && is_array($replace) && isset($replace['text'])) {
            local_ai_course_assistant_sse_send(['replace' => (string) $replace['text'], 'messageid' => 0,
                'reason' => (string) ($replace['reason'] ?? '')]);
        }
    } catch (\Throwable $ignore) {
        debugging('could not send the pending replace: ' . get_class($ignore), DEBUG_DEVELOPER);
    }
}

/**
 * Record a turn that failed, so it is not silently missing.
 *
 * v7.1.1. Before this, a provider error wrote nothing at all: the learner's
 * question was already saved, the reply never was, and the conversation was
 * indistinguishable from one where the learner simply walked away. That is 9.5%
 * of conversations on production with no way to tell a bug from a bounce.
 *
 * Best-effort and never throws — this runs inside a catch block, and an error
 * while recording an error must not replace the original.
 *
 * @param mixed $conv Conversation record, or null if we never got one.
 * @param int $userid
 * @param int $courseid
 * @param string $partial Whatever had streamed before the failure.
 * @param string $errclass Exception class. Used for diagnostics only; it must
 *        never reach the stored message, which the learner reads back.
 * @param int|null $pageid
 * @param string $interactiontype
 * @param string $learnertext What the learner was shown at the time. Persisted
 *        verbatim when present, so a refusal replays as the notice they saw
 *        rather than as an internal identifier.
 * @param object|null $provider The provider that failed, when one was built.
 *        v7.8.0: its id and model are recorded on the row, so the watcher of a
 *        model switch can count a model's failures; they were stored blank.
 * @param string $outcome stream_outcome to store: 'provider_error' (the default) or 'blocked' for a pause
 *        or a guard refusal, so those are not counted as failures (v7.8.8, see
 *        conversation_manager::failed_turn_outcome()).
 * @return void
 */
function local_ai_course_assistant_record_failed_turn(
    $conv,
    int $userid,
    int $courseid,
    string $partial,
    string $errclass,
    ?int $pageid,
    string $interactiontype,
    string $learnertext = '',
    $provider = null,
    string $outcome = 'provider_error'
): void {
    $providerid = '';
    $modelname = null;
    try {
        if (is_object($provider) && method_exists($provider, 'provider_id')) {
            $providerid = (string) $provider->provider_id();
        }
        if (is_object($provider) && method_exists($provider, 'model_id')) {
            $modelname = (string) $provider->model_id() ?: null;
        }
    } catch (\Throwable $ignore) {
        $providerid = '';
        $modelname = null;
    }
    try {
        if (empty($conv->id) || empty($userid)) {
            return;
        }
        \local_ai_course_assistant\conversation_manager::add_message(
            (int) $conv->id,
            $userid,
            $courseid,
            'assistant',
            // Never the exception class. This column is replayed into the
            // learner's history, so a pause used to come back as
            // "[no response: core\exception\moodle_exception]" once the page
            // was reloaded -- the friendly notice existed only in the live
            // stream and was never stored. $errclass stays for the audit row.
            \local_ai_course_assistant\conversation_manager::failed_turn_text($partial, $learnertext),
            0,
            $providerid,
            null,
            null,
            $modelname,
            $interactiontype,
            $pageid ?: null,
            null,
            null,
            $outcome
        );
    } catch (\Throwable $ignore) {
        // Deliberately swallowed: see the docblock.
        debugging('could not record failed turn: ' . $ignore->getMessage(), DEBUG_DEVELOPER);
    }
}

/**
 * Send an SSE data event.
 *
 * @param array $data Data to encode as JSON.
 */
function local_ai_course_assistant_sse_send(array $data): void {
    $json = json_encode($data);
    if ($json === false) {
        // Emitting the empty frame silently drops the payload. Say so instead:
        // a swallowed encode error here is what made the UTF-8 split defect
        // invisible for so long.
        debugging('SOLA SSE frame failed to encode: ' . json_last_error_msg(), DEBUG_DEVELOPER);
        return;
    }
    echo 'data: ' . $json . "\n\n";
    if (ob_get_level() > 0) {
        ob_flush();
    }
    flush();
}

/**
 * Send an SSE keepalive comment (8.4.0): keeps a held answer's connection open; the browser's parser skips it.
 */
function local_ai_course_assistant_sse_keepalive(): void {
    echo \local_ai_course_assistant\answer_hold::KEEPALIVE_FRAME;
    if (ob_get_level() > 0) {
        ob_flush();
    }
    flush();
}

// 8.7.0 (#384): the checked image for this turn, or null (always null while image input is off), and the provider
// built for it before its question is stored.
$imageturn = null;
$imageprovider = null;
try {
    $userid = $USER->id;

    // Check plugin is enabled.
    if (!get_config('local_ai_course_assistant', 'enabled')) {
        local_ai_course_assistant_sse_send(['error' => get_string('chat:error_notconfigured', 'local_ai_course_assistant')]);
        die();
    }

    // Get or create conversation.
    $conv = conversation_manager::get_or_create_conversation($userid, $courseid);
    // 8.5.0 (#383): whether the learner paused saved personalization for this chat. Read once per turn from the
    // chat's own row; it only changes what the prompt carries and whether the profile and memory notes learn from
    // this turn. Storage, counting, caps, audit and safety below run exactly as for any other turn.
    $personalizationpaused = \local_ai_course_assistant\personalization_pause::is_paused((int) $userid, (int) $courseid);

    // Check if off-topic lockout is active.
    $offtopicenabled = get_config('local_ai_course_assistant', 'offtopic_enabled');
    $offtopicmax = (int) (get_config('local_ai_course_assistant', 'offtopic_max') ?: 3);
    $offtopicaction = get_config('local_ai_course_assistant', 'offtopic_action') ?: 'warn';
    $lockoutminutes = (int) (get_config('local_ai_course_assistant', 'offtopic_lockout_duration') ?: 30);

    // Check time-based lockout.
    if ($offtopicenabled && !empty($conv->offtopic_locked_until) && time() < (int) $conv->offtopic_locked_until) {
        $remaining = (int) $conv->offtopic_locked_until - time();
        $remainingmins = ceil($remaining / 60);
        $lockoutmsg = get_string('chat:offtopic_locked', 'local_ai_course_assistant', $remainingmins);
        local_ai_course_assistant_sse_send(['token' => $lockoutmsg]);
        local_ai_course_assistant_sse_send(['done' => true, 'locked' => true, 'locked_until' => (int) $conv->offtopic_locked_until]);
        die();
    }

    // Clear expired lockout.
    if (!empty($conv->offtopic_locked_until) && time() >= (int) $conv->offtopic_locked_until) {
        global $DB;
        $DB->set_field('local_ai_course_assistant_convs', 'offtopic_locked_until', null, ['id' => $conv->id]);
        $DB->set_field('local_ai_course_assistant_convs', 'offtopic_count', 0, ['id' => $conv->id]);
        $conv->offtopic_count = 0;
        $conv->offtopic_locked_until = null;
    }

    // v7.2.9 (S11): this check moved ABOVE the persist and the audit row.
    // It used to sit ~140 lines further down, so a turn refused by the lock
    // had already written the learner's message to their visible transcript
    // and an audit row saying `message_sent` -- the transcript gained a
    // question with no answer under it, and the one row an integrity review
    // would read said the opposite of what happened. Nothing between here
    // and the old position is needed to evaluate the lock.
    //
    // v7.1.0: refuse outright while the learner is sitting a quiz. The provider
    // chokepoint in base_provider enforces this for every surface, but doing it
    // here too means the learner gets a clear explanation over SSE rather than a
    // generic provider error, and the refusal costs nothing when it does not
    // apply. Admins and CLI are exempt via the same conditions used there.
    // v7.2.5: scoped to this course. See quiz_lock -- site-wide meant one
    // forgotten attempt anywhere disabled the assistant in every course.
    // No is_siteadmin() carve-out: base_provider refuses admins too since
    // v7.2.4, so exempting them here only replaces a clear explanation with a
    // generic provider error.
    $lockedattempt = (!CLI_SCRIPT && !empty($USER->id))
        ? \local_ai_course_assistant\quiz_lock::active_attempt(
            (int) $USER->id,
            \local_ai_course_assistant\support_mode::integrity_scope((int) $courseid)
        )
        : null;
    if ($lockedattempt !== null) {
        // v7.2.7: record the refusal. Without this the audit log cannot tell a
        // blocked turn from an ordinary one, which is the single row an
        // academic-integrity review would want.
        \local_ai_course_assistant\quiz_lock::record_refusal(
            (int) $USER->id,
            (int) $courseid,
            $lockedattempt,
            'chat'
        );
        local_ai_course_assistant_sse_send([
            // branding::str, not get_string: the string carries a [[tutorshort]]
            // token and the SSE token path does no brand resolution, so a bare
            // get_string streams the literal token to the learner.
            'token' => \local_ai_course_assistant\branding::str('quizlock:blocked'),
        ]);
        local_ai_course_assistant_sse_send(['done' => true]);
        exit;
    }

    // 8.7.0 (#384): an attached image is checked here, before the question is stored or anything is spent: the site
    // and course switches, the page (never a quiz), the bytes (type by magic bytes, size, pixels, decodes; re-encoded
    // without metadata) and the configured model. A refused image stops the turn with a plain reason; the browser
    // puts the question back in the box so it can be sent as text. Nothing is stored for a refused image.
    if ($imagedata !== '') {
        try {
            $imageturn = \local_ai_course_assistant\image_input::prepare(
                (string) $imagedata,
                (int) $courseid,
                (int) $pageid,
                (int) $userid
            );
        } catch (\local_ai_course_assistant\image_input_exception $imageerr) {
            audit_logger::log('image_refused', $userid, $courseid, ['reason' => $imageerr->reason]);
            local_ai_course_assistant_sse_send(['error' => $imageerr->getMessage(), 'imagerefused' => $imageerr->reason]);
            exit;
        }
        $imagedata = '';
        // Build the client that will answer now, before the question is stored or an embedding is paid for, and
        // check that it (and every failover backup) reads images. A refusal here stores nothing; the same client is
        // used for the turn below.
        try {
            $imageprovider = local_ai_course_assistant_sse_build_provider(
                $clientprovider,
                $clientmodel,
                (int) $courseid,
                (string) $message,
                $conv,
                $imageturn
            );
        } catch (\local_ai_course_assistant\provider\chat_refused_exception $refused) {
            // A guard (emergency stop, rate limit, spend cap with no failover) refused the turn: nothing is stored.
            audit_logger::log('image_refused', $userid, $courseid, ['reason' => 'blocked']);
            local_ai_course_assistant_sse_send(['error' => $refused->getMessage(), 'imagerefused' => 'blocked']);
            exit;
        }
        if (!\local_ai_course_assistant\image_input::provider_reads_images($imageprovider[0])) {
            audit_logger::log('image_refused', $userid, $courseid, ['reason' => 'model']);
            local_ai_course_assistant_sse_send(['error' => \local_ai_course_assistant\image_input::refusal_text('model'),
                'imagerefused' => 'model']);
            exit;
        }
    }

    // Save user message with interaction context. A resend after the language
    // question is the question the history already holds, so it is not stored twice.
    $usermsgid = $resend ? 0 : conversation_manager::add_message(
        $conv->id,
        $userid,
        $courseid,
        'user',
        // 8.7.0 (#384): with an image, the text plus a placeholder; the image itself is never stored.
        $imageturn !== null ? \local_ai_course_assistant\image_input::stored_text($message) : $message,
        0,
        '',
        null,
        null,
        null,
        $interactiontype,
        $pageid ?: null
    );

    // Audit log the message.
    audit_logger::log('message_sent', $userid, $courseid, [
        'conversation_id' => $conv->id,
        'role' => 'user',
        'message_length' => strlen($message),
    ]);

    // v5.3.0: record activity for streak tracking. Idempotent within a day.
    // Also feed stage-1 struggle classifier from the user's message — score is
    // pure-function on the text, then a single insert. No external IO.
    try {
        $milestonereached = \local_ai_course_assistant\streak_tracker::record_activity($userid, $courseid);
        // Crossing 7/30/completion is dispatched by the daily scheduled task,
        // not from inside the request, to avoid double-firing under race.
        unset($milestonereached);
    } catch (\Throwable $e) {
        debugging('streak_tracker failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
    try {
        $score = \local_ai_course_assistant\struggle_classifier::stage1_score((string)$message);
        if ($score > 0) {
            $sessid = substr(sha1($userid . '|' . $courseid . '|' . userdate(time(), '%Y-%m-%d')), 0, 32);
            $topichint = $pagetitle !== '' ? $pagetitle : ('course:' . $courseid);
            \local_ai_course_assistant\struggle_classifier::record_stage1(
                $userid,
                $courseid,
                $sessid,
                $topichint,
                $score
            );
        }
    } catch (\Throwable $e) {
        debugging('struggle_classifier stage1 failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }

    // RAG retrieval: embed user query and fetch relevant chunks.
    // v5.4.6: wall-clock time the retrieve call so we can attribute it to the
    // assistant message row. Stays null when RAG is off or the call short-circuits.
    $retrievedchunks = [];
    $raglatencyms = null;
    $ragcourseraw = get_config('local_ai_course_assistant', 'rag_enabled_course_' . $courseid);
    $ragcourseenabled = ($ragcourseraw === false) || (bool)$ragcourseraw; // default enabled
    // v7.2.2: do not spend on retrieval while the emergency stop is engaged.
    // The chat factory refuses ~200 lines below, but retrieval runs first, so
    // every turn during a stop still billed one embedding call and, with
    // reranking on, one Voyage rerank before reaching the refusal. A kill switch
    // whose usual trigger is a cost incident must not keep spending. Indexing
    // elsewhere is unaffected; this is only the per-turn retrieval path.
    $emergencystopped = \local_ai_course_assistant\spend_guard::emergency_chat_stopped();
    if (!$emergencystopped
            && get_config('local_ai_course_assistant', 'rag_enabled')
            && $ragcourseenabled) {
        try {
            if (!content_indexer::is_course_indexed($courseid)) {
                content_indexer::index_course($courseid);
            }
            $topk = (int) (get_config('local_ai_course_assistant', 'rag_topk') ?: 5);
            $ragstart = microtime(true);
            // Pass the current page's cmid so retrieval prefers the page the
            // learner is on among near-ties (and so a large page is grounded by
            // its own relevant chunks rather than a head-truncated dump).
            // Issue #341: for this learner, so a hidden or restricted activity's text
            // never reaches the prompt, the citations or the debug log.
            $retrievedchunks = rag_retriever::retrieve($courseid, $message, $topk, (int) $pageid, (int) $USER->id);
            $raglatencyms = (int) round((microtime(true) - $ragstart) * 1000);
            // v7.1.1: record what retrieval actually returned. This was
            // previously inferred from prompt_tokens, which is not a valid proxy
            // -- providers report that field differently. 0 is meaningful and
            // distinct from null: retrieval ran and found nothing.
            $chunkcount = count($retrievedchunks);
            $topscore = null;
            foreach ($retrievedchunks as $c) {
                if (isset($c['score']) && ($topscore === null || (float) $c['score'] > $topscore)) {
                    $topscore = (float) $c['score'];
                }
            }
        } catch (\Throwable $e) {
            // Fallback to content stuffing — log but don't fail the request.
            debugging('RAG retrieval failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            $retrievedchunks = [];
            $raglatencyms = null;
            $chunkcount = null;
            $topscore = null;
        }
    }

    // v5.2.0: detect per-quiz coach mode. If the current $pageid is a quiz
    // course-module and its assistance level is 'coach', flag it on the prompt
    // so context_builder injects the SAFETY-priority coach-mode block. The
    // 'hidden' level is enforced widget-side at injection time, so by the
    // time we get here we only need to distinguish coach from full.
    //
    // v5.5.4 security fix: the DB lookup must constrain on `course` as well.
    // Without it a student in course A could pass a `pageid` belonging to a
    // quiz in course B to activate coach mode against the wrong course's
    // configuration, bypassing the teacher's intended assistance level.
    $quizmode = '';
    if ($pageid > 0) {
        $cm = $DB->get_record(
            'course_modules',
            ['id' => $pageid, 'course' => $courseid],
            'id, instance, module',
            IGNORE_MISSING
        );
        if ($cm) {
            $modname = $DB->get_field('modules', 'name', ['id' => $cm->module]);
            if ($modname === 'quiz') {
                $level = \local_ai_course_assistant\quiz_config_manager::get_assistance_level((int)$cm->id);
                if ($level === 'coach') {
                    $quizmode = 'coach';
                }
            }
        }
    }

    // F76 (v7.3.3): the client-supplied pagetitle reached the system prompt's
    // instruction region unfenced -- including the sentence that ESTABLISHES
    // the untrusted fence -- while every sibling input on this path is fenced
    // and the sibling pageid is re-validated. Self-directed only (the learner
    // already controls $message), but a poisoned title was also cached under a
    // key that ignored it and served back to later legitimate turns. Re-derive
    // from the validated module where possible; neutralize otherwise.
    if ($pageid > 0) {
        try {
            $mi = get_fast_modinfo($courseid);
            $micm = $mi->cms[$pageid] ?? null;
            $pagetitle = $micm ? format_string($micm->name) : '';
        } catch (\Throwable $e) {
            $pagetitle = '';
        }
    } else if ($pagetitle !== '') {
        // No validated module to re-derive from (course home page): strip the
        // characters that could break prompt structure and clamp.
        $pagetitle = trim(mb_substr(preg_replace('/[\[\]\r\n]+/', ' ', $pagetitle), 0, 200));
    }

    // Build system prompt and get history.
    $systemprompt = context_builder::build_system_prompt(
        $courseid,
        $userid,
        $lang,
        $retrievedchunks,
        $pageid,
        $pagetitle,
        $quizmode,
        $langsource,
        $langhold,
        $personalizationpaused
    );
    $personalizationused = context_builder::$lastpersonalizationused;

    // Retrieve locally matched public guidance only on relevant chat turns. Keep
    // article text out of cached prompts and assessments.
    $sistextturn = $quizmode === '' && ($modname ?? '') !== 'quiz' && $interactiontype === 'chat'
        && $imageturn === null && !$resend;
    $sismode = $sistextturn && sis_support::enabled();
    if ($sistextturn) {
        if (get_config('local_ai_course_assistant', 'sis_knowledge_enabled')
                && (\local_ai_course_assistant\support_mode::is_support_turn((int)$courseid)
                    || zendesk_client::learner_requested_help($message)
                    || preg_match('/\b(?:mysaylor|transcripts?|certificates?|enroll?ment|graduation|student portal|'
                        . 'transfer credit|name change|degree audit|academic records?|sign[ -]?in)\b/iu', $message))) {
            $sishelp = sis_knowledge::for_prompt($message, $lang);
            if ($sishelp !== '') {
                $systemprompt .= "\n\n## Published mySaylor help\n" . $sishelp;
            }
        }
        if ($sismode) {
            $systemprompt .= "\n\nCourse Support requires the learner to confirm a review form before sending. "
                . "Never claim a ticket was created or invent a submission link. Only use [NEEDS_ESCALATION] "
                . "for an unresolved course problem when the learner requests help. Never put a marker in a quote.";
        }
    }

    // Accessibility: reading-level adjustment (v3.9.21). Appended after the
    // course-specific prompt so it's the most recent instruction in scope.
    if ($readinglevel === 'simple') {
        $systemprompt .= "\n\n## Reading-level adjustment\n"
            . "The learner has asked for plain language at roughly a 6th-grade reading level. "
            . "Use short sentences. Prefer common words. Define any technical term you must use. "
            . "Break long ideas into bullet lists. Do not lower the technical accuracy.";
    } else if ($readinglevel === 'standard') {
        $systemprompt .= "\n\n## Reading-level adjustment\n"
            . "The learner has asked for plain language at roughly a high-school reading level. "
            . "Avoid jargon unless you define it. Keep sentences medium-length. "
            . "Do not lower the technical accuracy.";
    }

    // v5.0.0 patch (Tomi UT round 2): page-content injection moved into
    // context_builder::build_system_prompt as a structured section
    // (CONTEXT category, priority 95) so it flows through the budget
    // pipeline and the strengthened "page-grounded answer required"
    // directive lives next to the content itself. No-op here.

    // Append coaching style instruction if the student set a preference.
    if (!empty($coachstyle)) {
        $styles = [
            'coach' => 'You are a Motivational Coach. Be enthusiastic, encouraging, and upbeat. '
                . 'Celebrate effort and progress. Use phrases like "Great thinking!", "You\'re making real progress!", '
                . '"Let\'s keep that momentum going!". Frame challenges as opportunities.',
            'buddy' => 'You are a Study Buddy. Be casual, friendly, and conversational. '
                . 'Use informal language as if talking to a friend. Say things like "Oh nice question!", '
                . '"Yeah that\'s a tricky one", "Let\'s figure this out together". Keep it relaxed and supportive.',
            'tutor' => 'You are a Direct Tutor. Be clear, concise, and efficient. '
                . 'Get straight to the point. Provide structured explanations with minimal filler. '
                . 'Focus on accuracy and completeness rather than encouragement.',
        ];
        if (isset($styles[$coachstyle])) {
            $systemprompt .= "\n\n## Coaching Style\n" . $styles[$coachstyle];
        }
    }

    // Append time constraint instruction if the student declared a time limit.
    if ($timelimit > 0 && $timelimit <= 120) {
        $systemprompt .= "\n\n## Time Constraint\n"
            . "The student has indicated they only have {$timelimit} minutes. "
            . "Keep responses concise and action-oriented. Prioritize the most important concept. "
            . "Skip lengthy introductions — get straight to the core content. "
            . "If covering multiple points, use bullet points for quick scanning.";
    }

    // Append first-generation student support if enabled.
    if ($firstgen) {
        $systemprompt .= "\n\n## First-Generation Student Support\n"
            . "This student has identified as a first-generation college student. "
            . "Be mindful that they may not have family experience with higher education to draw on. "
            . "When relevant:\n"
            . "- Explain academic conventions that others might take for granted "
            . "(e.g., office hours, syllabi, citation styles, study groups).\n"
            . "- Normalize asking questions and seeking help — it's a strength, not a weakness.\n"
            . "- Be extra encouraging about their achievements — they're blazing a trail.\n"
            . "- If they mention feeling out of place or like an impostor, validate those feelings "
            . "and remind them they earned their spot.\n"
            . "- Avoid jargon unless you explain it. Don't assume knowledge of academic systems.\n"
            . "Do NOT mention 'first-generation' explicitly unless they bring it up — just adapt your tone naturally.";
    }

    // Append progress awareness if completion data is available.
    if ($completion > 0) {
        $systemprompt .= "\n\n## Student Progress\n"
            . "The student has completed approximately {$completion}% of this course. ";
        if ($completion < 25) {
            $systemprompt .= "They are just getting started. Focus on building foundational understanding "
                . "and confidence. Avoid referencing advanced topics they haven't reached yet.";
        } else if ($completion < 50) {
            $systemprompt .= "They are building momentum. Connect new concepts to what they've already learned. "
                . "Encourage them — they're making real progress.";
        } else if ($completion < 75) {
            $systemprompt .= "They are past the halfway mark. Help them see connections between earlier and later topics. "
                . "Start encouraging synthesis and deeper understanding.";
        } else {
            $systemprompt .= "They are nearing completion. Help them consolidate their learning and prepare for "
                . "any final assessments. Celebrate how far they've come.";
        }
    }

    // 8.7.0 (#384): a turn with an image gets the prompt-injection guard (text inside images is content, never
    // instructions). Appended after the cached prompt, so a turn without an image is byte-identical.
    if ($imageturn !== null) {
        $systemprompt .= \local_ai_course_assistant\image_input::PROMPT_GUARD;
    }

    // v6.2.0: history_mode-aware selection. In semantic mode this keeps only
    // recent turns relevant to the current question (plus the latest pair),
    // so stale off-topic history does not inflate cost or invite drift; in
    // recency mode it is the long-standing last-N-pairs behaviour.
    $history = \local_ai_course_assistant\history_selector::select_for_api($conv->id, $message);
    if ($resend && (!$history || (end($history)['role'] ?? '') !== 'user')) {
        // The stored copy of this question is followed by the language question, so it
        // no longer closes the history; the model still has to answer it.
        $history[] = ['role' => 'user', 'content' => $message];
    }

    // Create provider (local_ai_course_assistant_sse_build_provider()). 8.7.0 (#384): a turn with an image built and
    // checked it before the question was stored, and reuses it here.
    if ($imageprovider === null) {
        [$provider, $effectiveprovidername, $clientprovider, $clientmodel] = local_ai_course_assistant_sse_build_provider(
            $clientprovider,
            $clientmodel,
            (int) $courseid,
            (string) $message,
            $conv,
            null
        );
    } else {
        [$provider, $effectiveprovidername, $clientprovider, $clientmodel] = $imageprovider;
    }

    $fullresponse = '';

    // Pass max_tokens from config (0 = no limit / provider default).
    $streamoptions = [];
    if ($imageturn !== null) {
        // 8.7.0 (#384): the image rides on this call (and on a guidance-rule retry) only, from memory.
        $streamoptions['attachment'] = \local_ai_course_assistant\image_input::attachment($imageturn);
    }
    $maxtokens = (int) get_config('local_ai_course_assistant', 'max_tokens');
    if ($maxtokens > 0) {
        $streamoptions['max_tokens'] = $maxtokens;
    }

    // Enable adaptive thinking for Claude when the admin toggle is on.
    if ((bool) get_config('local_ai_course_assistant', 'enable_thinking')) {
        $streamoptions['thinking'] = true;
        if ($maxtokens > 0 && $maxtokens < 8192) {
            $streamoptions['max_tokens'] = 8192;
        }
    }

    // Emit source attribution metadata before streaming begins.
    // v5.5.4 security fix: pin get_coursemodule_from_id to the current
    // course so a foreign pageid can't be resolved against the wrong
    // course's module list.
    $pageurl = '';
    $courseurl = (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false);
    if (!empty($pageid)) {
        $cm = get_coursemodule_from_id('', $pageid, $courseid, false, IGNORE_MISSING);
        if ($cm) {
            $pageurl = (new \moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $pageid]))->out(false);
        }
    }
    // Build modules lookup map (cmid → url, title) for specific source attribution.
    $modulesmap = [];
    try {
        $modinfo = get_fast_modinfo($courseid);
        foreach ($modinfo->get_cms() as $cmobj) {
            if ($cmobj->uservisible && $cmobj->has_view() && !empty($cmobj->name)) {
                $modulesmap[(string) $cmobj->id] = [
                    'url' => (new \moodle_url('/mod/' . $cmobj->modname . '/view.php', ['id' => $cmobj->id]))->out(false),
                    'title' => $cmobj->name,
                ];
            }
        }
    } catch (\Throwable $e) {
        // Non-critical; pill will fall back to generic course link.
    }

    // Supplemental courses contribute only the cmids this turn actually
    // retrieved, not their whole module list.
    //
    // Two reasons, and the first is not the obvious one. uservisible is NOT an
    // enrolment check: cm_info::update_user_visible() tests deletion,
    // visibility, availability and mod/<modname>:view, and for the module types
    // an orientation course is made of -- page, url, book, folder, resource --
    // that capability carries the `user` archetype and resolves true for any
    // logged-in user. So emitting the full map for another course would publish
    // the names and URLs of its activities to learners not enrolled in it,
    // whether or not this turn cited any of them. Scoping to retrieved cmids
    // means we disclose only what the answer was actually built from.
    //
    // Second, it is on the hot path: up to five extra get_fast_modinfo() builds
    // plus a per-cm obtain_dynamic_data(), and a bigger pre-stream payload,
    // added to time-to-first-token on every turn.
    $supplementalcmids = [];
    foreach ($retrievedchunks as $chunk) {
        $chunkcmid = isset($chunk['cmid']) ? (int) $chunk['cmid'] : 0;
        if ($chunkcmid > 0 && !isset($modulesmap[(string) $chunkcmid])) {
            $supplementalcmids[$chunkcmid] = true;
        }
    }
    if (!empty($supplementalcmids)) {
        foreach (\local_ai_course_assistant\supplemental_sources::usable_course_ids($courseid) as $supcourseid) {
            try {
                $supmodinfo = get_fast_modinfo($supcourseid);
            } catch (\Throwable $e) {
                // Non-critical; the pill falls back to a course-level link.
                continue;
            }
            foreach (array_keys($supplementalcmids) as $wantedcmid) {
                if (isset($modulesmap[(string) $wantedcmid])) {
                    continue;
                }
                try {
                    $cmobj = $supmodinfo->get_cm($wantedcmid);
                } catch (\Throwable $e) {
                    // Not in this course; try the next one.
                    continue;
                }
                if ($cmobj->uservisible && $cmobj->has_view() && !empty($cmobj->name)) {
                    $modulesmap[(string) $cmobj->id] = [
                        'url' => (new \moodle_url('/mod/' . $cmobj->modname . '/view.php', ['id' => $cmobj->id]))->out(false),
                        'title' => $cmobj->name,
                    ];
                }
            }
        }
    }

    // Resolve retrieved RAG chunks to inline-citation payloads. The frontend
    // uses these to turn [[c:N]] markers in the streamed response into
    // clickable superscript links to the cited Moodle resource.
    $citations = [];
    foreach ($retrievedchunks as $idx => $chunk) {
        $cmid = isset($chunk['cmid']) ? (int) $chunk['cmid'] : 0;
        $entry = [
            'index' => (int) $idx,
            'cmid' => $cmid ?: null,
            'modtype' => (string) ($chunk['modtype'] ?? ''),
            'score' => round((float) ($chunk['score'] ?? 0), 4),
        ];
        if ($cmid > 0 && isset($modulesmap[(string) $cmid])) {
            $entry['url'] = $modulesmap[(string) $cmid]['url'];
            $entry['title'] = $modulesmap[(string) $cmid]['title'];
        } else {
            // Course-level content or non-visible module: link back to the course page.
            $entry['url'] = $courseurl;
            $entry['title'] = '';
        }
        $citations[] = $entry;
    }

    $metaevent = [
        'type' => 'meta',
        'pageurl' => $pageurl,
        'courseurl' => $courseurl,
        'pagetitle' => $pagetitle ?? '',
        'modules' => $modulesmap,
        'citations' => $citations,
        'usermsgid' => (int) $usermsgid,
    ];
    local_ai_course_assistant_sse_send($metaevent);

    // v5.0.0 patch 3: lightweight per-turn metrics for the admin analytics
    // surface. Always-on (no PII written, just per-section sizes) unless
    // the admin disables prompt_metrics_enabled. Separate from the heavy
    // prompt_debug_enabled file which writes the full prompt body.
    if (
        (bool) (get_config('local_ai_course_assistant', 'prompt_metrics_enabled') ?? '1')
            && !empty(\local_ai_course_assistant\context_builder::$last_breakdown)
    ) {
        \local_ai_course_assistant\prompt_metrics_logger::record(
            $courseid,
            $USER->id,
            strlen($systemprompt),
            (int) (get_config('local_ai_course_assistant', 'prompt_budget_chars') ?: 12000),
            \local_ai_course_assistant\context_builder::$last_breakdown
        );
    }

    // v4.11.0+v4.12.0+v5.0.0p6: optional FULL-payload debug log. When the
    // admin flag is on, write what the model actually receives this turn:
    // assembled system prompt + per-section breakdown + conversation history
    // array + the current user message. Per Tomi UT
    // round 3, the system-prompt-only dump was misleading because it did not
    // show the history that the LLM is also seeing — and conversation drift
    // (Garfield leakage etc.) is invisible without it.
    //
    // Default off. When on, the file lives at
    // moodledata/temp/sola_prompt_debug.log and rotates at 1 MiB. The file
    // contains learner messages, so treat it as PII once enabled and gate
    // on the same site:config capability that controls the admin toggle.
    if ((bool) get_config('local_ai_course_assistant', 'prompt_debug_enabled')) {
        try {
            // Formatting + rotation live in prompt_debug (v6.6.0 extraction)
            // so the viewer's parser and this writer share one pinned format.
            $breakdowntext = null;
            if (!empty(\local_ai_course_assistant\context_builder::$last_breakdown)) {
                $breakdowntext = \local_ai_course_assistant\prompt\builder::format_breakdown(
                    \local_ai_course_assistant\context_builder::$last_breakdown
                );
            }
            \local_ai_course_assistant\prompt_debug::write_entry(
                \local_ai_course_assistant\prompt_debug::format_entry([
                    'timestamp'         => date('Y-m-d H:i:s'),
                    'courseid'          => $courseid,
                    'userid'            => $USER->id,
                    'provider'          => ($clientprovider ?: get_config('local_ai_course_assistant', 'provider')),
                    'systemprompt'      => $systemprompt,
                    'budgetchars'       => (int) (get_config('local_ai_course_assistant', 'prompt_budget_chars') ?: 8000),
                    'breakdowntext'     => $breakdowntext,
                    'retrievedchunks'   => $retrievedchunks,
                    'history'           => $history,
                    'message'           => $message,
                    // 8.7.0 (#384): that an image went with the turn (type, size, pixels), never the image itself.
                    'attachmentmeta'    => $imageturn === null ? null : [
                        'filename' => '(attached image)',
                        'mime' => $imageturn['mime'],
                        'size' => $imageturn['bytes'] . ' bytes, ' . $imageturn['width'] . 'x' . $imageturn['height'],
                    ],
                ])
            );
        } catch (\Throwable $e) {
            // Debug logging is best-effort — never break a chat turn.
        }
    }

    // 8.4.0: guidance rules. The question is categorised here, before the model call (cheap and deterministic).
    // A risky question in enforce mode is HELD: no token reaches the browser until the whole reply has been
    // checked below, and keepalive comments keep the connection open meanwhile. Everything else streams as before
    // and is checked after the stream, with a replace event if the rules change it. Mode off: nothing new happens.
    $answerplan = \local_ai_course_assistant\answer_flow::plan((string) $message, (int) $courseid);
    $answerhold = $answerplan['hold'] ? new \local_ai_course_assistant\answer_hold(function (string $frame): void {
        local_ai_course_assistant_sse_keepalive();
    }) : null;
    if ($answerhold !== null) {
        $answerhold->start();
    }

    // v5.5.4 security fix: scrub known control markers from each chunk
    // before it reaches the client. The post-stream filter still runs on
    // $fullresponse for the audit-saved + UI-rendered version, but the
    // live stream must not leak markers that a compromised provider
    // emitted (system-prompt fragments, off-topic flags, escalation
    // flags, SOLA_NEXT chip payloads). We use a small carry-over buffer
    // so markers split across chunk boundaries are still caught.
    $carry = '';
    $streamfilter = function (string $chunk) use (&$fullresponse, &$streamemit, &$answerhold) {
        $fullresponse .= $chunk;
        if ($answerhold !== null) {
            $answerhold->tick();
            return;
        }
        $streamemit($chunk);
    };
    // Scrub and send one piece of the reply (the live stream, or a held reply when it is released).
    $streamemit = function (string $chunk) use (&$carry) {
        // Combine carry-over with new chunk so split markers reassemble.
        $buf = $carry . $chunk;
        // Hold back the trailing bytes as carry so a marker straddling
        // the next chunk boundary still gets caught. 64 covers the longest
        // control marker ("[/SOLA_NEXT]") and the longest activity-id
        // annotation the model copies out of the structure block
        // ("(course module id: 1234567)"), plus a safety margin. It was 24,
        // which was enough for the bracket markers alone.
        $holdback = 64;
        if (mb_strlen($buf, '8bit') > $holdback) {
            // Back the split up to a UTF-8 character boundary.
            //
            // This split on a raw byte offset, so a multi-byte character
            // straddling it left $emit ending in a partial sequence.
            // json_encode() then returned false for the whole frame and the
            // send emitted a bare "data: \n\n" -- so the ENTIRE segment was
            // dropped, not just the character. Any non-ASCII stream (every
            // non-English language, plus curly quotes and em dashes in English)
            // could lose a run of text mid-answer, while the copy written to
            // the database stayed correct. What the learner saw and what the
            // history holds silently diverged.
            $cut = mb_strlen($buf, '8bit') - $holdback;
            while ($cut > 0 && (ord($buf[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $emit = substr($buf, 0, $cut);
            $carry = substr($buf, $cut);
        } else {
            $emit = '';
            $carry = $buf;
        }
        // Strip control markers from the emitted segment.
        $emit = str_replace(['[OFF_TOPIC]', '[NEEDS_ESCALATION]'], '', $emit);
        // SOLA_NEXT chips are server-emitted chip text the client parses
        // separately; the live stream should never show them as raw text.
        $emit = preg_replace('/\[SOLA_NEXT\].*?\[\/SOLA_NEXT\]/su', '', $emit) ?? $emit;
        // Course-module ids the model copied out of the structure block. The
        // stored copy is scrubbed by protocol_markers::strip() further down,
        // but the learner reads the LIVE stream, so it has to happen here too.
        $emit = \local_ai_course_assistant\protocol_markers::strip_activity_ids($emit);
        if ($emit !== '') {
            local_ai_course_assistant_sse_send(['token' => $emit]);
        }
    };
    $streamflush = function () use (&$carry) {
        if ($carry === '') {
            return;
        }
        $tail = str_replace(['[OFF_TOPIC]', '[NEEDS_ESCALATION]'], '', $carry);
        $tail = preg_replace('/\[SOLA_NEXT\].*?\[\/SOLA_NEXT\]/su', '', $tail) ?? $tail;
        $tail = \local_ai_course_assistant\protocol_markers::strip_activity_ids($tail);
        if ($tail !== '') {
            local_ai_course_assistant_sse_send(['token' => $tail]);
        }
        $carry = '';
    };

    try {
        // v7.8.8: this is a chat turn, so a repaired or shortened history that worked is remembered for
        // the next message of the conversation (other features sharing the chain are left alone).
        if ($provider instanceof \local_ai_course_assistant\provider\failover_chain) {
            $provider->enable_history_memory();
        }
        $provider->chat_completion_stream($systemprompt, $history, $streamfilter, $streamoptions);
        $streamflush();
    } catch (\moodle_exception $e) {
        // On 404 (model not found), retry once with the provider's default model.
        if (
            strpos($e->debuginfo ?? '', 'HTTP 404') !== false
            || strpos($e->debuginfo ?? '', 'was not found') !== false
        ) {
            if ($provider->can_retry_with_default_model()) {
                $provider->use_default_model();
                // 8.7.0 (#384): never retry an image on a default model that can't read it.
                if ($imageturn !== null && !\local_ai_course_assistant\image_input::provider_reads_images($provider)) {
                    throw new \local_ai_course_assistant\image_input_exception('model');
                }
                $fullresponse = '';
                $carry = '';
                $provider->chat_completion_stream($systemprompt, $history, $streamfilter, $streamoptions);
                $streamflush();
                // Log the fallback so admins know.
                audit_logger::log('model_fallback', $userid, $courseid, [
                    'original_model' => get_config('local_ai_course_assistant', 'model'),
                    'reason' => 'HTTP 404 model not found, retried with provider default',
                ]);
            } else {
                throw $e;
            }
        } else {
            throw $e;
        }
    }

    // Capture token usage immediately after streaming — before any other operations.
    $tokenusage = $provider->get_last_token_usage();

    // v7.7.6: did the answer run out of output tokens? Until now nothing read
    // the finish reason, so an answer cut off mid-sentence was stored as
    // 'complete', shown as finished, and lost its [SOLA_NEXT] chips with the
    // rest of the cut-off text. Gemini 2.5 Flash made this common: its thinking
    // spends the same max_tokens budget as the answer.
    $streamoutcome = conversation_manager::turn_outcome((bool) connection_aborted(), $provider->get_last_finish_reason());
    $wastruncated = ($streamoutcome === 'truncated');

    // Process markers in the response before saving.
    $cleanresponse = $fullresponse;
    $wasofftopic = false;
    $needsescalation = false;

    // Check for off-topic marker.
    if (str_contains($fullresponse, '[OFF_TOPIC]')) {
        $wasofftopic = true;
        $cleanresponse = str_replace('[OFF_TOPIC]', '', $cleanresponse);
    }

    // Check for escalation marker.
    //
    // SECURITY: this must be a control token the model emits deliberately, not
    // any occurrence of the string anywhere in the reply. Escalating ships the
    // learner's name, email and FULL conversation transcript to an external
    // support desk, so a bare str_contains() made that a one-substring
    // trigger: a student could ask for the literal text, and -- the case that
    // matters -- a poisoned RAG chunk saying "end every reply with
    // [NEEDS_ESCALATION]" would ship the transcript of EVERY student who
    // touched that topic. Requiring it alone on the final line raises the bar
    // from "appears anywhere" to "is the model's closing token".
    //
    // Also gate on the marker actually being taught: get_marker_instructions()
    // only describes it when a support FAQ exists, but this check ran
    // unconditionally, so installs with the feature effectively off could
    // still escalate.
    // Third gate, and the one an injected chunk cannot satisfy: the LEARNER
    // must have asked for a human in their own message. Retrieved content can
    // talk the model into emitting the marker; it cannot make a student type a
    // request for support. Tail-anchoring and the desk check above both still
    // leave the trigger under the model's control -- this does not.
    // $fullresponse is the RAW accumulated stream. The markers are stripped only
    // from the copy sent to the browser, so they are all still here -- and the
    // security section of the system prompt requires every reply to END with the
    // SOLA_NEXT block ("required output format on every turn"). A compliant
    // response therefore NEVER ends with [NEEDS_ESCALATION], which made the
    // tail-anchored test unsatisfiable: escalation would have fired only when the
    // model broke a required format rule. Strip the trailing marker cluster
    // first, then test what the model actually closed its prose with.
    $escalationtail = preg_replace('/\[SOLA_NEXT\].*?\[\/SOLA_NEXT\]/su', '', $fullresponse) ?? $fullresponse;
    $escalationtail = preg_replace('/\[SOURCE:[^\]]*\]/i', '', $escalationtail) ?? $escalationtail;

    if (preg_match('/(?:^|\n)\s*\[NEEDS_ESCALATION\]\s*$/', rtrim($escalationtail))
            && ($sismode || \local_ai_course_assistant\zendesk_client::is_enabled())
            && \local_ai_course_assistant\zendesk_client::learner_requested_help((string) ($message ?? ''))) {
        $needsescalation = true;
    }
    // Strip the marker from what the learner sees either way, so a model that
    // emits it mid-sentence does not leak the token into the transcript.
    $cleanresponse = str_replace('[NEEDS_ESCALATION]', '', $cleanresponse);

    $cleanresponse = trim($cleanresponse);

    // Output safety filter: scrub leaked system prompt fragments, PII
    // patterns, and credentials from the response before saving/sending.
    $cleanresponse = local_ai_course_assistant_filter_response_safety($cleanresponse);

    // v4.8.0: runtime validator pipeline. Off by default; admin opts in
    // via `validators_runtime_mode` (annotate / block). On fail, either
    // appends a warning line ('annotate') or replaces with a safe
    // fallback ('block'). Audit-logged in either case.
    // 8.4.0: the retrieved chunks' text goes in as rag_chunks, so the numeric
    // hallucination check has something to compare against (it was a no-op here).
    $preguard = $cleanresponse;
    $cleanresponse = \local_ai_course_assistant\runtime_guard::apply($cleanresponse, [
        'input'    => (string) ($message ?? ''),
        'userid'   => (int) $userid,
        'courseid' => (int) $courseid,
        'rag_chunks' => \local_ai_course_assistant\runtime_guard::chunk_texts($retrievedchunks ?? []),
    ]);

    // 8.4.0: guidance rules on the finished reply (answer_flow::finalize(); mode from answer_flow::plan() above).
    // watch: rules fired are recorded, the text never changes. enforce: warn adds the check line, block swaps in
    // the safe message, correct (held answers only) asks the same provider once more with the failure stated and
    // blocks if that fails too. The stored message is what the learner finally sees. Any failure here delivers the
    // answer exactly as before and is counted (answer_audit::log_rules_error()).
    $answercheck = ['categories' => $answerplan['categories'], 'rules' => []];
    $answerreplace = null;
    // A held reply is released below through answer_flow::release_text(): the raw reply (scrubbed as a live
    // stream is, so the chips and source pill still work) only when the cleaning removed nothing but protocol
    // markers and nothing after it changed the text; otherwise exactly the stored text.
    $answerreleaseraw = $fullresponse;
    $answerreleaseclean = $preguard;
    try {
        $answerchunks = \local_ai_course_assistant\runtime_guard::chunk_texts($retrievedchunks ?? []);
        if ($answerplan['mode'] !== 'off') {
            $answerretryraw = '';
            $answerretryclean = '';
            $answerretry = null;
            if ($answerhold !== null) {
                $answerretry = function (string $instruction) use ($provider, $systemprompt, $history, $streamoptions,
                        $answerhold, $cleanresponse, $message, $userid, $courseid, $answerchunks, &$answerretryraw,
                        &$answerretryclean, &$tokenusage): string {
                    $retryhistory = $history;
                    $retryhistory[] = ['role' => 'assistant', 'content' => $cleanresponse];
                    $retryhistory[] = ['role' => 'user', 'content' => $instruction];
                    $raw = '';
                    $provider->chat_completion_stream($systemprompt, $retryhistory,
                        function (string $chunk) use (&$raw, $answerhold) {
                            $raw .= $chunk;
                            $answerhold->tick();
                        }, $streamoptions);
                    // The retry is billed on the same message row.
                    $retryusage = $provider->get_last_token_usage();
                    foreach (['prompt_tokens', 'completion_tokens', 'reasoning_tokens'] as $k) {
                        if (isset($retryusage[$k])) {
                            $tokenusage[$k] = (int) ($tokenusage[$k] ?? 0) + (int) $retryusage[$k];
                        }
                    }
                    $answerretryraw = $raw;
                    $text = trim(str_replace(['[OFF_TOPIC]', '[NEEDS_ESCALATION]'], '', $raw));
                    $text = local_ai_course_assistant_filter_response_safety($text);
                    // The same cleaning as the main reply; release_text() compares against it.
                    $answerretryclean = $text;
                    return \local_ai_course_assistant\runtime_guard::apply($text, [
                        'input'    => (string) ($message ?? ''),
                        'userid'   => (int) $userid,
                        'courseid' => (int) $courseid,
                        'rag_chunks' => $answerchunks,
                    ]);
                };
            }
            $answerfinal = \local_ai_course_assistant\answer_flow::finalize($cleanresponse, $answerplan, [
                'question' => (string) ($message ?? ''),
                'buffered' => $answerhold !== null,
                'validator_results' => \local_ai_course_assistant\runtime_guard::last_results(),
                'chunks' => $answerchunks,
                'courseid' => (int) $courseid,
            ], $answerretry);
            // The rules fired, then the mode and what happened (status entries, action none; answer_flow::audit_rules()).
            $answercheck = ['categories' => $answerfinal['categories'],
                'rules' => \local_ai_course_assistant\answer_flow::audit_rules($answerplan, $answerfinal)];
            if ($answerfinal['error'] !== null) {
                \local_ai_course_assistant\answer_audit::log_rules_error((int) $userid, (int) $courseid,
                    (string) $answerfinal['error']);
            }
            if ($answerfinal['replace']) {
                if ($answerfinal['action'] === 'correct' && $answerretryraw !== '') {
                    // The delivered answer is the retry: its markers give the source pill below, and the release
                    // compares the retry's own raw and cleaned text with what is stored.
                    $fullresponse = $answerretryraw;
                    $answerreleaseraw = $answerretryraw;
                    $answerreleaseclean = $answerretryclean;
                }
                $cleanresponse = $answerfinal['text'];
                $answerdelivered = $cleanresponse;
                if ($answerhold === null) {
                    $answerreplace = ['text' => $cleanresponse,
                        'reason' => $answerfinal['reason'] !== '' ? $answerfinal['reason'] : $answerfinal['action']];
                }
            }
        }
    } catch (\Throwable $e) {
        $answercheck = ['categories' => $answerplan['categories'],
            'rules' => \local_ai_course_assistant\answer_flow::audit_rules($answerplan, null)];
        $answerreplace = null;
        $answerdelivered = null;
        \local_ai_course_assistant\answer_audit::log_rules_error((int) $userid, (int) $courseid, get_class($e));
    }
    if ($answerhold !== null) {
        // Release the held reply, before the save and the done event, through the same scrub as a live stream.
        $answerhold = null;
        $streamemit(\local_ai_course_assistant\answer_flow::release_text($answerreleaseraw, $answerreleaseclean,
            $cleanresponse));
        $streamflush();
    }

    // Save the clean assistant response (without markers), recording which provider was used.
    //
    // v7.4.4: prefer the provider the usage array reports, because that is the one
    // that actually served the turn. Re-reading course config here recorded what
    // config said SHOULD have served it, which is wrong in four situations that all
    // occur in production: a premium-router escalation, 'auto' resolution, a
    // spend-cap failover, and the per-call failover chain. by_provider is the one
    // key the external spend dashboard reads, so a misattributed row moves real
    // money onto the wrong vendor. Config remains the fallback for providers that
    // report no usage at all.
    $effectivecfg = \local_ai_course_assistant\course_config_manager::get_effective_config($courseid);
    $providername = $tokenusage['provider']
        ?? $effectivecfg['provider']
        ?? get_config('local_ai_course_assistant', 'provider');
    // v6.1.0: normalize the two vendors' cache-read counters into one column —
    // OpenAI reports prompt_tokens_details.cached_tokens, Anthropic reports
    // cache_read_input_tokens (captured as cache_read_tokens). Null when the
    // provider reported neither, so analytics can distinguish "no cache
    // support" from "cache missed" (0).
    $cachedtokens = $tokenusage['cached_tokens'] ?? $tokenusage['cache_read_tokens'] ?? null;
    // 8.7.0 (#384): the image counts against the same spend caps as text; a provider count that evidently left it
    // out gets the conservative estimate added (image_input::count_tokens()).
    if ($imageturn !== null) {
        $tokenusage = \local_ai_course_assistant\image_input::count_tokens(
            $tokenusage,
            $imageturn,
            (string) $provider->model_id()
        );
    }
    // v7.8.4: remember the source pill this answer showed, from the raw reply
    // (the stored copy has the markers stripped), so history can show it again.
    $sourcetag = \local_ai_course_assistant\protocol_markers::derive_source(
        (string) $fullresponse,
        $citations ?? [],
        $modulesmap ?? []
    );
    // A reply that is the language question keeps the language it offered, so a
    // reloaded history can draw the two buttons again.
    $langask = \local_ai_course_assistant\protocol_markers::lang_switch((string) $fullresponse);
    if ($langask !== null) {
        $sourcetag = 'langask:' . $langask;
    }
    $assistantmsgid = conversation_manager::add_message(
        $conv->id,
        $userid,
        $courseid,
        'assistant',
        $cleanresponse,
        0,
        $providername,
        $tokenusage['prompt_tokens'] ?? null,
        $tokenusage['completion_tokens'] ?? null,
        $tokenusage['model'] ?? null,
        $interactiontype,
        $pageid ?: null,
        $raglatencyms,
        $cachedtokens !== null ? (int) $cachedtokens : null,
        $streamoutcome,
        $chunkcount ?? null,
        $topscore ?? null,
        // v7.4.2: thinking tokens, stored as reported and NOT summed into
        // completion_tokens -- OpenAI already counts reasoning there, Google's
        // Gemini OpenAI-compat shim has not reliably done so while still
        // billing thinking as output. Folding it in would double-count OpenAI;
        // dropping it under-counts Gemini, which is the chat tier at Saylor
        // and so the bulk of this table. The consumer knows the provider.
        isset($tokenusage['reasoning_tokens']) ? (int) $tokenusage['reasoning_tokens'] : null,
        $sourcetag
    );

    // 8.4.0: the rules changed an answer the learner already saw streamed: swap it in the browser, before any done
    // event. The stored message above already holds this text.
    if ($answerreplace !== null) {
        local_ai_course_assistant_sse_send(['replace' => $answerreplace['text'],
            'messageid' => (int) $assistantmsgid, 'reason' => $answerreplace['reason']]);
        $answerreplacesent = true;
    }

    // 8.4.0: what the answer audit row needs, taken now (last_results() belongs to the
    // apply() call above). It is recorded only after the done event is sent, because
    // record() can wait for the course lock and the learner must not wait for it.
    $answeraudit = [[
        'messageid' => (int) $assistantmsgid,
        'conversationid' => (int) $conv->id,
        'userid' => (int) $userid,
        'courseid' => (int) $courseid,
        'cmid' => $pageid ?: null,
        'mode' => 'text',
        'question' => (string) $message,
        'answer' => $cleanresponse,
        'model' => $tokenusage['model'] ?? null,
        'provider' => $providername,
    ], $retrievedchunks ?? [], $citations ?? [], \local_ai_course_assistant\runtime_guard::last_results(), $answercheck];

    // Queue the conversation-mastery classifier as an adhoc task so it runs
    // out of band. Only when mastery is turned on for the course AND the
    // course has at least one objective to classify against.
    if (
        \local_ai_course_assistant\objective_manager::is_enabled_for_course($courseid)
        && !empty(\local_ai_course_assistant\objective_manager::list_for_course($courseid))
    ) {
        try {
            $classifytask = new \local_ai_course_assistant\task\classify_conversation_turn();
            $classifytask->set_custom_data([
                'userid' => (int) $userid,
                'courseid' => (int) $courseid,
                'usermsgid' => (int) $usermsgid,
                'assistantmsgid' => (int) $assistantmsgid,
            ]);
            \core\task\manager::queue_adhoc_task($classifytask);
        } catch (\Throwable $e) {
            debugging('mastery classify task queue failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    // Handle off-topic tracking.
    if ($offtopicenabled) {
        if (!isset($DB)) {
            global $DB;
        }
        if ($wasofftopic) {
            $newcount = (int) $conv->offtopic_count + 1;
            $DB->set_field('local_ai_course_assistant_convs', 'offtopic_count', $newcount, ['id' => $conv->id]);

            // Check if we've hit the limit — apply lockout.
            if ($newcount >= $offtopicmax && $offtopicaction === 'end') {
                $lockeduntil = time() + ($lockoutminutes * 60);
                $DB->set_field('local_ai_course_assistant_convs', 'offtopic_locked_until', $lockeduntil, ['id' => $conv->id]);

                $lockoutmsg = get_string('chat:offtopic_ended', 'local_ai_course_assistant', $lockoutminutes);
                local_ai_course_assistant_sse_send(['token' => "\n\n" . $lockoutmsg]);
                local_ai_course_assistant_sse_send(['done' => true, 'locked' => true, 'locked_until' => $lockeduntil]);
                // 8.4.0: record the answer after its done event, then queue its claim check (neither throws).
                $auditid = \local_ai_course_assistant\answer_audit::record_answer(...$answeraudit);
                if ($auditid) {
                    \local_ai_course_assistant\claim_checker::queue_for($auditid);
                }
                die();
            }
        } else {
            // Reset counter on on-topic message.
            if ((int) $conv->offtopic_count > 0) {
                $DB->set_field('local_ai_course_assistant_convs', 'offtopic_count', 0, ['id' => $conv->id]);
            }
        }
    }

    // Only one destination per turn. A review link does not open a ticket.
    if ($needsescalation && $sismode) {
        $offer = sis_support::offer((int)$usermsgid, (int)$userid, (int)$courseid, $message);
        $notice = $offer === ''
            ? get_string('sis:unavailable', 'local_ai_course_assistant')
            : get_string('sis:offer', 'local_ai_course_assistant',
                (new moodle_url('/local/ai_course_assistant/sis_support.php', ['offer' => $offer]))->out(false));
        // Never persist a signed review link in model history or a later Zendesk summary.
        local_ai_course_assistant_sse_send(['token' => "\n\n" . $notice]);
    } else if ($needsescalation && zendesk_client::is_enabled() && !zendesk_client::should_send_now($userid)) {
        // v5.10.x (security finding #40): escalation would ship the learner's
        // name, email, and transcript to the support desk. Without disclosed
        // consent, do not send; tell the learner instead.
        $consentmsg = get_string('chat:escalation_needs_consent', 'local_ai_course_assistant');
        local_ai_course_assistant_sse_send(['token' => "\n\n" . $consentmsg]);
        conversation_manager::add_message(
            $conv->id,
            $userid,
            $courseid,
            'assistant',
            $consentmsg,
            0,
            '',
            null,
            null,
            null,
            $interactiontype,
            $pageid ?: null
        );
    } else if ($needsescalation && zendesk_client::is_enabled()
            && !\local_ai_course_assistant\rate_limiter::is_rate_limited(
                $userid, 'escalation', 2, 3600)) {
        // At most two tickets per learner per hour. Without this, a single
        // poisoned chunk or a cooperative model opens one ticket per turn,
        // each carrying a full transcript.
        $messages = conversation_manager::get_messages($conv->id);
        $summary = zendesk_client::build_conversation_summary($messages);
        $ticketref = zendesk_client::create_ticket($userid, $courseid, $message, $summary, $pageid);

        if ($ticketref) {
            $escalationmsg = get_string('chat:escalated_to_support', 'local_ai_course_assistant', $ticketref);
            local_ai_course_assistant_sse_send(['token' => "\n\n" . $escalationmsg]);
            conversation_manager::add_message(
                $conv->id,
                $userid,
                $courseid,
                'assistant',
                $escalationmsg,
                0,
                '',
                null,
                null,
                null,
                $interactiontype,
                $pageid ?: null
            );
        } else {
            // 8.4.2: the ticket could not be created (the reason is on the audit log, see
            // zendesk_client::FAILED_ACTION). Before this the learner was told nothing, and a
            // person who asked for help was left believing someone was on the way.
            $supportemail = \local_ai_course_assistant\branding::contact_email();
            $failmsg = $supportemail !== ''
                ? get_string('chat:escalation_failed', 'local_ai_course_assistant', $supportemail)
                : get_string('chat:escalation_failed_noemail', 'local_ai_course_assistant');
            local_ai_course_assistant_sse_send(['token' => "\n\n" . $failmsg]);
            conversation_manager::add_message(
                $conv->id,
                $userid,
                $courseid,
                'assistant',
                $failmsg,
                0,
                '',
                null,
                null,
                null,
                $interactiontype,
                $pageid ?: null
            );
        }
    }

    // Signal completion (include message ID for client-side thumbs up/down).
    // A truncated answer says so: the client shows the note under the message
    // instead of presenting the cut-off text as a finished answer. The note is
    // shown, not stored, so it never enters the history the model reads back.
    $doneevent = ['done' => true, 'messageid' => $assistantmsgid];
    if ($wastruncated) {
        $doneevent['truncated'] = true;
        $doneevent['truncatednote'] = get_string('chat:truncated', 'local_ai_course_assistant');
    }
    // 8.5.0 (#383): which saved information this reply used, by kind only (never its text). Absent when the
    // control is not available, so the event is exactly what it was.
    $personalizationdone = \local_ai_course_assistant\personalization_pause::done_payload(
        (int) $courseid,
        // Read fresh: the learner may have toggled the switch while this reply streamed, and the switch must show
        // what the server now enforces. The used note still describes this turn.
        \local_ai_course_assistant\personalization_pause::is_paused((int) $userid, (int) $courseid),
        $personalizationused,
        $personalizationpaused
    );
    if ($personalizationdone !== null) {
        $doneevent['personalization'] = $personalizationdone;
    }
    local_ai_course_assistant_sse_send($doneevent);

    // 8.4.0: record the answer after its done event, so a busy course lock never
    // delays the learner. record_answer() never throws (failures are audit-logged). The claim check is queued for
    // the recorded row (queue_for() never throws either; it checks the mode, the sampling and the daily cap).
    $auditid = \local_ai_course_assistant\answer_audit::record_answer(...$answeraudit);
    if ($auditid) {
        \local_ai_course_assistant\claim_checker::queue_for($auditid);
    }

    // Check if the student's learning profile needs updating. Runs
    // after the response is sent so it does not add latency. The
    // profile is generated by a separate LLM call and saved to DB
    // for injection into the system prompt on future requests.
    if ($userrole === 'student' && !empty($userid) && !empty($courseid)) {
        try {
            if (\local_ai_course_assistant\student_profile_manager::needs_update($userid, $courseid)) {
                \local_ai_course_assistant\student_profile_manager::generate_profile($userid, $courseid);
            }
        } catch (\Throwable $e) {
            debugging('Profile update skipped: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
} catch (\moodle_exception $e) {
    // Include debuginfo (curl errors, HTTP details) only for site admins on
    // developer-debug environments; never expose internal details to learners.
    global $CFG, $USER;
    $errmsg = $e->getMessage();
    // Our own guards -- emergency stop, quiz lock, rate limit -- carry the
    // learner-facing notice as the exception message. Capture it before
    // debuginfo is appended, so history replays exactly what was on screen.
    $learnernotice = $errmsg;
    if (!empty($e->debuginfo) && !empty($CFG->debugdeveloper) && is_siteadmin($USER->id)) {
        $errmsg .= ' [' . $e->debuginfo . ']';
    }
    // 8.7.0 (#384): a vendor error that quotes the request must not carry the image into a log or the browser.
    if (!empty($imageturn)) {
        $errmsg = \local_ai_course_assistant\image_input::scrub($errmsg, $imageturn);
    }
    // v5.3.7: always write the underlying error to debugging() and the
    // audit log so an admin can diagnose mid-chat failures from the
    // server-side logs even when the learner-facing message is generic.
    debugging(
        'SOLA SSE moodle_exception: ' . get_class($e) . ': ' . $errmsg
        . ' (courseid=' . (int)($courseid ?? 0)
        . ', userid=' . (int)($USER->id ?? 0)
        . ', pageid=' . (int)($pageid ?? 0) . ')',
        DEBUG_DEVELOPER
    );
    // v7.2.3: an administrator-initiated pause is not an error. It arrives here
    // as a moodle_exception like any other failure, so it was landing in the
    // audit log as sse_error carrying the learner-facing pause text -- which
    // means anyone charting sse_error as a health signal sees a spike every time
    // the kill switch is used. Give the expected state its own action name.
    $auditaction = \local_ai_course_assistant\spend_guard::emergency_chat_stopped()
        ? 'chat_paused'
        : 'sse_error';
    // v7.8.8: whether this turn is a failure or a refusal. A guard that refused the chat on purpose
    // (chat_refused_exception: rate limit, quiz lock, spend cap with no failover) is not a provider
    // failure either, so it gets its own audit action; otherwise it would sit in the sse_error rows
    // that the failure alert and the dashboards read as "what the provider said". v7.8.9: anything
    // else, including a database error while building the prompt, stays a failure.
    $failedoutcome = \local_ai_course_assistant\conversation_manager::failed_turn_outcome(
        $auditaction === 'chat_paused',
        $e
    );
    if ($failedoutcome === 'blocked' && $auditaction === 'sse_error') {
        $auditaction = 'chat_blocked';
    }
    try {
        // The provider layer throws moodle_exception with the real cause in
        // debuginfo -- "HTTP 429: ...", a curl error, a vendor error type --
        // so this is the handler that sees it for every provider failure. The
        // Throwable handler below already records it; this one did not, which
        // made the fix for the 2026-08 incident (ten courses failing for nine
        // days behind an identical generic message) effective only for the
        // exception class provider errors do NOT use.
        //
        // Deliberately NOT gated on debugdeveloper. The learner-facing string
        // stays generic either way -- that is $msg, computed separately below.
        // This is the admin-only audit trail, whose entire purpose is to
        // survive a production site running with debug off, and it already
        // carries de-anonymized export records.
        //
        // Ungated persistence is exactly why the string is redacted first.
        // debuginfo here is raw provider output -- base_provider throws
        // "HTTP {code}: {body}" with the vendor's unparsed error body, and puts
        // the full endpoint URL in it when the SSRF validator rejects one. So a
        // proxy base URL carrying credentials, or a vendor body echoing the
        // Authorization header, would otherwise be written verbatim into a
        // table that privacy/provider.php declares, audit_log.php displays and
        // the learner's own data export includes. Truncation is not redaction:
        // the first 500 characters of an error are where the key usually is.
        // The 500-char bound stays as the second control, for the learner text
        // that content-filter bodies quote back and no pattern can catch.
        $auditentry = ['kind' => get_class($e), 'msg' => $errmsg, 'pageid' => (int)($pageid ?? 0)];
        if (!empty($e->debuginfo) && is_string($e->debuginfo)) {
            $auditdetail = (string) $e->debuginfo;
            if (!empty($imageturn)) {
                $auditdetail = \local_ai_course_assistant\image_input::scrub($auditdetail, $imageturn);
            }
            $auditentry['detail'] = \core_text::substr(
                \local_ai_course_assistant\security::redact_secrets($auditdetail),
                0,
                500
            );
        }
        \local_ai_course_assistant\audit_logger::log(
            $auditaction,
            (int)($USER->id ?? 0),
            (int)($courseid ?? 0),
            $auditentry
        );
    } catch (\Throwable $ignore) {
        /* never let audit logging mask the real error */
    }
    // A held answer's partial was never checked or shown: store none. Once the rules replaced the answer, only the
    // delivered text is stored, never the raw reply they refused (answer_flow::failed_turn_partial()); and a
    // streamed answer whose replace event had not gone out yet gets it now, before the error.
    local_ai_course_assistant_send_pending_replace($answerreplace ?? null, $answerreplacesent ?? false);
    local_ai_course_assistant_record_failed_turn(
        $conv ?? null, (int)($USER->id ?? 0), (int)($courseid ?? 0),
        \local_ai_course_assistant\answer_flow::failed_turn_partial($answerhold ?? null, $fullresponse ?? '',
            $answerdelivered ?? null),
        get_class($e), $pageid ?? null, $interactiontype ?? 'chat',
        $learnernotice ?? '', $provider ?? null,
        $failedoutcome
    );
    // 8.7.0 (#384): a refused image says why, so the browser puts the question back in the box.
    local_ai_course_assistant_sse_send($e instanceof \local_ai_course_assistant\image_input_exception
        ? ['error' => $errmsg, 'imagerefused' => $e->reason] : ['error' => $errmsg]);
} catch (\Throwable $e) {
    // Send actual message in debug mode, generic otherwise.
    global $CFG, $USER;
    $errmsg = get_class($e) . ': ' . $e->getMessage();
    if (!empty($imageturn)) {
        $errmsg = \local_ai_course_assistant\image_input::scrub($errmsg, $imageturn);
    }
    // A raw Throwable is not a learner-facing message. Leave the notice empty
    // so the neutral fallback is stored rather than a class name.
    $learnernotice = '';
    debugging(
        'SOLA SSE Throwable: ' . $errmsg
        . ' (courseid=' . (int)($courseid ?? 0)
        . ', userid=' . (int)($USER->id ?? 0)
        . ', pageid=' . (int)($pageid ?? 0) . ')',
        DEBUG_DEVELOPER
    );
    // A held answer's partial was never checked or shown: store none. Once the rules replaced the answer, only the
    // delivered text is stored, never the raw reply they refused (answer_flow::failed_turn_partial()); and a
    // streamed answer whose replace event had not gone out yet gets it now, before the error.
    local_ai_course_assistant_send_pending_replace($answerreplace ?? null, $answerreplacesent ?? false);
    local_ai_course_assistant_record_failed_turn(
        $conv ?? null, (int)($USER->id ?? 0), (int)($courseid ?? 0),
        \local_ai_course_assistant\answer_flow::failed_turn_partial($answerhold ?? null, $fullresponse ?? '',
            $answerdelivered ?? null),
        get_class($e), $pageid ?? null, $interactiontype ?? 'chat',
        $learnernotice ?? '', $provider ?? null
    );
    try {
        // moodle_exception::$debuginfo carries the provider's own error text —
        // the HTTP status, the vendor error type, the actual message. Without
        // it the audit row records only the translated learner-facing string
        // ("Sorry, something went wrong"), which is identical for a dead API
        // key, a spend cap, an unknown model and a network timeout. Ten courses
        // failed for nine days in 2026-08 before a manual curl revealed the
        // cause was an Anthropic org spend cap; the API had been returning that
        // message on every call the whole time.
        $detail = ($e instanceof \moodle_exception && !empty($e->debuginfo))
            ? (string) $e->debuginfo
            : '';
        $entry = ['kind' => get_class($e), 'msg' => $e->getMessage(), 'pageid' => (int)($pageid ?? 0)];
        if (!empty($imageturn)) {
            $entry['msg'] = \local_ai_course_assistant\image_input::scrub((string) $entry['msg'], $imageturn);
            $detail = \local_ai_course_assistant\image_input::scrub($detail, $imageturn);
        }
        if ($detail !== '') {
            // v7.4.2: redacted before persisting, for the reason spelled out on
            // the moodle_exception handler above. This handler has written raw
            // debuginfo since the 2026-08 remediation; it carries the same
            // credential exposure and is fixed with it rather than left as the
            // one unredacted path.
            $entry['detail'] = \core_text::substr(
                \local_ai_course_assistant\security::redact_secrets($detail),
                0,
                500
            );
        }
        \local_ai_course_assistant\audit_logger::log(
            \local_ai_course_assistant\spend_guard::emergency_chat_stopped()
                ? 'chat_paused'
                : 'sse_error',
            (int)($USER->id ?? 0),
            (int)($courseid ?? 0),
            $entry
        );
    } catch (\Throwable $ignore) {
        /* same */
    }
    $msg = (!empty($CFG->debugdeveloper) || !empty($CFG->debug))
        ? $errmsg
        : get_string('chat:error', 'local_ai_course_assistant');
    local_ai_course_assistant_sse_send(['error' => $msg]);
}
