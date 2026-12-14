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
 * Conversation manager for chat history CRUD.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conversation_manager {
    /**
     * Get or create a conversation for a user in a course.
     *
     * Each user has one active conversation per course.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass The conversation record.
     */
    public static function get_or_create_conversation(int $userid, int $courseid): \stdClass {
        global $DB;

        $conv = $DB->get_record('local_ai_course_assistant_convs', [
            'userid' => $userid,
            'courseid' => $courseid,
        ]);

        if ($conv) {
            return $conv;
        }

        $now = time();
        $conv = new \stdClass();
        $conv->userid = $userid;
        $conv->courseid = $courseid;
        $conv->title = '';
        $conv->timecreated = $now;
        $conv->timemodified = $now;
        try {
            $conv->id = $DB->insert_record('local_ai_course_assistant_convs', $conv);
        } catch (\dml_write_exception $e) {
            // Race condition: another request created the conversation first.
            $conv = $DB->get_record('local_ai_course_assistant_convs', [
                'userid' => $userid,
                'courseid' => $courseid,
            ]);
            if (!$conv) {
                throw $e;
            }
        }

        return $conv;
    }

    /** @var bool Set only by add_correction_message() while it writes. */
    private static bool $writingcorrection = false;

    /**
     * An interaction type with the reserved correction type taken out: 'correction' in any case, with or without
     * surrounding spaces, becomes 'chat'. Every other value is returned unchanged.
     *
     * @param string $type
     * @return string
     */
    public static function unreserved_interaction_type(string $type): string {
        return strtolower(trim($type)) === correction_notice::INTERACTION_TYPE ? 'chat' : $type;
    }

    /**
     * An interaction type taken from a request (sse.php): lowercased and trimmed, the reserved correction type
     * mapped to 'chat', empty meaning 'chat'.
     *
     * @param string $type the PARAM_ALPHA value
     * @return string
     */
    public static function request_interaction_type(string $type): string {
        $type = strtolower(trim($type));
        return $type === '' ? 'chat' : self::unreserved_interaction_type($type);
    }

    /**
     * Store a correction message (8.4.0): the ONLY way a msgs row gets interaction type 'correction'. Role
     * assistant, no tokens, provider, model, cmid or source. Used by correction_notice only.
     *
     * @param int $conversationid
     * @param int $userid
     * @param int $courseid
     * @param string $message
     * @return int the message id
     */
    public static function add_correction_message(int $conversationid, int $userid, int $courseid,
            string $message): int {
        self::$writingcorrection = true;
        try {
            return self::add_message($conversationid, $userid, $courseid, 'assistant', $message, 0, '', null, null,
                null, correction_notice::INTERACTION_TYPE);
        } finally {
            self::$writingcorrection = false;
        }
    }

    /**
     * Add a message to a conversation.
     *
     * @param int $conversationid
     * @param int $userid
     * @param int $courseid
     * @param string $role 'user' or 'assistant'
     * @param string $message
     * @param int $tokensused
     * @param string $provider AI provider name (for assistant messages, used in analytics)
     * @param int|null $prompttokens Prompt token count.
     * @param int|null $completiontokens Completion token count.
     * @param string|null $modelname Model name used to generate the response.
     * @param string $interactiontype Interaction type for analytics.
     * @param int|null $cmid Course module ID when available.
     * @param int|null $rag_latency_ms Wall-clock ms spent in rag_retriever::retrieve for this turn; only stored on assistant rows.
     * @param int|null $cachedtokens Cached prompt-token count when the provider reports one; null otherwise.
     * @param string|null $streamoutcome How the turn ended: complete, client_aborted, provider_error, truncated (v7.7.6: the answer hit the output-token limit).
     * @param int|null $chunkcount Passages retrieved this turn; 0 means retrieval ran and found none.
     * @param float|null $topscore Similarity of the best retrieved passage.
     * @param int|null $reasoningtokens Thinking tokens the provider reported, as reported; null when it reported none.
     * @param string|null $source Source pill the answer showed (see protocol_markers::derive_source()); assistant rows only.
     * @return int The message ID.
     */
    public static function add_message(
        int $conversationid,
        int $userid,
        int $courseid,
        string $role,
        string $message,
        int $tokensused = 0,
        string $provider = '',
        ?int $prompttokens = null,
        ?int $completiontokens = null,
        ?string $modelname = null,
        string $interactiontype = 'chat',
        ?int $cmid = null,
        ?int $rag_latency_ms = null,
        ?int $cachedtokens = null,
        ?string $streamoutcome = null,
        ?int $chunkcount = null,
        ?float $topscore = null,
        ?int $reasoningtokens = null,
        ?string $source = null
    ): int {
        global $DB;

        $record = new \stdClass();
        $record->conversationid = $conversationid;
        $record->userid = $userid;
        $record->courseid = $courseid;
        $record->role = $role;
        $record->message = $message;
        // Keep tokens_used as the sum for backward compatibility with existing analytics queries.
        $record->tokens_used = ($prompttokens !== null && $completiontokens !== null)
            ? ($prompttokens + $completiontokens)
            : $tokensused;
        $record->prompt_tokens     = $prompttokens;
        $record->completion_tokens = $completiontokens;
        // F81 (v7.3.3): keep provider/model on role='system' cost-log rows too
        // (TTS / STT / realtime-session telemetry). spend_guard groups by model
        // and prices via token_cost_manager, so nulling these made every voice
        // row unpriceable: the synthesis and transcription slice of spend was
        // invisible to the spend guard, the anomaly detector and token
        // analytics alike. role='user' rows still carry neither.
        $record->model_name        = ($role !== 'user' && $modelname !== null && $modelname !== '') ? $modelname : null;
        $record->provider          = ($role !== 'user' && $provider !== '') ? $provider : null;
        // 8.4.0: 'correction' is reserved for add_correction_message(). Any other caller asking for it, in any
        // case or with spaces (MySQL compares case-insensitively, so 'Correction' would match), gets 'chat'.
        $interactiontype = self::$writingcorrection ? correction_notice::INTERACTION_TYPE
            : self::unreserved_interaction_type($interactiontype);
        $record->interaction_type  = $interactiontype ?: 'chat';
        $record->cmid              = $cmid ?: null;
        // v7.8.4: the source pill, so a reloaded answer can show it again (#310).
        // The column is 24 characters; an over-long value would make the insert throw and cost the turn its
        // usage row, so anything longer is dropped rather than stored.
        $record->source            = ($role === 'assistant' && $source !== null && $source !== '' && strlen($source) <= 24)
            ? $source : null;
        // v5.4.6: only attach RAG latency to assistant messages — user messages
        // pre-date the retrieve call, so attributing it there would be misleading.
        $record->rag_latency_ms    = ($role === 'assistant') ? $rag_latency_ms : null;
        // v6.1.0: prompt tokens the provider served from its prompt cache
        // (OpenAI auto-prefix 50% discount / Anthropic cache_read 90%
        // discount). Makes the cache hit rate visible in token analytics
        // instead of in-memory only.
        //
        // v7.4.2 widened this from assistant-only to "any row that is not the
        // learner's own message", for the same reason F81 kept provider and
        // model_name on system rows just above: role='system' cost-log rows
        // (TTS, STT, flashcards, essay scoring, insights) describe a real
        // billed provider call. Nulling their counters made that spend
        // counted-but-uncostable, which is exactly the undercount the spend
        // pipeline exists to close. role='user' rows still carry neither,
        // because a learner's message pre-dates the provider call.
        $record->cached_tokens     = ($role !== 'user') ? $cachedtokens : null;
        // v7.1.1: these describe how the turn went, so like the counters above
        // they only mean anything on the reply row.
        $record->stream_outcome    = ($role === 'assistant') ? $streamoutcome : null;
        $record->chunk_count       = ($role === 'assistant') ? $chunkcount : null;
        $record->top_score         = ($role === 'assistant') ? $topscore : null;
        // v7.4.2: thinking tokens, exactly as the provider reported them.
        // NOT added into completion_tokens above: OpenAI already counts
        // reasoning inside completion_tokens, Google's Gemini
        // OpenAI-compatibility shim has not reliably done so while still
        // billing thinking as output. Summing here would double-count OpenAI;
        // dropping it keeps under-counting Gemini. Stored raw so the consumer,
        // which knows the provider, can decide.
        $record->reasoning_tokens  = ($role !== 'user') ? $reasoningtokens : null;
        // 8.5.0 (#383): mark a row written while the chat has saved personalization paused, so the learning profile
        // is never built from it, even after the learner resumes. The row is stored, counted and capped as usual.
        $record->personalization_paused = personalization_pause::is_paused($userid, $courseid) ? 1 : 0;
        $record->timecreated = time();

        $id = $DB->insert_record('local_ai_course_assistant_msgs', $record);

        // Update conversation timemodified.
        $DB->set_field('local_ai_course_assistant_convs', 'timemodified', time(), ['id' => $conversationid]);

        // Enforce 50-pair (100 message) cap: delete oldest messages beyond the limit.
        //
        // v7.4.2: the cap counts and deletes LEARNER-VISIBLE rows only.
        // It used to do both role-blind, which meant role='system' cost-log
        // rows -- TTS, STT, quiz, and now flashcards/essay/insights -- both
        // consumed the learner's 50-pair budget and were themselves eligible
        // for deletion. Two consequences, both silent. A teacher who opened the
        // course Insights report 101 times lost the first spend row on the
        // 101st run and one more on every run after it. A learner mixing chat
        // with voice and flashcards evicted real assistant rows -- carrying
        // prompt_tokens, completion_tokens, cached_tokens and reasoning_tokens
        // -- before the monthly spend pull ever read them, so that billed usage
        // left the only table the dashboard reads. A cap whose purpose is
        // bounding conversation HISTORY must not be able to destroy the cost
        // ledger; the ledger is append-only here and ages out on its own
        // retention schedule.
        //
        // 8.4.0: a correction (correction_notice, interaction type 'correction') is neither counted nor trimmed
        // here: it goes only when its conversation is cleared, deleted or aged out. It is rate limited per learner,
        // so this cannot grow without bound, and sse.php never takes the type from a request.
        $rolesql = "conversationid = ? AND role IN ('user', 'assistant')"
            . " AND (interaction_type IS NULL OR interaction_type <> ?)";
        $roleparams = [$conversationid, correction_notice::INTERACTION_TYPE];
        $totalcount = $DB->count_records_select(
            'local_ai_course_assistant_msgs',
            $rolesql,
            $roleparams
        );
        // v7.4.4 NOTE ON GROWTH: the role filter above means telemetry rows
        // (mastery_signal, student_profile, speech_score, objective_extract,
        // slide_vision, and the voice/quiz/RAG types) are NEVER evicted by this
        // cap. That is deliberate and correct -- these rows are the financial
        // ledger the spend dashboard reconciles against an invoice, and silently
        // deleting them would reintroduce the undercount they exist to fix. But it
        // does mean they are append-only: mastery_signal writes roughly one row per
        // chat turn on mastery-enabled courses, so this table grows without bound
        // in a way conversation history does not. If that becomes a problem the
        // answer is an age-based retention task with an explicit policy, NOT
        // widening this cap, which would trade a storage question for a
        // reporting-accuracy one.
        if ($totalcount > 100) {
            $excess  = $totalcount - 100;
            $oldest  = $DB->get_records_select(
                'local_ai_course_assistant_msgs',
                $rolesql,
                $roleparams,
                'timecreated ASC, id ASC',
                'id',
                0,
                $excess
            );
            if (!empty($oldest)) {
                // 8.4.0: the answer audit loses the text of a trimmed answer before the answer itself goes.
                // The new message is already stored, so nothing here may throw out of add_message (callers
                // need the id). If redaction fails the trim is skipped for this turn (never delete without
                // redacting); the next message's trim covers the backlog, since it removes every row over 100.
                try {
                    answer_audit::redact_for_messages(array_keys($oldest));
                    [$insql, $inparams] = $DB->get_in_or_equal(array_keys($oldest));
                    $DB->delete_records_select('local_ai_course_assistant_msgs', "id {$insql}", $inparams);
                } catch (\Throwable $e) {
                    debugging('SOLA: conversation cap trim skipped for conversation ' . $conversationid
                        . ' (answer audit redaction failed): ' . get_class($e), DEBUG_DEVELOPER);
                }
            }
        }

        return $id;
    }

    /**
     * Best-effort spend log for a one-shot, non-conversational provider call.
     *
     * generate_flashcards, score_essay and generate_insights each made a real,
     * billed LLM call and then threw the usage away, so their spend never
     * reached the msgs table and was invisible to the AI Spend dashboard, the
     * spend guard and the anomaly detector alike. This is the shared writer for
     * that class of call, so a fourth such endpoint has one obvious thing to
     * call instead of reinventing the row shape.
     *
     * Shape follows tts.php: a role='system' row carrying a short marker rather
     * than the generated content, hung off the caller's course conversation,
     * with provider/model kept so token_cost_manager can price it.
     * get_messages() filters role='system' out of history, so nothing here is
     * ever shown to the learner or fed back to the LLM as context.
     *
     * Rows land in interaction_type buckets of their own ('flashcards',
     * 'essay', 'insights'). Those three names are LISTED IN
     * analytics::spend_rows_predicate(), and writing a row here without adding
     * it there is not a partial fix but a no-op: the predicate is an
     * allow-list for role='system' rows and every spend consumer in the plugin
     * selects through it, so an unlisted type is written, counted by nothing,
     * and priced at zero. Adding a fourth endpoint means adding a fourth name
     * there too; tests/spend_predicate_coverage_test.php fails if it is not.
     *
     * Given that listing, token_analytics categorises them as "other" and they
     * count toward the site-wide spend total, the anomaly detector and the
     * dashboard export, while falling in no spend_guard::capability_sql()
     * bucket -- capability_sql is ANDed on after the predicate, so a
     * per-capability cap still excludes them. That last part is deliberate:
     * folding them into the 'chat' capability would make previously-uncapped
     * spend start tripping the chat cap, which is a policy change and not this
     * one's to make.
     *
     * EVERY failure path here is swallowed. Telemetry must never be able to
     * break the learner-facing feature it is measuring: a provider that
     * reports no usage, or a DB error, both mean "log nothing", never "fail
     * the request".
     *
     * @param object|null $provider        Provider instance that just served the call.
     * @param int         $userid
     * @param int         $courseid        Course the call was made for; SITEID is used when 0.
     * @param string      $interactiontype Analytics bucket, e.g. 'flashcards', 'essay', 'insights'.
     * @param string      $label           Short human-readable marker, NOT the generated content.
     * @return void
     */
    public static function log_ancillary_usage(
        $provider,
        int $userid,
        int $courseid,
        string $interactiontype,
        string $label
    ): void {
        if (!is_object($provider) || !method_exists($provider, 'get_last_token_usage')) {
            return;
        }
        $usage = $provider->get_last_token_usage();
        if (empty($usage) || !is_array($usage)) {
            // Provider reported nothing billable (or the call never ran).
            return;
        }
        self::log_usage_array($usage, $userid, $courseid, $interactiontype, $label);
    }

    /**
     * Persist an already-collected usage array as a billable telemetry row.
     *
     * The primitive behind log_ancillary_usage(). Exists separately because a
     * provider object can only ever report its LAST call, and the benchmark task
     * needs to write one AGGREGATE row for a run of up to 50 calls -- a per-call
     * row there would mean 50 inserts per run and 50 rows nothing consumes,
     * since model_bench already stores the per-call view.
     *
     * Same swallow-everything contract as its caller: telemetry must never break
     * the feature it measures.
     *
     * @param array  $usage           Canonical usage array; 'provider' names the server.
     * @param int    $userid
     * @param int    $courseid        SITEID is used when 0.
     * @param string $interactiontype Analytics bucket; MUST be in spend_rows_predicate().
     * @param string $label           Short marker, NOT generated content.
     * @return void
     */
    public static function log_usage_array(
        array $usage,
        int $userid,
        int $courseid,
        string $interactiontype,
        string $label
    ): void {
        try {
            if (empty($usage)) {
                return;
            }

            $courseid = $courseid > 0 ? $courseid : SITEID;

            // Create the conversation if the caller has none, as
            // record_quiz_usage() does. tts.php instead returns early when
            // there is no conversation, and that is right for TTS -- it only
            // ever fires from inside an open chat drawer, so a conversation
            // necessarily exists. These endpoints are different: flashcards and
            // essay feedback have their own pages, and insights is run by a
            // teacher who may never have opened the drawer at all. Returning
            // early here would therefore drop precisely the rows this change
            // exists to capture. The row is role='system', so get_messages()
            // keeps it out of history and out of the LLM context.
            $conv = self::get_or_create_conversation($userid, $courseid);

            // v7.4.4: the usage array now names the provider that actually served
            // the call, so read that first. Re-deriving from course config was wrong
            // in a way that mattered most here: the ancillary callers deliberately
            // route through a DIFFERENT provider than the course chat tier -- the
            // mastery classifier and slide vision both default to openai/gpt-4o-mini
            // regardless of what the course uses -- so config-derived attribution
            // put their spend on the course's chat vendor, which never saw the call.
            $effective = \local_ai_course_assistant\course_config_manager::get_effective_config($courseid);
            $providername = (string) ($usage['provider']
                ?? $effective['provider']
                ?? get_config('local_ai_course_assistant', 'provider'));

            // Anthropic reports cache_read_tokens, OpenAI reports cached_tokens;
            // coalesce both, as sse.php and generate_quiz.php do.
            $cachedtokens = $usage['cached_tokens'] ?? $usage['cache_read_tokens'] ?? null;

            self::add_message(
                (int) $conv->id,
                $userid,
                $courseid,
                'system',
                $label,
                0,
                $providername,
                isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null,
                isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null,
                isset($usage['model']) ? (string) $usage['model'] : null,
                $interactiontype,
                null,
                null,
                $cachedtokens !== null ? (int) $cachedtokens : null,
                null,
                null,
                null,
                // Thinking tokens, as reported. These endpoints run on the
                // course chat provider, which at Saylor is Gemini -- the
                // provider whose unlogged reasoning tokens were the largest
                // single slice of the measured spend undercount.
                isset($usage['reasoning_tokens']) ? (int) $usage['reasoning_tokens'] : null
            );
        } catch (\Throwable $e) {
            unset($e);
            // Non-critical: never block the feature being measured.
        }
    }

    /**
     * Record a Learning Radar (meta-AI) query and its response so the pair
     * is exportable via redash_export.php.
     *
     * Bypasses the 100-message conversation cap that {@see add_message()}
     * enforces — the cap is for student-chat hygiene; admin Learning Radar
     * queries are kept indefinitely so they can be exported to BI tools.
     *
     * Writes two rows: a `user` row with the query text and prompt tokens,
     * and an `assistant` row with the response text and completion tokens.
     * Both use `interaction_type='meta'` (ad-hoc) or `'meta_scheduled'`
     * (cron-driven), so analytics that filter on interaction_type can
     * include or exclude admin queries cleanly.
     *
     * v7.4.4 takes cached and reasoning token counts. Until now this writer
     * only ever received a strlen/4 approximation, so there was nothing to
     * pass; both Radar paths now read the provider's real usage block, and the
     * two counters that the rest of the spend pipeline has priced since v6.1.0
     * and v7.4.2 respectively were the two this one row shape could not carry.
     * A batched call records `batch/<model>` as $modelname, which is what makes
     * model_registry::rate_for() apply the 50% offline discount.
     *
     * @param int $userid
     * @param string $query Full text the admin asked.
     * @param string $response Full LLM response.
     * @param string $provider Provider id.
     * @param string $modelname Model id, optionally carrying the batch marker.
     * @param int $prompttokens Input tokens, as reported when available.
     * @param int $completiontokens Output tokens, as reported when available.
     * @param bool $scheduled True for cron-driven runs.
     * @param int|null $cachedtokens Prompt tokens served from cache; null when unreported.
     * @param int|null $reasoningtokens Thinking tokens as reported; null when unreported. Never
     *                 folded into completion_tokens -- see add_message() for why.
     * @return void
     */
    public static function record_meta_query(
        int $userid,
        string $query,
        string $response,
        string $provider,
        string $modelname,
        int $prompttokens,
        int $completiontokens,
        bool $scheduled = false,
        ?int $cachedtokens = null,
        ?int $reasoningtokens = null
    ): void {
        global $DB;

        $convid = self::get_or_create_conversation($userid, SITEID)->id;
        $now = time();
        $itype = $scheduled ? 'meta_scheduled' : 'meta';

        $userrow = new \stdClass();
        $userrow->conversationid = $convid;
        $userrow->userid = $userid;
        $userrow->courseid = SITEID;
        $userrow->role = 'user';
        $userrow->message = $query;
        $userrow->tokens_used = $prompttokens;
        $userrow->prompt_tokens = $prompttokens;
        $userrow->completion_tokens = 0;
        $userrow->model_name = null;
        $userrow->provider = null;
        $userrow->interaction_type = $itype;
        $userrow->cmid = null;
        $userrow->timecreated = $now;
        $DB->insert_record('local_ai_course_assistant_msgs', $userrow);

        $assistrow = clone $userrow;
        $assistrow->role = 'assistant';
        $assistrow->message = $response;
        // v7.4.4: the ASSISTANT row carries the whole call's usage, not just
        // its output half.
        //
        // The split above is a display convention -- the user row holds the
        // question and the assistant row holds the answer -- and it was applied
        // to the token counters too, so the input tokens lived on a role='user'
        // row with no model_name. analytics::spend_rows_predicate() excludes
        // role='user' outright, and every priced query additionally requires a
        // model_name, so those input tokens matched NOTHING: not the AI Spend
        // dashboard, not spend_guard's 'analytics' capability cap, not the
        // anomaly detector. The Learning Radar has been priced on its completion
        // tokens alone, which for an analytics call -- a small question over a
        // very large anonymized context -- is the smaller half by a wide margin.
        //
        // This does not double-count. Nothing sums across both rows: the two
        // aggregate queries over tokens_used are role='assistant' filtered
        // (analytics.php:388) or run behind the spend predicate (analytics.php:634),
        // and redash_export.php reads prompt_tokens from the paired USER row and
        // completion_tokens from the assistant row by name rather than summing.
        // The user row keeps its counters unchanged for that export.
        $assistrow->tokens_used = $prompttokens + $completiontokens;
        $assistrow->prompt_tokens = $prompttokens;
        $assistrow->completion_tokens = $completiontokens;
        $assistrow->model_name = $modelname !== '' ? $modelname : null;
        $assistrow->provider = $provider !== '' ? $provider : null;
        // v7.4.4: on the assistant row only, matching add_message() -- the user
        // row pre-dates the provider call and describes no billed usage.
        $assistrow->cached_tokens = $cachedtokens;
        $assistrow->reasoning_tokens = $reasoningtokens;
        // +1 second so the user row sorts strictly before the assistant row
        // even when both are inserted in the same wall-clock second.
        $assistrow->timecreated = $now + 1;
        $DB->insert_record('local_ai_course_assistant_msgs', $assistrow);

        $DB->set_field('local_ai_course_assistant_convs', 'timemodified', $now + 1, ['id' => $convid]);
    }

    /**
     * Record one quiz-generation call for spend and analytics.
     *
     * v7.0.6. generate_quiz makes a real, billed provider call; until now it
     * persisted nothing, so quiz spend was invisible to spend_guard (which
     * totals prompt_tokens/completion_tokens over this table) and to token
     * analytics, and every cost figure we published understated SOLA by
     * whatever quizzes cost.
     *
     * Written as a direct insert rather than through add_message() on purpose.
     * add_message() nulls model_name and provider on any row that is not
     * role='assistant', and spend_guard groups by model and prices via
     * token_cost_manager::estimate_cost() -- so a row without a model is
     * counted but cannot be costed, which is how the embedding and rerank
     * writers already learned to do this. role stays 'system' so
     * get_messages() keeps it out of the learner's history and the LLM context.
     *
     * @param int    $userid
     * @param int    $courseid
     * @param string $marker           Short human-readable marker, not the quiz JSON.
     * @param string $provider         Provider id that served the call.
     * @param string|null $modelname   Model id, or null if the provider did not report one.
     * @param int|null $prompttokens
     * @param int|null $completiontokens
     * @param int|null $cachedtokens
     * @param int|null $cmid
     * @param int|null $reasoningtokens Thinking tokens as reported; null when the provider reported none.
     * @return void
     */
    public static function record_quiz_usage(
        int $userid,
        int $courseid,
        string $marker,
        string $provider,
        ?string $modelname,
        ?int $prompttokens,
        ?int $completiontokens,
        ?int $cachedtokens = null,
        ?int $cmid = null,
        ?int $reasoningtokens = null
    ): void {
        global $DB;

        $convid = self::get_or_create_conversation($userid, $courseid)->id;

        $row = new \stdClass();
        $row->conversationid   = $convid;
        $row->userid           = $userid;
        $row->courseid         = $courseid;
        $row->role             = 'system';
        $row->message          = $marker;
        $row->tokens_used      = (int) ($prompttokens ?? 0) + (int) ($completiontokens ?? 0);
        $row->prompt_tokens    = $prompttokens;
        $row->completion_tokens = $completiontokens;
        $row->model_name       = ($modelname !== null && $modelname !== '') ? $modelname : null;
        $row->provider         = $provider !== '' ? $provider : null;
        $row->interaction_type = 'quiz';
        $row->cmid             = $cmid;
        $row->cached_tokens    = $cachedtokens;
        // v7.4.2: quiz rows ARE priced -- 'quiz' has been in
        // analytics::spend_rows_predicate() since v7.0.6 -- so leaving this
        // null priced the highest-volume non-chat path short by exactly its
        // thinking tokens on every course whose config points quiz generation
        // at a thinking model. Stored raw and never folded into
        // completion_tokens, as in add_message().
        $row->reasoning_tokens = $reasoningtokens;
        $row->timecreated      = time();

        $DB->insert_record('local_ai_course_assistant_msgs', $row);
    }

    /**
     * Get all messages for a conversation, ordered by time.
     *
     * @param int $conversationid
     * @return array
     */
    public static function get_messages(int $conversationid): array {
        global $DB;
        // v6.0.1: filter out system telemetry rows (premium_router decisions,
        // rerank cost logs, embedding cost logs) that share the same
        // conversationid but are never meant to be shown to the learner or
        // sent to the LLM as context. They have role='system' AND were
        // emitted by the routing/RAG plumbing, not by a real chat turn.
        // Real chat exchanges only use role='user' OR role='assistant'.
        return $DB->get_records_select(
            'local_ai_course_assistant_msgs',
            "conversationid = :cid AND role IN ('user', 'assistant')",
            ['cid' => $conversationid],
            'timecreated ASC, id ASC'
        );
    }

    /**
     * Get message history formatted for the AI provider API.
     *
     * Respects the maxhistory config setting (number of message pairs).
     *
     * @param int $conversationid
     * @return array Array of ['role' => '...', 'content' => '...'].
     */
    public static function get_history_for_api(int $conversationid): array {
        $rawmax = get_config('local_ai_course_assistant', 'maxhistory');
        $maxpairs = ($rawmax === false || $rawmax === '') ? 20 : (int) $rawmax;
        $maxmessages = $maxpairs * 2;

        $messages = self::get_messages($conversationid);
        $messages = array_values($messages);

        // Trim to max messages, keeping the most recent.
        if (count($messages) > $maxmessages) {
            $messages = array_slice($messages, -$maxmessages);
        }

        // v7.2.5: the same read-side scrub the learner's transcript gets. A
        // stored '[no response: core\exception\moodle_exception]' row is not
        // just ugly on screen -- fed back as prior assistant output it is an
        // example the model can reasonably imitate, and the one thing it must
        // never learn to emit is an internal identifier.
        return array_map(function ($msg) {
            $content = (string) $msg->message;
            if ($msg->role === 'assistant') {
                $content = self::display_turn_text($content);
            }
            return [
                'role' => $msg->role,
                'content' => $content,
            ];
        }, $messages);
    }

    /**
     * Clear a conversation (delete all messages and the conversation record).
     *
     * @param int $conversationid
     * @param int $userid The user requesting the clear (ownership check).
     * @throws \moodle_exception If user doesn't own the conversation.
     */
    public static function clear_conversation(int $conversationid, int $userid): void {
        global $DB;

        $conv = $DB->get_record('local_ai_course_assistant_convs', ['id' => $conversationid], '*', MUST_EXIST);
        if ((int) $conv->userid !== $userid) {
            throw new \moodle_exception('nopermissions', 'error');
        }

        // Ratings point at a message, so they have to go before the messages
        // they reference. Leaving them behind outlived the conversation the
        // learner asked to clear, and left rows that privacy discovery could
        // not reach once the convs row was gone.
        $DB->delete_records_select(
            'local_ai_course_assistant_msg_ratings',
            'messageid IN (SELECT id FROM {local_ai_course_assistant_msgs} WHERE conversationid = :convid)',
            ['convid' => $conversationid]
        );
        // 8.4.0: the answer audit keeps its rows (metadata, verdicts, hashes) and drops their text.
        answer_audit::redact_for_conversation($conversationid);
        $DB->delete_records('local_ai_course_assistant_msgs', ['conversationid' => $conversationid]);
        $DB->delete_records('local_ai_course_assistant_convs', ['id' => $conversationid]);
        // And once more now that the messages are gone (8.4.0 red team, RT6): an answer still being recorded when
        // the first pass ran saw its message in place and kept its text; it is in the table by now.
        answer_audit::redact_for_conversation($conversationid);
    }

    /**
     * Delete every SOLA record tied to a single user across all courses.
     *
     * v5.3.7: previously only purged convs + msgs; now sweeps every table
     * in the plugin that stores per-user state, so a learner who clicks
     * "Delete all my SOLA data" actually gets a clean slate. Returns a
     * per-table count of deleted rows for the audit log and for tests.
     *
     * Tables purged (in dependency order):
     *   - msgs (FK to convs)
     *   - convs
     *   - msg_ratings, plans, reminders, feedback, survey_resp, ut_resp,
     *     practice_scores, profiles
     *   - learner_goals, learner_memory, streak (v5.2.0/v5.3.0)
     *   - struggle_signal (v5.3.0)
     *   - outreach_log (v5.3.0)
     *   - audit (every audit row authored by this user)
     *
     * Quiz_cfg is per-quiz not per-user; not touched here.
     *
     * @param int $userid
     * @return array<string, int> table => rows deleted
     */
    public static function delete_user_data(int $userid): array {
        global $DB;
        $counts = [];

        // 0. 8.4.0: the answer audit keeps the user's rows (metadata, verdicts, hashes) and drops their text,
        // in every course, before the messages they describe go.
        $counts['answer_audit_redacted'] = answer_audit::redact_for_user($userid);

        // 1. Messages (FK to conversations).
        $convids = $DB->get_fieldset_select('local_ai_course_assistant_convs', 'id', 'userid = ?', [$userid]);
        if (!empty($convids)) {
            [$insql, $params] = $DB->get_in_or_equal($convids);
            $counts['messages'] = $DB->count_records_select('local_ai_course_assistant_msgs', "conversationid {$insql}", $params);
            $DB->delete_records_select('local_ai_course_assistant_msgs', "conversationid {$insql}", $params);
        } else {
            $counts['messages'] = 0;
        }

        // 2. Per-user records keyed directly on userid.
        $simple = [
            'conversations'   => 'local_ai_course_assistant_convs',
            'msg_ratings'     => 'local_ai_course_assistant_msg_ratings',
            'plans'           => 'local_ai_course_assistant_plans',
            'reminders'       => 'local_ai_course_assistant_reminders',
            'feedback'        => 'local_ai_course_assistant_feedback',
            'survey_resp'     => 'local_ai_course_assistant_survey_resp',
            'ut_resp'         => 'local_ai_course_assistant_ut_resp',
            'practice_scores' => 'local_ai_course_assistant_practice_scores',
            'profiles'        => 'local_ai_course_assistant_profiles',
            'learner_goals'   => 'local_ai_course_assistant_learner_goals',
            'learner_memory'  => 'local_ai_course_assistant_learner_memory',
            'streak'          => 'local_ai_course_assistant_streak',
            'struggle_signal' => 'local_ai_course_assistant_struggle_signal',
            'outreach_log'    => 'local_ai_course_assistant_outreach_log',
            'audit'           => 'local_ai_course_assistant_audit',
            // v7.3.2 (F42): these four are declared in the plugin's own privacy
            // metadata and were exported by the provider, but no deletion path
            // reached them -- so a learner who used the "delete my data" button
            // kept their mastery attempts, flashcards and avatar sessions.
            'obj_att'         => 'local_ai_course_assistant_obj_att',
            'flashcards'      => 'local_ai_course_assistant_flashcards',
            'avatar_sess'     => 'local_ai_course_assistant_avatar_sess',
            'email_optout'    => 'local_ai_course_assistant_email_optout',
        ];
        // Bounded loop: $simple is a hard-coded map of this plugin's own tables,
        // so the query count is fixed (2 per table) and does not grow with the
        // amount of user data. Each table needs its own count + delete.
        foreach ($simple as $label => $table) {
            try {
                $counts[$label] = $DB->count_records($table, ['userid' => $userid]);
                $DB->delete_records($table, ['userid' => $userid]);
            } catch (\Throwable $e) {
                // Table may not exist on older installs; skip gracefully.
                $counts[$label] = 0;
            }
        }

        // Tables that identify the user by a column other than `userid`, so they
        // cannot join the loop above.
        try {
            // review_res records WHO resolved a flagged item, not whose data it
            // was. Deleting removes that staff attribution along with the user.
            $counts['review_res'] = $DB->count_records(
                'local_ai_course_assistant_review_res', ['resolved_by' => $userid]);
            $DB->delete_records('local_ai_course_assistant_review_res', ['resolved_by' => $userid]);
        } catch (\Throwable $e) {
            $counts['review_res'] = 0;
        }
        try {
            // radar_sched is the creator's own saved report config. It has no
            // courseid column -- see the note in privacy\provider.
            $counts['radar_sched'] = $DB->count_records(
                'local_ai_course_assistant_radar_sched', ['creator' => $userid]);
            $DB->delete_records('local_ai_course_assistant_radar_sched', ['creator' => $userid]);
        } catch (\Throwable $e) {
            $counts['radar_sched'] = 0;
        }

        // Soapbox recordings are assignid-keyed and their media lives in object
        // storage, so they need the provider's purge rather than a row delete.
        try {
            \local_ai_course_assistant\privacy\provider::purge_soapbox_recordings($userid, null);
            $counts['sbx_rec'] = 0;
        } catch (\Throwable $e) {
            $counts['sbx_rec'] = 0;
        }

        return $counts;
    }

    /**
     * Delete every SOLA record tied to a (userid, courseid) pair, or to a
     * whole courseid if $userid is omitted.
     *
     * v5.3.7: same coverage expansion as delete_user_data — sweeps every
     * SOLA table that holds per-(course, user) state, not just convs+msgs.
     *
     * @param int $courseid
     * @param int|null $userid Optional. When set, only the (courseid, userid) pair is deleted.
     * @return array<string, int> table => rows deleted
     */
    public static function delete_course_data(int $courseid, ?int $userid = null): array {
        global $DB;
        $counts = [];

        // 8.4.0: the answer audit keeps its rows (metadata, verdicts, hashes) and drops their text, for the
        // course or for the one learner in it, before the messages they describe go.
        $counts['answer_audit_redacted'] = answer_audit::redact_for_course($courseid, $userid ?: null);

        // Conversation messages first (FK to convs).
        $convparams = ['courseid' => $courseid];
        $convwhere = 'courseid = :courseid';
        if ($userid) {
            $convwhere .= ' AND userid = :userid';
            $convparams['userid'] = $userid;
        }
        $convids = $DB->get_fieldset_select('local_ai_course_assistant_convs', 'id', $convwhere, $convparams);
        if (!empty($convids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($convids);
            $counts['messages'] = $DB->count_records_select('local_ai_course_assistant_msgs', "conversationid {$insql}", $inparams);
            $DB->delete_records_select('local_ai_course_assistant_msgs', "conversationid {$insql}", $inparams);
        } else {
            $counts['messages'] = 0;
        }

        // Tables keyed on (courseid[, userid]).
        $tables = [
            'conversations'   => 'local_ai_course_assistant_convs',
            'msg_ratings'     => 'local_ai_course_assistant_msg_ratings',
            'plans'           => 'local_ai_course_assistant_plans',
            'reminders'       => 'local_ai_course_assistant_reminders',
            'feedback'        => 'local_ai_course_assistant_feedback',
            'survey_resp'     => 'local_ai_course_assistant_survey_resp',
            'ut_resp'         => 'local_ai_course_assistant_ut_resp',
            'practice_scores' => 'local_ai_course_assistant_practice_scores',
            'profiles'        => 'local_ai_course_assistant_profiles',
            'learner_goals'   => 'local_ai_course_assistant_learner_goals',
            'learner_memory'  => 'local_ai_course_assistant_learner_memory',
            'streak'          => 'local_ai_course_assistant_streak',
            'struggle_signal' => 'local_ai_course_assistant_struggle_signal',
            'outreach_log'    => 'local_ai_course_assistant_outreach_log',
            'audit'           => 'local_ai_course_assistant_audit',
            // v7.3.2 (F43): declared in the privacy metadata, exported by the
            // provider, and reached by no course-scoped deletion path. That made
            // delete_data_for_all_users_in_context -- which core calls for
            // context-expiry purges, where no course_deleted event fires --
            // weaker than the per-user erasure in the same class.
            'obj_att'         => 'local_ai_course_assistant_obj_att',
            'flashcards'      => 'local_ai_course_assistant_flashcards',
            'avatar_sess'     => 'local_ai_course_assistant_avatar_sess',
        ];
        // Bounded loop, as above: one count + one delete per hard-coded table,
        // not per row of data.
        foreach ($tables as $label => $table) {
            try {
                $params = ['courseid' => $courseid];
                $where = 'courseid = :courseid';
                if ($userid) {
                    $where .= ' AND userid = :userid';
                    $params['userid'] = $userid;
                }
                $counts[$label] = $DB->count_records_select($table, $where, $params);
                $DB->delete_records_select($table, $where, $params);
            } catch (\Throwable $e) {
                $counts[$label] = 0;
            }
        }

        // review_res is course-scoped but identifies the actor as resolved_by,
        // so it cannot use the (courseid, userid) shape above.
        try {
            $where = 'courseid = :courseid';
            $params = ['courseid' => $courseid];
            if ($userid) {
                $where .= ' AND resolved_by = :resolvedby';
                $params['resolvedby'] = $userid;
            }
            $counts['review_res'] = $DB->count_records_select(
                'local_ai_course_assistant_review_res', $where, $params);
            $DB->delete_records_select('local_ai_course_assistant_review_res', $where, $params);
        } catch (\Throwable $e) {
            $counts['review_res'] = 0;
        }

        // Soapbox recordings: assignid-keyed, and the media lives in object
        // storage, so route through the provider's purge. Only meaningful for a
        // single user -- the all-users course purge is handled by the observer.
        if ($userid) {
            try {
                \local_ai_course_assistant\privacy\provider::purge_soapbox_recordings($userid, $courseid);
            } catch (\Throwable $e) {
                /* tables absent on older installs */
            }
        }
        $counts['sbx_rec'] = 0;

        return $counts;
    }

    /**
     * Get user's data usage statistics.
     *
     * @param int $userid
     * @return array Statistics array with totals and per-course breakdown
     */
    public static function get_user_stats(int $userid): array {
        global $DB;

        // Get total conversations.
        $totalconvs = $DB->count_records('local_ai_course_assistant_convs', ['userid' => $userid]);

        // Get total messages.
        $sql = "SELECT COUNT(m.id)
                  FROM {local_ai_course_assistant_msgs} m
                  JOIN {local_ai_course_assistant_convs} c ON c.id = m.conversationid
                 WHERE c.userid = :userid";
        $totalmessages = $DB->count_records_sql($sql, ['userid' => $userid]);

        // Get per-course breakdown.
        $sql = "SELECT c.courseid,
                       COUNT(DISTINCT c.id) as convcount,
                       COUNT(m.id) as msgcount,
                       MAX(m.timecreated) as lastactivity
                  FROM {local_ai_course_assistant_convs} c
             LEFT JOIN {local_ai_course_assistant_msgs} m ON m.conversationid = c.id
                 WHERE c.userid = :userid
              GROUP BY c.courseid";
        $coursedata = $DB->get_records_sql($sql, ['userid' => $userid]);

        $courses = [];
        foreach ($coursedata as $data) {
            $courses[$data->courseid] = [
                'conversations' => $data->convcount,
                'messages' => $data->msgcount,
                'lastactivity' => $data->lastactivity,
            ];
        }

        return [
            'total_conversations' => $totalconvs,
            'total_messages' => $totalmessages,
            'courses' => $courses,
        ];
    }

    /**
     * stream_outcome for an assistant turn the provider answered.
     *
     * v7.7.6 adds 'truncated': the provider stopped because it ran out of
     * output tokens ('length' from OpenAI-compatible endpoints, 'max_tokens'
     * from Anthropic). Those turns used to be stored as 'complete', so a reply
     * cut off mid-sentence looked finished to every report. A learner who left
     * mid-stream is still 'client_aborted' whatever the provider said, because
     * the learner never saw the end either way.
     *
     * @param bool $clientaborted The learner's connection dropped before the end.
     * @param string|null $finishreason provider_interface::get_last_finish_reason().
     * @return string 'client_aborted', 'truncated' or 'complete'.
     */
    public static function turn_outcome(bool $clientaborted, ?string $finishreason): string {
        if ($clientaborted) {
            return 'client_aborted';
        }
        // v7.8.0: a model's own safety layer declining (Anthropic 'refusal',
        // OpenAI and Gemini 'content_filter') is its own outcome, so the
        // watcher of a model switch can tell a model that refuses more often.
        if ($finishreason !== null && in_array(strtolower($finishreason), ['refusal', 'content_filter'], true)) {
            return 'refused';
        }
        return provider\base_provider::is_truncation($finishreason) ? 'truncated' : 'complete';
    }

    /**
     * What a failed assistant turn should say when the learner reads it back.
     *
     * Ordered by how much it tells them: whatever actually streamed, else the
     * notice they were shown live, else a neutral sentence. Never an exception
     * class, provider name or other internal identifier.
     *
     * This column is replayed into the learner's history, so a paused turn used
     * to come back as "[no response: core\exception\moodle_exception]" after a
     * reload -- the friendly notice existed only in the live stream and was
     * never stored. The path is reached by timeouts and provider errors too,
     * not only by the kill switch, so the floor has to be safe for all of them.
     *
     * @param string $partial Whatever had streamed before the failure.
     * @param string $learnertext The notice shown at the time, if there was one.
     * @return string
     */
    public static function failed_turn_text(string $partial, string $learnertext = ''): string {
        if (trim($partial) !== '') {
            return $partial;
        }
        if (trim($learnertext) !== '') {
            return $learnertext;
        }
        return \local_ai_course_assistant\branding::str('chat:turn_failed');
    }

    /**
     * What to store as stream_outcome for a turn that ended in an exception.
     *
     * 'blocked' only for a turn refused ON PURPOSE before any provider was asked: the emergency pause, or
     * a guard that threw provider\chat_refused_exception (quiz lock, request rate limit, a spend cap with no
     * failover). The learner did not get an answer and was told why, but nothing is broken. Every other
     * exception is 'provider_error', which the unanswered-question alert and the model-switch watcher count
     * as a failure: a provider error, a setup fault, and also a database or coding error while building the
     * prompt, because a site-wide fault of that kind must not look like a refusal.
     *
     * @param bool $paused Chat was stopped by the emergency control.
     * @param \Throwable $error What the turn ended in.
     * @return string 'provider_error' or 'blocked'
     */
    public static function failed_turn_outcome(bool $paused, \Throwable $error): string {
        return ($paused || $error instanceof \local_ai_course_assistant\provider\chat_refused_exception)
            ? 'blocked'
            : 'provider_error';
    }

    /**
     * What a stored assistant turn should say when it is replayed to a learner.
     *
     * failed_turn_text() fixed what gets WRITTEN from v7.2.4 on. This is the
     * read side, and it has to hold for rows written before that: pre-7.2.4
     * rows still say "[no response: core\exception\moodle_exception]"
     * verbatim, and no forward fix can rewrite history. It also covers the
     * paths that never reach the writer at all -- a provider timeout, a 5xx, an
     * exhausted failover chain -- any of which can leave an empty assistant row
     * behind.
     *
     * So the rule is about the OUTPUT, not the cause: an assistant row that is
     * empty, or that is nothing but an internal identifier, renders as the
     * learner-facing notice. Anything else is returned untouched.
     *
     * Only ever apply this to role='assistant'. A learner may legitimately type
     * a class name into the chat box while asking about it, and their own words
     * must come back as they wrote them.
     *
     * @param string $stored The message column as persisted.
     * @return string Safe to show a learner.
     */
    public static function display_turn_text(string $stored): string {
        if (trim($stored) === '' || self::is_internal_placeholder($stored)) {
            return \local_ai_course_assistant\branding::str('chat:turn_failed');
        }
        return $stored;
    }

    /**
     * Is this stored text an internal identifier rather than a reply?
     *
     * Deliberately narrow. It matches text that is ENTIRELY a placeholder or a
     * type name, never text that merely mentions one -- a tutor explaining PHP
     * namespaces will write a backslashed class name inside a real answer, and
     * that answer must survive.
     *
     * @param string $stored The message column as persisted.
     * @return bool
     */
    private static function is_internal_placeholder(string $stored): bool {
        $text = trim($stored);

        // The v7.1.1 form: "[no response: core\exception\moodle_exception]",
        // and its bare cousin "[no response]".
        if (preg_match('/^\[\s*no response\b[^\]]*\]$/i', $text)) {
            return true;
        }

        // The two patterns below match a type-name SHAPE, not the substrings
        // "exception", "throwable" or "error" anywhere in the text.
        //
        // Matching substrings looked equivalent and is not: "error" is a
        // substring of "terrorism", so a one-word reply of "Terrorism." was
        // being replaced with the failure notice -- and because
        // get_history_for_api() applies the same scrub, the model was then told
        // it had previously failed to answer when it had answered correctly.
        // A bare link to .../wiki/Error_analysis did the same. Deleting a real
        // answer is far worse than leaving an ugly one, so this errs the other
        // way: it wants a namespace separator, or a class-like identifier
        // ending in Exception/Error/Throwable.
        // Three accepted shapes, and nothing else:
        //   a\b\moodle_exception   namespaced, any leaf
        //   dml_write_exception     snake_case with the suffix after an "_"
        //   TypeError               CamelCase with a capitalised suffix
        // The underscore and the capital are what keep "Terror" out: it has an
        // "error" in it but no boundary before one, so it is prose.
        $name = '[A-Za-z_][A-Za-z0-9_]*';
        $classlike = '(?:'
            . '\\\\?' . $name . '(?:\\\\' . $name . ')+'
            . '|' . $name . '_(?:exception|error|throwable)'
            . '|' . $name . '(?:Exception|Error|Throwable)'
            . ')';

        // A fully bracketed note whose content is a type name.
        if (preg_match('/^\[\s*' . $classlike . '\s*\]$/', $text)) {
            return true;
        }

        // A bare type name and nothing else. Covers an unbracketed get_class()
        // leak from any future path.
        if (preg_match('/^' . $classlike . '$/', $text)) {
            return true;
        }

        return false;
    }
}
