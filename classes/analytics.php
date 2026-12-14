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
 * Analytics engine for AI tutor chat usage data.
 *
 * Provides aggregated data for the analytics dashboard, including
 * usage trends, course hotspots, and common prompt patterns.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class analytics {
    /**
     * Upper bound on message rows pulled into PHP for text-sampling displays
     * (hotspots, common prompts, keywords). Caps memory on large courses; the
     * most recent messages are a representative sample for these features.
     */
    const TEXT_SAMPLE_CAP = 20000;

    /**
     * Get overview statistics for a course.
     *
     * @param int $courseid
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Associative array of stats.
     */
    public static function get_overview(int $courseid, int $since = 0): array {
        global $DB;

        // v7.2.4: courseid 0 means every course, which is what the Overall Usage
        // panel asks for. This method was the only counter in the class that did
        // not implement that -- get_session_stats(), get_return_rate() and
        // get_daily_usage() all branch on $courseid > 0, and this one hard-coded
        // "WHERE m.courseid = :courseid" into every query. Site-wide therefore
        // matched only rows literally stored against course 0, of which there are
        // none, so the panel an administrator opens to answer "is anyone using
        // this" reported zero students, zero sessions and zero messages on a site
        // with real traffic. Per-course reporting was correct throughout, which
        // is why this survived: the panel is only wrong in the one mode nobody
        // cross-checks against a course page.
        $sitewide = ($courseid <= 0);

        $params = [];
        $coursewhere = '';
        if (!$sitewide) {
            $coursewhere = ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // Total conversations.
        $totalconvs = $sitewide
            ? $DB->count_records('local_ai_course_assistant_convs')
            : $DB->count_records('local_ai_course_assistant_convs', ['courseid' => $courseid]);

        // Total messages. Restricted to conversation roles: the msgs table also
        // carries role='system' telemetry rows that are not learner messages at
        // all (embedding cost rows from base_embedding_provider, which are
        // written against SITEID, plus premium_router and reranker rows written
        // against the real course id). Counting those overstated the metric --
        // a site course with no learner activity reported tens of thousands of
        // "messages" that were really background indexing ledger entries, and it
        // inflated avg_messages_per_student and the has_data flag with it. An
        // allowlist rather than a telemetry denylist, so any future role='system'
        // writer is excluded without needing to update this query. The sibling
        // counters (get_daily_usage, get_student_usage, instructor_analytics)
        // already filter by role; this one was the outlier.
        $sql = "SELECT COUNT(m.id)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE " . self::conversation_rows_predicate('m') . "{$coursewhere}{$timewhere}";
        $totalmessages = $DB->count_records_sql($sql, $params);

        // Active students (users who sent at least one message).
        $sql = "SELECT COUNT(DISTINCT m.userid)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.role = 'user' AND " . self::meta_rows_excluded('m') . "{$coursewhere}{$timewhere}";
        $activestudents = $DB->count_records_sql($sql, $params);

        // Average messages per student.
        $avgmessages = $activestudents > 0 ? round($totalmessages / $activestudents, 1) : 0;

        // User messages count (for off-topic rate calculation).
        $sql = "SELECT COUNT(m.id)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.role = 'user' AND " . self::meta_rows_excluded('m') . "{$coursewhere}{$timewhere}";
        $usermessages = (int) $DB->count_records_sql($sql, $params);

        // Conversations currently off-topic.
        //
        // This used to publish an "off-topic rate": SUM(offtopic_count) divided
        // by the windowed user-message count. Two things made that number
        // untrue. offtopic_count is a CURRENT-STREAK counter -- sse.php resets
        // it to zero on the next on-topic message -- so the numerator was a
        // point-in-time snapshot of open streaks, not a count of off-topic
        // events: a course where 500 learners each drifted once and came back
        // read 0%. And the numerator carried no time window while the
        // denominator did, so the figure disagreed with itself across range
        // selections. The schema records no off-topic event ledger, so an
        // honest rate is not derivable; what IS honest is the number of
        // conversations sitting in an off-topic streak right now, windowed by
        // recent activity when a range is selected.
        $convconds = [];
        $convparams = [];
        if (!$sitewide) {
            $convconds[] = 'c.courseid = :courseid';
            $convparams['courseid'] = $courseid;
        }
        if ($since > 0) {
            $convconds[] = 'c.timemodified >= :convsince';
            $convparams['convsince'] = $since;
        }
        $convconds[] = 'c.offtopic_count > 0';
        $sql = "SELECT COUNT(c.id)
                  FROM {local_ai_course_assistant_convs} c
                 WHERE " . implode(' AND ', $convconds);
        $offtopicopen = (int) $DB->count_records_sql($sql, $convparams);

        // Escalation count (messages containing ticket references).
        $sql = "SELECT COUNT(m.id)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.role = 'assistant'
                   AND m.message LIKE '%support ticket%'{$coursewhere}{$timewhere}";
        $escalations = $DB->count_records_sql($sql, $params);

        // Students with study plans.
        // 8.6.0 (#382): only plans with hours. "Add to my study plan" in a practice-quiz summary can create a plan
        // with no hours, and a learner who only saved a step has not made a study plan.
        $studyplans = $sitewide
            ? $DB->count_records_select('local_ai_course_assistant_plans', 'hours_per_week > 0')
            : $DB->count_records_select(
                'local_ai_course_assistant_plans',
                'courseid = :courseid AND hours_per_week > 0',
                ['courseid' => $courseid]
            );

        return [
            'total_conversations' => $totalconvs,
            'total_messages' => $totalmessages,
            'active_students' => $activestudents,
            'avg_messages_per_student' => $avgmessages,
            'offtopic_open' => $offtopicopen,
            'escalation_count' => $escalations,
            'studyplan_adoption' => $studyplans,
        ];
    }

    /**
     * Get daily message counts for trend chart.
     *
     * @param int $courseid
     * @param int $days Number of days to look back.
     * @return array Array of ['date' => 'YYYY-MM-DD', 'count' => int].
     */
    public static function get_daily_usage(int $courseid, int $days = 30): array {
        global $DB;

        // Bound here as well as at the page, so no caller can hand this an
        // unbounded count. Clamped before $since so the query window and the
        // fill loop below can never disagree.
        $days = max(1, min(730, $days));

        $since = time() - ($days * 86400);
        [$coursewhere, $params] = self::course_clause($courseid);
        $params['since'] = $since;

        // Get all message timestamps in the range, group by day.
        // get_fieldset_sql returns a flat array of values rather than a
        // map keyed on the first column — necessary here because
        // timecreated values collide for messages sent in the same second.
        $sql = "SELECT m.timecreated
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.timecreated >= :since AND m.role = 'user' AND " . self::meta_rows_excluded('m') . "{$coursewhere}
                 ORDER BY m.timecreated ASC";
        $timestamps = $DB->get_fieldset_sql($sql, $params);

        // Aggregate by day.
        $dailycounts = [];
        foreach ($timestamps as $ts) {
            $day = date('Y-m-d', $ts);
            if (!isset($dailycounts[$day])) {
                $dailycounts[$day] = 0;
            }
            $dailycounts[$day]++;
        }

        // Fill in missing days with zeros.
        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', time() - ($i * 86400));
            $result[] = [
                'date' => $day,
                'count' => $dailycounts[$day] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * Identify course "hotspots" — sections most frequently referenced in questions.
     *
     * Scans user messages for mentions of course section names.
     *
     * @param int $courseid
     * @param int $since Timestamp filter.
     * @return array Array of ['section' => name, 'count' => int], sorted by count desc.
     */
    public static function get_hotspots(int $courseid, int $since = 0): array {
        global $DB;

        // Get course sections.
        try {
            $modinfo = get_fast_modinfo($courseid);
        } catch (\Throwable $e) {
            return [];
        }

        $sections = $modinfo->get_section_info_all();
        $sectionnames = [];
        foreach ($sections as $section) {
            $name = get_section_name($courseid, $section);
            if (!empty($name) && $name !== 'General') {
                $sectionnames[] = $name;
            }
        }

        if (empty($sectionnames)) {
            return [];
        }

        // Get user messages.
        [$coursewhere, $params] = self::course_clause($courseid, '');
        $params['role'] = 'user';
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND timecreated >= :since';
            $params['since'] = $since;
        }

        // Bounded sample of the most recent messages: these functions do
        // PHP-side text matching for a display, so an unbounded fetch would
        // load every message body in a large course into memory. The most
        // recent self::TEXT_SAMPLE_CAP messages are a representative sample.
        $sql = "SELECT message FROM {local_ai_course_assistant_msgs} m
                 WHERE role = :role AND " . self::correction_rows_excluded('m') . "{$coursewhere}{$timewhere}
                 ORDER BY timecreated DESC";
        $messages = $DB->get_fieldset_sql($sql, $params, 0, self::TEXT_SAMPLE_CAP);

        // Count mentions of each section.
        $counts = [];
        foreach ($sectionnames as $name) {
            $count = 0;
            $lname = strtolower($name);
            foreach ($messages as $msg) {
                if (stripos($msg, $lname) !== false) {
                    $count++;
                }
            }
            if ($count > 0) {
                $counts[] = ['section' => $name, 'count' => $count];
            }
        }

        // Sort by count descending.
        usort($counts, fn($a, $b) => $b['count'] - $a['count']);

        return array_slice($counts, 0, 15);
    }

    /**
     * Find common prompt patterns from student messages.
     *
     * Groups messages by their opening phrases to identify recurring question types.
     *
     * @param int $courseid
     * @param int $since Timestamp filter.
     * @return array Array of ['pattern' => text, 'frequency' => int].
     */
    public static function get_common_prompts(int $courseid, int $since = 0): array {
        global $DB;

        [$coursewhere, $params] = self::course_clause($courseid, '');
        $params['role'] = 'user';
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND timecreated >= :since';
            $params['since'] = $since;
        }

        // Bounded sample of the most recent messages: these functions do
        // PHP-side text matching for a display, so an unbounded fetch would
        // load every message body in a large course into memory. The most
        // recent self::TEXT_SAMPLE_CAP messages are a representative sample.
        $sql = "SELECT message FROM {local_ai_course_assistant_msgs} m
                 WHERE role = :role AND " . self::correction_rows_excluded('m') . "{$coursewhere}{$timewhere}
                 ORDER BY timecreated DESC";
        $messages = $DB->get_fieldset_sql($sql, $params, 0, self::TEXT_SAMPLE_CAP);

        if (empty($messages)) {
            return [];
        }

        // Extract first N words as a "pattern".
        $patterns = [];
        foreach ($messages as $msg) {
            $msg = trim($msg);
            if (strlen($msg) < 5) {
                continue;
            }

            // Normalize: lowercase, take first 6 words.
            $words = preg_split('/\s+/', strtolower($msg));
            $patternwords = array_slice($words, 0, min(6, count($words)));
            $pattern = implode(' ', $patternwords);

            // Truncate long patterns.
            if (strlen($pattern) > 60) {
                $pattern = substr($pattern, 0, 57) . '...';
            }

            if (!isset($patterns[$pattern])) {
                $patterns[$pattern] = 0;
            }
            $patterns[$pattern]++;
        }

        // Now cluster similar patterns — merge those sharing the first 3 words.
        $clustered = [];
        foreach ($patterns as $pattern => $count) {
            $words = explode(' ', $pattern);
            $key = implode(' ', array_slice($words, 0, min(3, count($words))));

            if (!isset($clustered[$key])) {
                $clustered[$key] = ['pattern' => $pattern, 'frequency' => 0];
            }
            $clustered[$key]['frequency'] += $count;
            // Keep the longer, more descriptive pattern.
            if (strlen($pattern) > strlen($clustered[$key]['pattern'])) {
                $clustered[$key]['pattern'] = $pattern;
            }
        }

        $result = array_values($clustered);

        // Sort by frequency descending.
        usort($result, fn($a, $b) => $b['frequency'] - $a['frequency']);

        // Only return patterns that appear more than once, up to 20.
        $result = array_filter($result, fn($item) => $item['frequency'] > 1);
        return array_slice($result, 0, 20);
    }

    /**
     * Get per-provider performance comparison for a course.
     *
     * Groups assistant messages by provider to show response counts,
     * average response length, and token usage.
     *
     * @param int $courseid
     * @param int $since Timestamp filter.
     * @return array Array of ['provider' => string, 'response_count' => int,
     *               'avg_response_length' => int, 'total_tokens' => int, 'avg_tokens' => float].
     */
    public static function get_provider_comparison(int $courseid, int $since = 0): array {
        global $DB;

        [$coursewhere, $params] = self::course_clause($courseid);
        $params['role'] = 'assistant';
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        $sql = "SELECT COALESCE(m.provider, 'unknown') AS provider,
                       COUNT(m.id) AS response_count,
                       AVG(LENGTH(m.message)) AS avg_response_length,
                       SUM(COALESCE(m.tokens_used, 0)) AS total_tokens,
                       AVG(COALESCE(m.tokens_used, 0)) AS avg_tokens
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.role = :role AND " . self::correction_rows_excluded('m') . "{$coursewhere}{$timewhere}
                 GROUP BY COALESCE(m.provider, 'unknown')
                 ORDER BY response_count DESC";

        $rows = $DB->get_records_sql($sql, $params);
        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'provider'             => $row->provider,
                'response_count'       => (int) $row->response_count,
                'avg_response_length'  => (int) round($row->avg_response_length),
                'total_tokens'         => (int) $row->total_tokens,
                'avg_tokens'           => round((float) $row->avg_tokens, 1),
            ];
        }
        return $result;
    }

    /**
     * SQL predicate matching learner-facing conversation rows.
     *
     * The counterpart to spend_rows_predicate(): those are the rows an API bill
     * is computed from, these are the rows a human actually saw. Everything else
     * in the msgs table is telemetry (role='system' embedding, rerank and
     * premium_router rows) and must not be counted as activity.
     *
     * Shared so the definition of "a real message" cannot drift between the
     * overview counters and the export's course list, which is the drift that
     * produced a phantom course row consisting entirely of indexing telemetry.
     *
     * @param string $alias table alias used in the calling query.
     * @return string SQL boolean expression.
     */
    public static function conversation_rows_predicate(string $alias = 'm'): string {
        return "{$alias}.role IN ('user', 'assistant') AND " . self::meta_rows_excluded($alias);
    }

    /**
     * SQL predicate excluding Learning Radar meta rows from learner metrics.
     *
     * record_meta_query() writes an admin's radar question and the model's answer
     * as role='user'/'assistant' against SITEID. Its own docblock says this is so
     * "analytics that filter on interaction_type can exclude them" -- but nothing
     * did, so on the site-wide dashboard the admin running a radar query was
     * counted as an active learner, their prose landed in total messages, session
     * stats, return rate, hour-of-day and the Themes keywords, and scheduled runs
     * attributed to the cron admin with no human present.
     *
     * NOT IN is NULL-propagating and rows written before v6 have a NULL
     * interaction_type, so the IS NULL branch is required or those rows vanish.
     *
     * 8.4.0: correction messages (correction_notice) are excluded here too. They
     * are written by the background claim check, not by a learner turn, so they
     * are not activity, not a message count and not text to sample.
     *
     * @param string $alias table alias used in the calling query.
     * @return string SQL boolean expression.
     */
    public static function meta_rows_excluded(string $alias = 'm'): string {
        return "({$alias}.interaction_type IS NULL"
            . " OR {$alias}.interaction_type NOT IN ('meta', 'meta_scheduled', 'correction'))";
    }

    /**
     * SQL predicate excluding correction messages (8.4.0, correction_notice) from model-answer metrics: a
     * correction is not an answer from any provider.
     *
     * @param string $alias table alias used in the calling query.
     * @return string SQL boolean expression.
     */
    public static function correction_rows_excluded(string $alias = 'm'): string {
        return "({$alias}.interaction_type IS NULL OR {$alias}.interaction_type <> '"
            . correction_notice::INTERACTION_TYPE . "')";
    }

        /**
     * SQL predicate excluding model-benchmark rows from automated decisions.
     *
     * run_model_benchmark makes real, invoiced calls on models that never serve a
     * learner. That spend BELONGS in the ledger -- get_total_tokens(),
     * get_token_costs(), get_monthly_provider_spend(), token_analytics and
     * model_registry::unpriced_models() all keep it, and the external dashboard
     * contract is explicitly the whole bill rather than a subset. It must NOT
     * reach any consumer that makes a decision or raises an alert.
     *
     * THE EXCLUSION SET IS COMPLETE AND IS NOT TO BE EXTENDED. It belongs at
     * exactly seven sites: cost_anomaly_detector's daily median and its
     * per-course breakdown, both project_monthly_spend() queries in
     * llm_optimizer, run_anomaly_digest's day-over-day comparison and its USD
     * floor, and spend_guard::compute_spend(). llm_optimizer::rank_providers()
     * and model_recommender::volume_for() are shielded incidentally, because
     * they AND capability_sql() and 'model_bench' sits in no bucket -- that is
     * fragile (capability_sql's default arm returns '1=1'), so it is pinned by
     * test rather than trusted. Adding this helper anywhere else silently
     * un-logs the spend and returns the plugin to the exact defect -- money
     * invoiced, counted by nothing -- that RAG, quiz and two ancillary batches
     * each hit in turn. tests/benchmark_spend_exclusion_test.php fails in BOTH
     * directions for this reason.
     *
     * NOT IN is NULL-propagating and rows written before the interaction_type
     * column existed carry NULL, so the IS NULL branch is REQUIRED or every
     * legacy chat row vanishes from whichever query uses this -- making the
     * anomaly median, the digest floor and the projection all SMALLER. The
     * symptom would be an alert that never fires, not an exception.
     *
     * @param string $alias table alias used in the calling query.
     * @return string SQL boolean expression.
     */
    public static function benchmark_rows_excluded(string $alias = 'm'): string {
        return "({$alias}.interaction_type IS NULL"
            . " OR {$alias}.interaction_type NOT IN ('model_bench'))";
    }

/**
     * SQL predicate matching rows that represent a real billable API call.
     *
     * Single definition on purpose. This predicate was previously written inline
     * in each place that summed spend, and they drifted: every one of them said
     * role='assistant', which silently omitted the embedding and rerank cost
     * ledger (written with role='system' by base_embedding_provider and
     * voyage_reranker). Any new spend total must use this rather than hand-roll
     * the condition again.
     *
     * Matches on interaction_type rather than role for the background rows,
     * because premium_router also writes role='system' -- with zero tokens and
     * the escalation target's model name, while the escalated call itself is
     * logged separately as an assistant row. Including it would double-count.
     *
     * Public because spend_guard shares it: its cap accounting had the same
     * role='assistant' clause inline, which made the RAG capability unmatchable
     * (see spend_guard::compute_spend). Two copies of this condition is how the
     * drift happened, so there is exactly one.
     *
     * @param string $alias table alias used in the calling query.
     * @return string SQL boolean expression, already parenthesised.
     */
    public static function spend_rows_predicate(string $alias = 'm'): string {
        // v7.0.6: 'quiz' joins the list for the same reason 'embedding' and
        // 'rerank' are here. Quiz-generation telemetry is written role='system'
        // (so it stays out of the learner's history and the model's context),
        // which means the role='assistant' branch can never match it. Without
        // this the row is written, counted by nothing, and priced at zero --
        // capability_sql('chat') already names 'quiz', but it is ANDed on after
        // this predicate and cannot rescue a row this has already rejected.
        // That is precisely how RAG spend came to read $0.00, above.
        // F81 (v7.3.3): the voice interaction types join the billable set now
        // that their rows carry a model_name. The role='system' guard on the
        // second arm is LOAD-BEARING: learner role='user' rows in voice mode
        // carry interaction_type='voice', and get_total_tokens() applies this
        // predicate without a model_name filter -- without the guard, learner
        // rows would join the spend totals.
        // v7.4.2: the three ancillary endpoints join for the third time for the
        // same reason. conversation_manager::log_ancillary_usage() writes
        // flashcard, essay-scoring and insights spend as role='system' rows,
        // so the role='assistant' arm can never match them. Adding the write
        // side without adding the type here is the exact failure this comment
        // has now documented twice: the row is written, counted by nothing, and
        // priced at zero. tests/spend_predicate_coverage_test.php now asserts
        // that every interaction_type conversation_manager writes is matched
        // here, so a fourth one cannot be added silently.
        //
        // These land in no spend_guard::capability_sql() bucket, which is
        // deliberate and unchanged: capability_sql is ANDed on AFTER this
        // predicate, so per-capability caps still exclude them while the
        // site-wide total, the anomaly detector and the dashboard now see them.
        // v7.4.4 adds five more calls that were billed and counted by nothing:
        // mastery_signal, student_profile, speech_score, objective_extract and
        // slide_vision. Each is a real provider round-trip whose usage row existed
        // nowhere until now.
        //
        // v7.5.1 adds gesture_vision, the body-language pass. Same shape as
        // slide_vision: one real provider round-trip per scored recording, on a
        // role='system' row, which the assistant arm can never match.
        //
        // 8.4.0 adds answer_check, the background claim check's judge call (claim_checker::judge()).
        //
        // Note every one of those names carries an underscore. sse.php:111 reads a
        // CLIENT-supplied interaction_type with PARAM_ALPHA, which strips
        // underscores, so a learner cannot forge one of these onto their own
        // role='assistant' row. Keep that property when adding more.
        return "({$alias}.role = 'assistant'
                 OR ({$alias}.role = 'system' AND {$alias}.interaction_type IN (
                     'embedding', 'rerank', 'quiz',
                     'voice', 'gemini_live', 'openai_tts', 'xai_tts', 'gemini_tts',
                     'openai_whisper', 'openai_stt', 'xai_stt', 'selfhosted_stt',
                     'flashcards', 'essay', 'insights',
                     'mastery_signal', 'student_profile', 'speech_score',
                     'objective_extract', 'slide_vision', 'model_bench',
                     'gesture_vision', 'answer_check')))";
    }

    /**
     * Total tokens (prompt + completion) across all billable rows.
     *
     * Powers the site-wide "Tokens (30d)" figure. Unlike get_token_costs() this
     * does not require a model_name, so it keeps counting rows whose model was
     * never recorded; the two therefore need not agree exactly, and this one is
     * the more complete total.
     *
     * Background embedding/rerank spend is written against SITEID, so a
     * whole-site call ($courseid = 0) includes it and a per-course call does not.
     * That means this total legitimately exceeds the sum of per-course totals.
     *
     * @param int $courseid 0 for the whole site, or a specific course.
     * @param int $since Unix timestamp lower bound; 0 for no bound.
     * @return int Total tokens.
     */
    public static function get_total_tokens(int $courseid = 0, int $since = 0): int {
        global $DB;

        $where = self::spend_rows_predicate('m');
        $params = [];
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // v7.4.2: add thinking tokens for the models whose provider reports them
        // outside completion_tokens. This query prices nothing and groups by no
        // model, so the vendor rule arrives as SQL rather than as a PHP branch;
        // both come from the one prefix list in token_cost_manager. Adding
        // reasoning unconditionally would double-count OpenAI, whose reported
        // completion_tokens already contains it.
        $extraoutput = token_cost_manager::extra_output_tokens_sql('m');
        $sql = "SELECT COALESCE(SUM(COALESCE(m.prompt_tokens, 0)
                               + COALESCE(m.completion_tokens, 0)
                               + {$extraoutput}), 0)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}";

        return (int) $DB->get_field_sql($sql, $params);
    }

    /**
     * Aggregate token spend per model, including background RAG spend.
     *
     * Chat spend is the role='assistant' rows. Background spend is the ledger
     * that base_embedding_provider::log_embedding_cost() and
     * voyage_reranker::log_rerank_cost() write with role='system' -- those exist
     * specifically to make indexing and rerank cost visible, so a filter of
     * role='assistant' alone silently hid real API spend.
     *
     * premium_router also writes role='system' rows, but with zero tokens and
     * the escalation target's model_name. Those are metadata, not spend: the
     * escalated call itself is logged separately as an assistant row, so
     * counting them would double-count each escalated turn against that model.
     * They are excluded by matching on interaction_type rather than on role.
     *
     * `category` ('chat' / 'embedding' / 'rerank') is part of the grouping so
     * background spend can never merge into a chat bucket, and so a consumer can
     * split RAG cost from chat cost. `response_count` means assistant responses
     * for chat rows and API calls for embedding/rerank rows.
     *
     * NOTE on scope: embedding and rerank rows are written against SITEID rather
     * than the course whose content was indexed, so they appear only in a
     * whole-site aggregate ($courseid = 0). A per-course call legitimately
     * returns chat spend only.
     *
     * estimated_cost_usd is null when the model is absent from the rate card,
     * which is currently the case for Voyage embedding and rerank models. Null
     * means unknown, not free.
     *
     * @param int $courseid 0 for the whole site, or a specific course.
     * @param int $since Unix timestamp lower bound; 0 for no bound.
     * @return array List of ['model', 'category', 'response_count',
     *               'total_prompt_tokens', 'total_completion_tokens',
     *               'total_tokens', 'estimated_cost_usd'].
     */
    public static function get_token_costs(int $courseid = 0, int $since = 0): array {
        global $DB;

        // Rows that represent a real billable API call.
        $where = "m.model_name IS NOT NULL AND m.model_name != ''
                  AND " . self::spend_rows_predicate('m');
        $params = [];
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // v7.0.6: quiz is reported separately. It stays inside the 'chat'
        // *capability* for cap purposes (see spend_guard::capability_sql) but
        // is its own *category* for reporting, because folding it into chat is
        // what hid it. Cap by capability, report by category.
        // 'model_bench' must be named here, not left to the ELSE. This CASE falls
        // back to 'chat', so benchmark spend on a never-served candidate model
        // would be reported AS CHAT in the per-model cost table and in the Redash
        // export -- an exclusion cannot fix that, because this consumer keeps
        // benchmark rows deliberately. Reporting it as its own category is the fix.
        $category = "CASE WHEN m.interaction_type IN ('embedding', 'rerank', 'quiz', 'model_bench')
                          THEN m.interaction_type ELSE 'chat' END";

        // Recordset, not get_records_sql: the grouping key is (model, category),
        // so model_name is not unique across rows and would silently collapse
        // two groups into one if it were used as the array key.
        $sql = "SELECT m.model_name,
                       {$category} AS category,
                       COUNT(m.id) AS response_count,
                       SUM(COALESCE(m.prompt_tokens, 0)) AS total_prompt_tokens,
                       SUM(COALESCE(m.completion_tokens, 0)) AS total_completion_tokens,
                       SUM(COALESCE(m.reasoning_tokens, 0)) AS total_reasoning_tokens,
                       SUM(COALESCE(m.tokens_used, 0)) AS total_tokens
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}
              GROUP BY m.model_name, {$category}
              ORDER BY total_tokens DESC";

        $result = [];
        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $row) {
            $prompttokens = (int) $row->total_prompt_tokens;
            $completiontokens = (int) $row->total_completion_tokens;
            // v7.4.2: reported separately AND priced. The per-model table and
            // get_monthly_provider_spend() are read side by side, so a model
            // priced without its thinking here and with it there would look
            // like a bug in one of them.
            $reasoningtokens = (int) $row->total_reasoning_tokens;
            $result[] = [
                'model' => $row->model_name,
                'category' => $row->category,
                'response_count' => (int) $row->response_count,
                'total_prompt_tokens' => $prompttokens,
                'total_completion_tokens' => $completiontokens,
                'total_reasoning_tokens' => $reasoningtokens,
                'total_tokens' => (int) $row->total_tokens,
                'estimated_cost_usd' => token_cost_manager::estimate_cost(
                    $row->model_name,
                    $prompttokens,
                    $completiontokens,
                    $reasoningtokens
                ),
            ];
        }
        $rs->close();

        return $result;
    }

    /**
     * Per-provider USD spend for one calendar month.
     *
     * This is what the Saylor AI Spend dashboard pulls (see
     * \local_ai_course_assistant\spend_export for the contract and the endpoint).
     * It differs from get_token_costs() in three ways that all matter here:
     *
     *  - The window is a CLOSED month [start, end) in UTC, never an open-ended
     *    lower bound. `since`-shaped windows are right for "last 30 days" panels
     *    and wrong for monthly billing: with an open upper bound every month
     *    would contain every earlier month, so each month's spend would be
     *    re-reported in every later pull and the dashboard's yearly total would
     *    be a running sum of running sums.
     *  - It groups by provider as well as model, because the dashboard bills by
     *    vendor and one vendor serves several models.
     *  - It COUNTS what it could not price instead of dropping it.
     *    token_cost_manager::estimate_cost() returns null for a model with no
     *    rate-card prefix and every existing caller reads that null as "add
     *    nothing", which is how 100% of production chat spend came to report as
     *    $0.00: gemini-2.5-flash matched no prefix. v7.4.0 fixes the rate card,
     *    but the failure mode is structural — the next unpriced model does the
     *    same thing silently. `unpriced_rows` / `unpriced_models` make a
     *    reported zero distinguishable from an actual zero.
     *
     * Pricing resolves through \local_ai_course_assistant\model_registry (since
     * v7.4.0 estimate_cost() is a thin wrapper over it), so an admin correcting a
     * price in the model registry table changes this figure with no code deploy.
     *
     * Row selection is spend_rows_predicate() verbatim: it encodes the
     * assistant-vs-system and interaction_type rules, and hand-rolling the
     * condition is what produced both the RAG-priced-at-$0.00 bug and the
     * premium_router double-count.
     *
     * A provider whose every model was unpriced still appears, at 0.0, rather
     * than vanishing from the map: an explicit zero next to a non-zero
     * `unpriced_rows` is far more likely to be noticed than an absent key.
     *
     * @param string $month Calendar month as YYYY-MM.
     * @return array{by_provider: array<string, float>, by_model: array<string, float>,
     *               unpriced_rows: int, unpriced_models: string[]}
     * @throws \invalid_parameter_exception When $month is not a valid YYYY-MM.
     */
    public static function get_monthly_provider_spend(string $month): array {
        global $DB;

        // Parsing lives in spend_export so the endpoint can reject a bad month
        // before doing any work, without a second copy of the regex here.
        $range = spend_export::month_range($month);
        if ($range === null) {
            // The offending value is deliberately not interpolated: it is
            // attacker-controlled and this message reaches the error log.
            throw new \invalid_parameter_exception('Month must be a valid calendar month formatted YYYY-MM');
        }
        [$start, $end] = $range;

        $where = "m.timecreated >= :monthstart AND m.timecreated < :monthend
                  AND m.model_name IS NOT NULL AND m.model_name <> :emptymodel
                  AND " . self::spend_rows_predicate('m');
        $params = ['monthstart' => $start, 'monthend' => $end, 'emptymodel' => ''];

        // Recordset, not get_records_sql: the grouping key is (provider, model),
        // so the first selected column repeats across models and get_records_sql
        // would keep only the last model of each provider.
        // v7.4.2: reasoning_tokens is summed and handed to estimate_cost, which
        // adds it to output only for models whose provider reports thinking
        // OUTSIDE completion_tokens. Selecting it but not passing it is what
        // would leave this endpoint reporting the same floor the Cloud Run shim
        // reported: on Gemini, thinking was the larger half of real output.
        $sql = "SELECT COALESCE(m.provider, 'unknown') AS provider,
                       m.model_name,
                       COUNT(m.id) AS callcount,
                       SUM(COALESCE(m.prompt_tokens, 0)) AS prompttokens,
                       SUM(COALESCE(m.completion_tokens, 0)) AS completiontokens,
                       SUM(COALESCE(m.reasoning_tokens, 0)) AS reasoningtokens
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}
              GROUP BY COALESCE(m.provider, 'unknown'), m.model_name";

        $byprovider = [];
        $bymodel = [];
        $unpricedrows = 0;
        $unpricedmodels = [];

        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $row) {
            $provider = (string) $row->provider;
            $model = (string) $row->model_name;
            $cost = token_cost_manager::estimate_cost(
                $model,
                (int) $row->prompttokens,
                (int) $row->completiontokens,
                (int) $row->reasoningtokens
            );

            // Register the provider even when nothing here can be priced.
            if (!array_key_exists($provider, $byprovider)) {
                $byprovider[$provider] = 0.0;
            }

            if ($cost === null) {
                $unpricedrows += (int) $row->callcount;
                $unpricedmodels[$model] = true;
                continue;
            }

            $byprovider[$provider] += $cost;
            $bymodel[$model] = ($bymodel[$model] ?? 0.0) + $cost;
        }
        $rs->close();

        // Round only at the end: rounding each group first would drift on a
        // month with thousands of groups.
        foreach ($byprovider as $key => $value) {
            $byprovider[$key] = round($value, 6);
        }
        foreach ($bymodel as $key => $value) {
            $bymodel[$key] = round($value, 6);
        }
        ksort($byprovider);
        ksort($bymodel);
        $unpricedmodels = array_keys($unpricedmodels);
        sort($unpricedmodels);

        return [
            'by_provider' => $byprovider,
            'by_model' => $bymodel,
            'unpriced_rows' => $unpricedrows,
            'unpriced_models' => $unpricedmodels,
        ];
    }

    /**
     * Get per-student usage summary for a course.
     *
     * @param int $courseid
     * @param int $since Timestamp filter.
     * @return array Array of student usage data.
     */
    public static function get_student_usage(int $courseid, int $since = 0): array {
        global $DB;

        [$coursewhere, $params] = self::course_clause($courseid);
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        $sql = "SELECT m.userid,
                       u.firstname,
                       u.lastname,
                       COUNT(m.id) AS message_count,
                       MAX(m.timecreated) AS last_active
                  FROM {local_ai_course_assistant_msgs} m
                  JOIN {user} u ON u.id = m.userid
                 WHERE m.role = 'user' AND " . self::meta_rows_excluded('m') . "{$coursewhere}{$timewhere}
                 GROUP BY m.userid, u.firstname, u.lastname
                 ORDER BY message_count DESC";

        return $DB->get_records_sql($sql, $params);
    }

    /**
     * SQL fragment and params restricting a query to one course, or to all.
     *
     * Course id 0 means "every course" throughout the dashboard: it is what the
     * All courses option in the picker sends, and what the Overall Usage panel
     * asks for. Several counters here used to interpolate
     * "WHERE courseid = :courseid" unconditionally, which turned that request
     * into a filter for rows literally stored against course 0 -- of which there
     * are none. The panels went quietly empty instead of erroring, and only in
     * site-wide mode, which is the one mode there is no per-course page to
     * cross-check against. Routing every counter through one helper is what
     * stops that drifting apart again.
     *
     * @param int $courseid Course id, or 0 for every course.
     * @param string $alias Table alias used in the query, empty for none.
     * @return array [string $whereclause, array $params] -- the clause is a
     *               trailing AND fragment, so the caller supplies the WHERE.
     */
    private static function course_clause(int $courseid, string $alias = 'm'): array {
        if ($courseid <= 0) {
            return ['', []];
        }
        $prefix = $alias !== '' ? $alias . '.' : '';
        return [" AND {$prefix}courseid = :courseid", ['courseid' => $courseid]];
    }

    /**
     * Get enrollment counts for one course, or for the whole site.
     *
     * Course id 0 means every course here as it does everywhere else in this
     * class, and the shape of the answer has to stay the same in both modes.
     * It did not: the site-wide branch returned a bare list of per-course rows
     * ([['courseid' => 3, 'total_enrolled' => 40], ...]) with no top-level
     * total_enrolled key at all. get_analytics_overall JSON-encodes this array
     * as PARAM_RAW, so nothing validated the shape; the dashboard read
     * enrollment.total_enrolled off a list, got undefined, and painted the
     * TOTAL STUDENTS tile as 0 while every neighbouring tile -- routed through
     * course_clause() in v7.2.4 -- showed real site-wide traffic. Zero students
     * next to 25.3 messages per student is the signature.
     *
     * Site-wide counts distinct users, not enrolment rows: a learner enrolled
     * in six courses is one student, and summing the per-course rows would have
     * counted them six times. The per-course number is distinct users for the
     * same reason -- a user carrying both a manual and a self enrolment in one
     * course is still one student. The per-course breakdown the old site-wide
     * branch returned is preserved under 'courses' so no data is lost.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Unused; accepted because the sibling getters take a time
     *                   window and the external functions pass one positionally.
     *                   Enrolment is a point-in-time count and is not windowed.
     * @return array ['total_enrolled' => int] plus, site-wide, 'courses' => list.
     */
    public static function get_enrollment_counts(int $courseid = 0, int $since = 0): array {
        global $DB;

        [$coursewhere, $params] = self::course_clause($courseid, 'e');

        $sql = "SELECT COUNT(DISTINCT ue.userid)
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.status = 0{$coursewhere}";
        $result = ['total_enrolled' => (int) $DB->count_records_sql($sql, $params)];

        if ($courseid > 0) {
            return $result;
        }

        $sql = "SELECT e.courseid, COUNT(DISTINCT ue.userid) AS total_enrolled
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.status = 0
                 GROUP BY e.courseid
                 ORDER BY e.courseid ASC";
        $result['courses'] = [];
        foreach ($DB->get_records_sql($sql) as $row) {
            $result['courses'][] = [
                'courseid' => (int) $row->courseid,
                'total_enrolled' => (int) $row->total_enrolled,
            ];
        }
        return $result;
    }

    /**
     * Get session statistics inferred from message timestamps.
     *
     * A "session" is a group of messages by the same user in the same course
     * where consecutive messages are less than 30 minutes apart.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Session statistics.
     */
    public static function get_session_stats(int $courseid, int $since = 0): array {
        global $DB;

        $params = [];
        $where = "m.role = 'user' AND " . self::meta_rows_excluded('m');
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // m.id leads the select: get_records_sql keys rows by the first column
        // and silently collapses duplicates, so keying by userid dropped every
        // message after a user's first and undercounted sessions.
        $sql = "SELECT m.id, m.userid, m.timecreated
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}
                 ORDER BY m.userid ASC, m.timecreated ASC";
        $records = $DB->get_records_sql($sql, $params);

        $sessions = [];
        $currentuserid = null;
        $sessionstart = 0;
        $sessionend = 0;
        $sessionmsgcount = 0;

        foreach ($records as $record) {
            if ($record->userid !== $currentuserid || ($record->timecreated - $sessionend) > 1800) {
                // Save previous session.
                if ($currentuserid !== null && $sessionmsgcount > 0) {
                    $sessions[] = [
                        'duration' => $sessionend - $sessionstart,
                        'messages' => $sessionmsgcount,
                    ];
                }
                // Start new session.
                $currentuserid = $record->userid;
                $sessionstart = $record->timecreated;
                $sessionend = $record->timecreated;
                $sessionmsgcount = 1;
            } else {
                $sessionend = $record->timecreated;
                $sessionmsgcount++;
            }
        }
        // Save last session.
        if ($currentuserid !== null && $sessionmsgcount > 0) {
            $sessions[] = [
                'duration' => $sessionend - $sessionstart,
                'messages' => $sessionmsgcount,
            ];
        }

        $totalsessions = count($sessions);
        if ($totalsessions === 0) {
            return ['total_sessions' => 0, 'avg_duration_minutes' => 0.0, 'avg_messages_per_session' => 0.0];
        }

        $totalduration = array_sum(array_column($sessions, 'duration'));
        $totalmessages = array_sum(array_column($sessions, 'messages'));

        return [
            'total_sessions' => $totalsessions,
            'avg_duration_minutes' => round($totalduration / $totalsessions / 60, 1),
            'avg_messages_per_session' => round($totalmessages / $totalsessions, 1),
        ];
    }

    /**
     * Get return rate — users who came back on 2+ distinct calendar days.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Return rate data.
     */
    public static function get_return_rate(int $courseid, int $since = 0): array {
        global $DB;

        $params = [];
        $where = "m.role = 'user' AND " . self::meta_rows_excluded('m');
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // Total unique users.
        $sql = "SELECT COUNT(DISTINCT m.userid)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}";
        $totalusers = (int) $DB->count_records_sql($sql, $params);

        if ($totalusers === 0) {
            return ['total_users' => 0, 'returning_users' => 0, 'return_rate_pct' => 0.0];
        }

        // Users with messages on 2+ distinct days.
        //
        // FLOOR(timecreated / 86400), not FROM_UNIXTIME(..., '%Y-%m-%d'):
        // FROM_UNIXTIME is MySQL-only and this query is fatal on Postgres. The
        // integer form buckets by UTC day rather than by the database session's
        // timezone, which is a small semantic shift and arguably the steadier
        // definition -- "two distinct days" no longer depends on server config.
        $sql = "SELECT COUNT(*) FROM (
                    SELECT m.userid
                      FROM {local_ai_course_assistant_msgs} m
                     WHERE {$where}
                     GROUP BY m.userid
                    HAVING COUNT(DISTINCT FLOOR(m.timecreated / 86400)) >= 2
                ) returning_users";
        $returningusers = (int) $DB->count_records_sql($sql, $params);

        return [
            'total_users' => $totalusers,
            'returning_users' => $returningusers,
            'return_rate_pct' => round(($returningusers / $totalusers) * 100, 1),
        ];
    }

    /**
     * Get hourly and day-of-week message distribution.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Distribution data with 'hourly' and 'daily' keys.
     */
    public static function get_time_distribution(int $courseid, int $since = 0): array {
        global $DB;

        $params = [];
        $where = "m.role = 'user' AND " . self::meta_rows_excluded('m');
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        $sql = "SELECT m.timecreated
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}";
        // get_fieldset_sql returns a flat array of values rather than a map
        // keyed on the first column — necessary because timecreated values
        // collide for messages sent in the same second.
        $timestamps = $DB->get_fieldset_sql($sql, $params);

        // Initialize distributions.
        $hourly = array_fill(0, 24, 0);
        $daily = ['Mon' => 0, 'Tue' => 0, 'Wed' => 0, 'Thu' => 0, 'Fri' => 0, 'Sat' => 0, 'Sun' => 0];

        foreach ($timestamps as $ts) {
            $hour = (int) date('G', $ts);
            $hourly[$hour]++;

            $dayname = date('D', $ts);
            if (isset($daily[$dayname])) {
                $daily[$dayname]++;
            }
        }

        return [
            'hourly' => $hourly,
            'daily' => $daily,
        ];
    }

    /**
     * Compare AI users vs non-users on grades, completion, and time-to-completion.
     *
     * @param int $courseid Course ID (must be > 0).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Comparison data for AI users and non-users.
     */
    public static function get_ai_vs_nonusers(int $courseid, int $since = 0): array {
        global $DB;

        $emptygroup = ['count' => 0, 'avg_grade' => 0.0, 'completion_rate' => 0.0, 'avg_days_to_completion' => 0.0];

        if ($courseid <= 0) {
            return ['ai_users' => $emptygroup, 'non_users' => $emptygroup];
        }

        // Get all enrolled students.
        $sql = "SELECT DISTINCT ue.userid
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE e.courseid = :courseid AND ue.status = 0";
        $enrolled = $DB->get_fieldset_sql($sql, ['courseid' => $courseid]);

        if (empty($enrolled)) {
            return ['ai_users' => $emptygroup, 'non_users' => $emptygroup];
        }

        // Get AI users (those who sent at least one message).
        [$coursewhere, $msgparams] = self::course_clause($courseid);
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND m.timecreated >= :since';
            $msgparams['since'] = $since;
        }
        $sql = "SELECT DISTINCT m.userid
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.role = 'user' AND " . self::meta_rows_excluded('m') . "{$coursewhere}{$timewhere}";
        $aiuserids = $DB->get_fieldset_sql($sql, $msgparams);

        $aiuserset = array_flip($aiuserids);
        $nonuserids = [];
        foreach ($enrolled as $uid) {
            if (!isset($aiuserset[$uid])) {
                $nonuserids[] = $uid;
            }
        }
        // Ensure aiuserids only includes enrolled students.
        $aiuserids = array_intersect($aiuserids, $enrolled);

        // Bounded loop: exactly two cohorts, and each metric inside is one
        // aggregate query over the whole cohort via get_in_or_equal() — never a
        // query per learner.
        $result = [];
        foreach (['ai_users' => $aiuserids, 'non_users' => $nonuserids] as $label => $userids) {
            $count = count($userids);
            if ($count === 0) {
                $result[$label] = $emptygroup;
                continue;
            }

            // Average grade from course total grade item.
            $avggrade = 0.0;
            try {
                [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
                $inparams['courseid'] = $courseid;
                $sql = "SELECT AVG(gg.finalgrade) AS avg_grade
                          FROM {grade_grades} gg
                          JOIN {grade_items} gi ON gi.id = gg.itemid
                         WHERE gi.courseid = :courseid
                           AND gi.itemtype = 'course'
                           AND gg.userid {$insql}
                           AND gg.finalgrade IS NOT NULL";
                $row = $DB->get_record_sql($sql, $inparams);
                if ($row && $row->avg_grade !== null) {
                    $avggrade = round((float) $row->avg_grade, 2);
                }
            } catch (\Throwable $e) {
                $avggrade = 0.0;
            }

            // Completion rate.
            $completionrate = 0.0;
            try {
                [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
                $inparams['courseid'] = $courseid;
                $sql = "SELECT COUNT(cc.id) AS completed
                          FROM {course_completions} cc
                         WHERE cc.course = :courseid
                           AND cc.userid {$insql}
                           AND cc.timecompleted IS NOT NULL";
                $completed = (int) $DB->count_records_sql($sql, $inparams);
                $completionrate = round(($completed / $count) * 100, 1);
            } catch (\Throwable $e) {
                $completionrate = 0.0;
            }

            // Average days to completion.
            $avgdays = 0.0;
            try {
                [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
                $inparams['courseid'] = $courseid;
                $sql = "SELECT AVG(cc.timecompleted - ue.timestart) AS avg_seconds
                          FROM {course_completions} cc
                          JOIN {user_enrolments} ue ON ue.userid = cc.userid
                          JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = :courseid
                         WHERE cc.course = e.courseid
                           AND cc.userid {$insql}
                           AND cc.timecompleted IS NOT NULL
                           AND ue.timestart > 0";
                $row = $DB->get_record_sql($sql, $inparams);
                if ($row && $row->avg_seconds !== null && $row->avg_seconds > 0) {
                    $avgdays = round((float) $row->avg_seconds / 86400, 1);
                }
            } catch (\Throwable $e) {
                $avgdays = 0.0;
            }

            $result[$label] = [
                'count' => $count,
                'avg_grade' => $avggrade,
                'completion_rate' => $completionrate,
                'avg_days_to_completion' => $avgdays,
            ];
        }

        return $result;
    }

    /**
     * Get per-unit (course module / section) usage from the cmid column.
     *
     * @param int $courseid Course ID.
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Usage data grouped by section.
     */
    public static function get_unit_usage(int $courseid, int $since = 0): array {
        global $DB;

        if ($courseid <= 0) {
            return [];
        }

        $params = ['courseid' => $courseid];
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // Aggregate BY SECTION in SQL, not per-cmid then summed in PHP.
        //
        // COUNT(DISTINCT userid) was computed per activity and the results added
        // together, so one learner who chatted from four activities in a unit
        // counted as four students. On a Saylor unit with 8-12 subunit pages the
        // students column was inflated several-fold, and the dashboard derives
        // "msgs/student" by dividing by it, so that figure was deflated by the
        // same factor. The old comment on the summing line even said the
        // re-aggregation was needed; the code summed anyway.
        //
        // course_modules.section is an FK to course_sections.id, so the join
        // gives a true per-section distinct count.
        $sql = "SELECT cs.id AS sectionid,
                       cs.section AS sectionnum,
                       COUNT(m.id) AS message_count,
                       COUNT(DISTINCT m.userid) AS student_count
                  FROM {local_ai_course_assistant_msgs} m
                  JOIN {course_modules} cm ON cm.id = m.cmid AND cm.course = m.courseid
                  JOIN {course_sections} cs ON cs.id = cm.section
                 WHERE m.courseid = :courseid AND m.cmid IS NOT NULL AND m.role = 'user'{$timewhere}
                 GROUP BY cs.id, cs.section
                 ORDER BY cs.section ASC";
        $rows = $DB->get_records_sql($sql, $params);

        if (empty($rows)) {
            return [];
        }

        // Map cmid to section via modinfo.
        try {
            $modinfo = get_fast_modinfo($courseid);
        } catch (\Throwable $e) {
            return [];
        }

        // modinfo is now needed only for the display name; the counts are
        // already correct and already ordered by the query.
        $result = [];
        foreach ($rows as $row) {
            try {
                $sectioninfo = $modinfo->get_section_info((int) $row->sectionnum);
                $sectionname = get_section_name($courseid, $sectioninfo);
            } catch (\Throwable $e) {
                continue;
            }
            $result[] = [
                'section_name'  => $sectionname,
                'section_num'   => (int) $row->sectionnum,
                'student_count' => (int) $row->student_count,
                'message_count' => (int) $row->message_count,
            ];
        }

        return $result;
    }

    /**
     * Get message breakdown by interaction type.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Breakdown by interaction type.
     */
    public static function get_usage_type_breakdown(int $courseid, int $since = 0): array {
        global $DB;

        $params = [];
        $where = "m.role = 'user' AND " . self::meta_rows_excluded('m');
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        $sql = "SELECT COALESCE(m.interaction_type, 'chat') AS type, COUNT(m.id) AS cnt
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}
                 GROUP BY COALESCE(m.interaction_type, 'chat')
                 ORDER BY cnt DESC";
        $rows = $DB->get_records_sql($sql, $params);

        $total = 0;
        $items = [];
        foreach ($rows as $row) {
            $cnt = (int) $row->cnt;
            $total += $cnt;
            $items[] = ['type' => $row->type, 'count' => $cnt];
        }

        // Compute percentages.
        foreach ($items as &$item) {
            $item['pct'] = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0.0;
        }

        return $items;
    }

    /**
     * Extract top keywords from user messages with categorization.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Top 50 keywords with frequency and category.
     */
    public static function extract_keywords(int $courseid, int $since = 0): array {
        global $DB;

        $params = [];
        $where = "m.role = 'user' AND " . self::meta_rows_excluded('m');
        if ($courseid > 0) {
            $where .= ' AND m.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }

        // Bounded sample (see self::TEXT_SAMPLE_CAP) — keyword extraction is a
        // PHP-side text scan and must not load an entire large course's bodies.
        $sql = "SELECT m.message
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE {$where}
                 ORDER BY m.timecreated DESC";
        $messages = $DB->get_fieldset_sql($sql, $params, 0, self::TEXT_SAMPLE_CAP);

        if (empty($messages)) {
            return [];
        }

        // English stopwords.
        $stopwords = array_flip([
            'the', 'is', 'a', 'an', 'in', 'on', 'at', 'to', 'for', 'of', 'and', 'or', 'but', 'not',
            'with', 'this', 'that', 'what', 'how', 'can', 'do', 'does', 'did', 'will', 'would', 'could',
            'should', 'have', 'has', 'had', 'be', 'been', 'being', 'was', 'were', 'are', 'am', 'my',
            'your', 'we', 'they', 'them', 'their', 'you', 'it', 'its', 'from', 'by', 'about', 'as',
            'if', 'when', 'where', 'which', 'who', 'whom', 'than', 'then', 'into', 'out', 'up', 'down',
            'more', 'some', 'other', 'just', 'also', 'like', 'make', 'know', 'very', 'much', 'all',
            'only', 'most', 'over', 'such', 'each', 'so', 'no', 'there', 'here', 'these', 'those',
            'may', 'both', 'still', 'between', 'through', 'because', 'after', 'before',
        ]);

        // Navigation keywords.
        $navigationwords = array_flip([
            'navigate', 'button', 'click', 'submit', 'find', 'page', 'link', 'menu', 'course',
            'assignment', 'grade', 'deadline', 'login', 'enroll', 'access', 'download', 'upload',
            'tab', 'setting',
        ]);

        // UX keywords.
        $uxwords = array_flip([
            'error', 'bug', 'broken', 'slow', 'crash', 'freeze', 'confusing', 'difficult', 'unclear', 'wrong',
        ]);

        // Tokenize and count.
        $freq = [];
        foreach ($messages as $msg) {
            $tokens = preg_split('/[^a-zA-Z]+/', strtolower($msg), -1, PREG_SPLIT_NO_EMPTY);
            foreach ($tokens as $token) {
                if (strlen($token) < 3) {
                    continue;
                }
                if (isset($stopwords[$token])) {
                    continue;
                }
                if (!isset($freq[$token])) {
                    $freq[$token] = 0;
                }
                $freq[$token]++;
            }
        }

        // Sort by frequency descending.
        arsort($freq);

        // Take top 50 and categorize.
        $result = [];
        $i = 0;
        foreach ($freq as $word => $count) {
            if ($i >= 50) {
                break;
            }
            if (isset($navigationwords[$word])) {
                $category = 'navigation';
            } else if (isset($uxwords[$word])) {
                $category = 'ux';
            } else {
                $category = 'concept';
            }
            $result[] = [
                'keyword' => $word,
                'frequency' => $count,
                'category' => $category,
            ];
            $i++;
        }

        return $result;
    }

    /**
     * Get message rating summary (thumbs up/down, hallucination flags).
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Rating summary.
     */
    public static function get_message_rating_summary(int $courseid, int $since = 0): array {
        global $DB;

        $params = [];
        $where = '1 = 1';
        if ($courseid > 0) {
            $where .= ' AND r.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        if ($since > 0) {
            $where .= ' AND r.timecreated >= :since';
            $params['since'] = $since;
        }

        try {
            $sql = "SELECT
                        SUM(CASE WHEN r.rating = 1 THEN 1 ELSE 0 END) AS thumbs_up,
                        SUM(CASE WHEN r.rating = -1 THEN 1 ELSE 0 END) AS thumbs_down,
                        SUM(CASE WHEN r.is_hallucination = 1 THEN 1 ELSE 0 END) AS hallucination_flags,
                        COUNT(r.id) AS total_ratings
                      FROM {local_ai_course_assistant_msg_ratings} r
                 LEFT JOIN {local_ai_course_assistant_msgs} m ON m.id = r.messageid
                     WHERE {$where}";
            $row = $DB->get_record_sql($sql, $params);

            return [
                'thumbs_up' => (int) ($row->thumbs_up ?? 0),
                'thumbs_down' => (int) ($row->thumbs_down ?? 0),
                'hallucination_flags' => (int) ($row->hallucination_flags ?? 0),
                'total_ratings' => (int) ($row->total_ratings ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['thumbs_up' => 0, 'thumbs_down' => 0, 'hallucination_flags' => 0, 'total_ratings' => 0];
        }
    }

    /**
     * Get average messages to resolution (first thumbs-up in a session).
     *
     * Uses the same 30-minute gap session logic as get_session_stats.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Resolution metrics.
     */
    public static function get_messages_to_resolution(int $courseid, int $since = 0): array {
        global $DB;

        $zeroresult = ['avg_messages' => 0.0, 'median_messages' => 0, 'sample_size' => 0];

        try {
            // The session walk needs BOTH roles.
            //
            // Ratings are recorded against ASSISTANT message ids (the client
            // submits the id from the SSE done frame, i.e. the assistant row),
            // but this walk used to fetch role='user' rows only and test THEIR
            // ids against the rated set. msgs.id is one shared sequence, so the
            // intersection was always empty and the metric was a permanent 0.0
            // on sites with thousands of thumbs-ups -- rendered, since v7.3.0,
            // as a confident stat card on the Feedback tab.
            //
            // Bounding to learners who actually rated keeps this from being a
            // full-table walk: only they can contribute a data point.
            $params = [];
            $where = "m.role IN ('user', 'assistant') AND " . self::meta_rows_excluded('m');
            if ($courseid > 0) {
                $where .= ' AND m.courseid = :courseid';
                $params['courseid'] = $courseid;
            }
            if ($since > 0) {
                $where .= ' AND m.timecreated >= :since';
                $params['since'] = $since;
            }
            $where .= " AND m.userid IN (
                SELECT r2.userid
                  FROM {local_ai_course_assistant_msg_ratings} r2
                 WHERE r2.rating = 1"
                . ($courseid > 0 ? ' AND r2.courseid = :rcourseid' : '')
                . ($since > 0 ? ' AND r2.timecreated >= :rsince' : '')
                . ')';
            if ($courseid > 0) {
                $params['rcourseid'] = $courseid;
            }
            if ($since > 0) {
                $params['rsince'] = $since;
            }

            // id tiebreak matters: a user turn and its assistant reply can share
            // a timecreated second, and inverting them undercounts by one.
            $sql = "SELECT m.id, m.userid, m.role, m.timecreated
                      FROM {local_ai_course_assistant_msgs} m
                     WHERE {$where}
                     ORDER BY m.userid ASC, m.timecreated ASC, m.id ASC";
            $messages = $DB->get_records_sql($sql, $params);

            if (empty($messages)) {
                return $zeroresult;
            }

            // Get all thumbs-up rated message IDs.
            $ratingparams = [];
            $ratingwhere = 'r.rating = 1';
            if ($courseid > 0) {
                $ratingwhere .= ' AND r.courseid = :courseid';
                $ratingparams['courseid'] = $courseid;
            }
            if ($since > 0) {
                $ratingwhere .= ' AND r.timecreated >= :since';
                $ratingparams['since'] = $since;
            }
            $sql = "SELECT r.messageid
                      FROM {local_ai_course_assistant_msg_ratings} r
                 LEFT JOIN {local_ai_course_assistant_msgs} msg ON msg.id = r.messageid
                     WHERE {$ratingwhere}";
            $ratedids = $DB->get_fieldset_sql($sql, $ratingparams);
            $ratedset = array_flip($ratedids);

            if (empty($ratedset)) {
                return $zeroresult;
            }

            // Build sessions and find first thumbs-up in each.
            $resolutioncounts = [];
            $currentuserid = null;
            $sessionmsgcount = 0;
            $sessionend = 0;
            $sessionresolved = false;

            foreach ($messages as $msg) {
                $isuser = ($msg->role === 'user');
                if ($msg->userid !== $currentuserid || ($msg->timecreated - $sessionend) > 1800) {
                    // New session. Count only the learner's own turns.
                    $currentuserid = $msg->userid;
                    $sessionmsgcount = $isuser ? 1 : 0;
                    $sessionend = $msg->timecreated;
                    $sessionresolved = false;
                } else {
                    $sessionend = $msg->timecreated;
                    if ($isuser) {
                        $sessionmsgcount++;
                    }
                }

                // A thumbs-up lands on an ASSISTANT row; the answer is how many
                // learner turns it took to get there.
                if (!$isuser && !$sessionresolved && $sessionmsgcount > 0 && isset($ratedset[$msg->id])) {
                    $resolutioncounts[] = $sessionmsgcount;
                    $sessionresolved = true;
                }
            }

            if (empty($resolutioncounts)) {
                return $zeroresult;
            }

            sort($resolutioncounts);
            $samplesize = count($resolutioncounts);
            $avg = round(array_sum($resolutioncounts) / $samplesize, 1);
            $mid = (int) floor($samplesize / 2);
            $median = $samplesize % 2 === 0
                ? (int) round(($resolutioncounts[$mid - 1] + $resolutioncounts[$mid]) / 2)
                : $resolutioncounts[$mid];

            return [
                'avg_messages' => $avg,
                'median_messages' => $median,
                'sample_size' => $samplesize,
            ];
        } catch (\Throwable $e) {
            return $zeroresult;
        }
    }

    /**
     * Get details of negatively-rated messages.
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @param int $limit Maximum number of results.
     * @return array Negative feedback details.
     */
    public static function get_negative_feedback_details(int $courseid, int $since = 0, int $limit = 50): array {
        global $DB;

        try {
            $params = [];
            $where = 'r.rating = -1';
            if ($courseid > 0) {
                $where .= ' AND r.courseid = :courseid';
                $params['courseid'] = $courseid;
            }
            if ($since > 0) {
                $where .= ' AND r.timecreated >= :since';
                $params['since'] = $since;
            }

            $sql = "SELECT r.id, SUBSTRING(COALESCE(m.message, r.rated_excerpt), 1, 200) AS message_excerpt,
                           r.comment, r.is_hallucination, r.timecreated, r.userid
                      FROM {local_ai_course_assistant_msg_ratings} r
                 LEFT JOIN {local_ai_course_assistant_msgs} m ON m.id = r.messageid
                     WHERE {$where}
                     ORDER BY r.timecreated DESC";
            $rows = $DB->get_records_sql($sql, $params, 0, $limit);

            $result = [];
            foreach ($rows as $row) {
                $result[] = [
                    'message_excerpt' => $row->message_excerpt,
                    'comment' => $row->comment ?? '',
                    'is_hallucination' => (int) ($row->is_hallucination ?? 0),
                    'timecreated' => (int) $row->timecreated,
                    'userid' => (int) $row->userid,
                ];
            }
            return $result;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get feedback survey summary (star ratings and survey respondent count).
     *
     * @param int $courseid Course ID (0 = all courses).
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Feedback summary.
     */
    public static function get_feedback_survey_summary(int $courseid, int $since = 0): array {
        global $DB;

        $default = [
            'avg_star_rating' => 0.0,
            'total_feedback' => 0,
            'rating_distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'survey_respondents' => 0,
        ];

        try {
            $params = [];
            $where = '1 = 1';
            if ($courseid > 0) {
                $where .= ' AND f.courseid = :courseid';
                $params['courseid'] = $courseid;
            }
            if ($since > 0) {
                $where .= ' AND f.timecreated >= :since';
                $params['since'] = $since;
            }

            // Star rating distribution.
            $sql = "SELECT f.rating, COUNT(f.id) AS cnt
                      FROM {local_ai_course_assistant_feedback} f
                     WHERE {$where}
                     GROUP BY f.rating";
            $rows = $DB->get_records_sql($sql, $params);

            $distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
            $totalfeedback = 0;
            $ratingsum = 0;
            foreach ($rows as $row) {
                $rating = (int) $row->rating;
                $cnt = (int) $row->cnt;
                if ($rating >= 1 && $rating <= 5) {
                    $distribution[$rating] = $cnt;
                }
                $totalfeedback += $cnt;
                $ratingsum += $rating * $cnt;
            }

            $avgrating = $totalfeedback > 0 ? round($ratingsum / $totalfeedback, 2) : 0.0;

            // Survey respondents (distinct users who left feedback).
            $sql = "SELECT COUNT(DISTINCT f.userid)
                      FROM {local_ai_course_assistant_feedback} f
                     WHERE {$where}";
            $surveyrespondents = (int) $DB->count_records_sql($sql, $params);

            return [
                'avg_star_rating' => $avgrating,
                'total_feedback' => $totalfeedback,
                'rating_distribution' => $distribution,
                'survey_respondents' => $surveyrespondents,
            ];
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Per-course metric snapshot for A/B experiment comparison.
     *
     * Generic by design: any two courses (one with a per-course override on,
     * one without) can be compared on engagement, not just the avatar probe.
     * All values are computed within the given time window.
     *
     * @param int $courseid Course ID.
     * @param int $since Timestamp for time range filter (0 = all time).
     * @return array Metric name => numeric value.
     */
    public static function get_experiment_metrics(int $courseid, int $since = 0): array {
        global $DB;

        $overview = self::get_overview($courseid, $since);
        $sessions = self::get_session_stats($courseid, $since);
        $returns = self::get_return_rate($courseid, $since);
        $enrolled = self::get_enrollment_counts($courseid)['total_enrolled'];

        // TTS plays: synthesis calls logged against the course in the window.
        $params = ['courseid' => $courseid];
        $timewhere = '';
        if ($since > 0) {
            $timewhere = ' AND m.timecreated >= :since';
            $params['since'] = $since;
        }
        $sql = "SELECT COUNT(m.id)
                  FROM {local_ai_course_assistant_msgs} m
                 WHERE m.courseid = :courseid
                   AND m.interaction_type IN ('openai_tts', 'xai_tts', 'gemini_tts'){$timewhere}";
        $ttsplays = (int) $DB->count_records_sql($sql, $params);

        $active = (int) $overview['active_students'];
        return [
            'enrolled' => $enrolled,
            'active_users' => $active,
            'usage_rate_pct' => $enrolled > 0 ? round($active / $enrolled * 100, 1) : 0,
            'sessions' => (int) $sessions['total_sessions'],
            'messages' => (int) $overview['total_messages'],
            'avg_messages_per_session' => (float) $sessions['avg_messages_per_session'],
            'avg_session_minutes' => (float) $sessions['avg_duration_minutes'],
            'return_rate_pct' => (float) $returns['return_rate_pct'],
            'tts_plays' => $ttsplays,
            'tts_per_active_user' => $active > 0 ? round($ttsplays / $active, 2) : 0,
        ];
    }
}
