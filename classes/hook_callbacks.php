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
 * Hook callbacks for local_ai_course_assistant.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Read an int plugin config value, falling back to $default ONLY when the
     * config has never been set. A literal "0" returns 0, not the default —
     * the ?: shortcut would silently apply the default and break documented
     * "set to 0 to disable / corner-snap / always-trigger" contracts.
     *
     * @param string $key Config key under local_ai_course_assistant.
     * @param int $default Value to return when the config is unset or empty string.
     * @return int
     */
    private static function config_int_with_default(string $key, int $default): int {
        $raw = get_config('local_ai_course_assistant', $key);
        return ($raw === false || $raw === '') ? $default : (int) $raw;
    }

    /**
     * Inject the chat widget into course pages via the before_footer hook.
     *
     * Wraps the real implementation in a try/catch so that any unexpected
     * throwable inside SOLA's widget injection cannot break page rendering.
     * The widget is non-essential; if injection fails for one request, the
     * rest of the page (navigation, content) must still render.
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    public static function inject_chat_widget(\core\hook\output\before_footer_html_generation $hook): void {
        try {
            self::do_inject_chat_widget($hook);
        } catch (\Throwable $e) {
            debugging(
                'SOLA widget injection skipped: ' . $e->getMessage(),
                DEBUG_DEVELOPER,
                $e->getTrace()
            );
        }
    }

    /**
     * v4.4.0: Send a Content-Security-Policy header on course pages where
     * SOLA is active. Default off — admin must flip the
     * csp_course_pages_mode setting to 'report-only' or 'enforce' to turn
     * it on.
     *
     * Why: this is defense-in-depth against the IBL AI / Raison incident on
     * 2026-04-29, where a rogue third-party widget got injected through the
     * additionalhtmlfooter config and ran with no network restrictions. A
     * CSP at this layer would not have stopped the inline `<script>` from
     * executing (Moodle requires `'unsafe-inline'` site-wide), but it would
     * have blocked the rogue iframe from `mentorai.iblai.app` and the
     * outbound auth call to `services.iblai.app` — leaving a quietly
     * broken bubble instead of a stack-overflow loop and exfil-capable
     * widget.
     *
     * Same gates as the widget injection: course/module page, plugin on,
     * SOLA enabled for course, not edit mode, not in a hidden category.
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function send_csp_for_course_page(\core\hook\output\before_http_headers $hook): void {
        try {
            $mode = (string) (get_config('local_ai_course_assistant', 'csp_course_pages_mode') ?: 'off');
            if ($mode !== 'report-only' && $mode !== 'enforce') {
                return;
            }
            if (!self::widget_would_render_here()) {
                return;
            }
            if (headers_sent()) {
                return;
            }

            // Course-page CSP. Looser than the SOLA-endpoint CSP because we
            // are sharing the page with arbitrary other Moodle plugins,
            // theme JS, and admin-pasted Additional HTML. Goal is not to
            // lock the page down, only to block the worst third-party
            // exfil and iframe-injection vectors.
            $cdnurl = (string) (get_config('local_ai_course_assistant', 'cdn_url') ?: '');
            $cdnhost = '';
            if ($cdnurl !== '') {
                $parts = parse_url($cdnurl);
                if (!empty($parts['scheme']) && !empty($parts['host'])) {
                    $cdnhost = $parts['scheme'] . '://' . $parts['host']
                        . (!empty($parts['port']) ? ':' . (int) $parts['port'] : '');
                }
            }
            $cdnsrc = $cdnhost !== '' ? ' ' . $cdnhost : '';
            $csp = "default-src 'self'; "
                 . "script-src 'self' 'unsafe-inline' 'unsafe-eval'" . $cdnsrc . "; "
                 . "style-src 'self' 'unsafe-inline'" . $cdnsrc . "; "
                 . "img-src 'self' data: blob: https:; "
                 . "media-src 'self' blob: https:; "
                 . "font-src 'self' data: https:; "
                 . "connect-src 'self'" . $cdnsrc . " wss: https:; "
                 . "frame-src 'self'" . $cdnsrc . " https://www.youtube.com https://player.vimeo.com; "
                 . "frame-ancestors 'self';";

            $headername = $mode === 'enforce'
                ? 'Content-Security-Policy'
                : 'Content-Security-Policy-Report-Only';
            header($headername . ': ' . $csp);
        } catch (\Throwable $e) {
            debugging(
                'SOLA course-page CSP send skipped: ' . $e->getMessage(),
                DEBUG_DEVELOPER,
                $e->getTrace()
            );
        }
    }

    /**
     * Replicate the gate logic of {@see do_inject_chat_widget()} so the CSP
     * hook only fires on the same pages the widget would inject on. Kept
     * read-only and side-effect-free; safe to call from before_http_headers.
     *
     * @return bool
     */
    private static function widget_would_render_here(): bool {
        global $PAGE, $USER;

        if (!get_config('local_ai_course_assistant', 'enabled')) {
            return false;
        }
        // v7.5.7: support mode renders on pages this method would otherwise
        // reject. Asking support_mode the same question the injector asks keeps
        // the CSP header and the widget on exactly the same set of pages; a page
        // that rendered the widget without the CSP would lose the defence added
        // after the injected-widget incident.
        if (\local_ai_course_assistant\support_mode::renders_here($PAGE)) {
            return true;
        }
        $context = $PAGE->context ?? null;
        if (!$context) {
            return false;
        }
        if ($context->contextlevel !== CONTEXT_COURSE && $context->contextlevel !== CONTEXT_MODULE) {
            return false;
        }
        if (($PAGE->pagelayout ?? '') === 'admin') {
            return false;
        }
        if (
            $PAGE->url instanceof \moodle_url
                && strpos($PAGE->url->get_path(), '/local/ai_course_assistant/') === 0
        ) {
            return false;
        }
        $coursecontext = $context->contextlevel === CONTEXT_MODULE
            ? $context->get_course_context()
            : $context;
        $courseid = (int) $coursecontext->instanceid;
        if ($courseid === SITEID) {
            return false;
        }
        if (!has_capability('local/ai_course_assistant:use', $coursecontext)) {
            return false;
        }
        if (!course_config_manager::is_enabled_for_course($courseid)) {
            return false;
        }
        return true;
    }

    /**
     * Cascade SOLA data deletion when a Moodle user is hard-deleted.
     *
     * Invokes the plugin's conversation manager and the Privacy API manager so
     * every table SOLA owns is cleaned up in one operation. Wrapped in a
     * try/catch so a delete-cascade error cannot block the user-deleted hook
     * chain; any failure is logged for the site admin to investigate.
     *
     * @param \core_user\hook\before_user_deleted $hook
     */
    public static function on_user_deleted(\core_user\hook\before_user_deleted $hook): void {
        try {
            $user = $hook->user;
            if (empty($user) || empty($user->id)) {
                return;
            }
            // Compute the contextlist BEFORE deleting anything.
            //
            // provider::get_contexts_for_userid() derives contexts from convs,
            // plans, reminders, feedback, survey_resp, ut_resp, audit,
            // practice_scores and sbx_rec. delete_user_data() empties the first
            // eight, so computing this afterwards returned an empty list and the
            // Privacy leg below was skipped entirely -- meaning a corrected hook
            // name alone would still not have finished the job.
            $contextids = [];
            try {
                $contextlist = \local_ai_course_assistant\privacy\provider::get_contexts_for_userid((int)$user->id);
                $contextids = $contextlist ? $contextlist->get_contextids() : [];
            } catch (\Throwable $e) {
                debugging('SOLA user_deleted: contextlist failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }

            // Primary path: the conversation manager owns message and conversation rows.
            \local_ai_course_assistant\conversation_manager::delete_user_data((int)$user->id);
            // v5.10.x: email opt-out is user-global and may exist for a user who
            // never held a SOLA course context (so the Privacy API path below,
            // gated on a non-empty contextlist, would not reach it). Purge it by
            // userid directly so a hard-deleted user leaves no opt-out row
            // containing their email behind.
            global $DB;
            try {
                $DB->delete_records('local_ai_course_assistant_email_optout', ['userid' => (int)$user->id]);
            } catch (\Throwable $e) {
                /* table absent on older installs */
            }
            // Secondary path: route through the Privacy API so every other
            // plugin table (plans, reminders, feedback, surveys, UT, profiles,
            // practice scores, ratings, audit) is cleaned up by the same code
            // that services a formal data subject request.
            // NOT \core_privacy\manager::get_contexts_for_userid() -- that is a
            // non-static instance method taking one argument, so the old static
            // two-argument call raised an Error that the catch below swallowed.
            // The plugin's own provider is also correctly scoped and cheaper
            // than a whole-site component sweep.
            if (!empty($contextids)) {
                $approved = new \core_privacy\local\request\approved_contextlist(
                    \core\user::get_user((int)$user->id) ?: (object)['id' => (int)$user->id],
                    'local_ai_course_assistant',
                    $contextids
                );
                \local_ai_course_assistant\privacy\provider::delete_data_for_user($approved);
            }
            \local_ai_course_assistant\audit_logger::log(
                'user_deleted_cascade',
                (int)$user->id,
                0,
                ['trigger' => 'core_user_deleted_hook']
            );
        } catch (\Throwable $e) {
            debugging(
                'SOLA user_deleted cascade failed: ' . $e->getMessage(),
                DEBUG_DEVELOPER,
                $e->getTrace()
            );
        }
    }

    /**
     * Internal implementation of the widget injection. Wrapped by inject_chat_widget()
     * so any throwable is caught and logged rather than breaking page rendering.
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    protected static function do_inject_chat_widget(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER, $OUTPUT, $DB;

        // Check if plugin is enabled.
        if (!get_config('local_ai_course_assistant', 'enabled')) {
            return;
        }

        // v7.5.7: support mode. A page that is not a course -- the dashboard, a
        // profile, the site home -- renders the widget against the administrator's
        // designated support course, so every downstream consumer receives a real
        // course id and needs no SITEID special case. support_mode::renders_here()
        // is the shared predicate; the CSP hook asks the same question of the same
        // method, so the two cannot drift.
        $supportmode = \local_ai_course_assistant\support_mode::renders_here($PAGE);

        // Only inject on course or module context pages. In support mode the page
        // is neither, so the context we work from is the support course's, not the
        // page's: everything below this point expects a course context and a real
        // course id, and in support mode it gets both.
        $context = $PAGE->context;
        if ($supportmode) {
            $context = \context_course::instance(
                \local_ai_course_assistant\support_mode::course_id()
            );
        } else if ($context->contextlevel !== CONTEXT_COURSE && $context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        // Skip admin layout pages (e.g. Course AI Settings, Analytics, RAG Admin).
        // The widget is for student-facing course pages, not administration.
        if (($PAGE->pagelayout ?? '') === 'admin') {
            return;
        }

        // v4.3.3: also skip every page served from this plugin, regardless of
        // pagelayout. The Course Instructor & Designer Dashboard uses the
        // 'incourse' layout (so designers keep the course nav chrome), which
        // would otherwise let the widget through. A single URL-prefix guard
        // covers it plus any future SOLA admin page that picks a non-admin
        // layout for visual reasons.
        if (
            $PAGE->url instanceof \moodle_url
                && strpos($PAGE->url->get_path(), '/local/ai_course_assistant/') === 0
        ) {
            return;
        }

        // Get the course context (may need to go up from module context).
        if ($context->contextlevel === CONTEXT_MODULE) {
            $coursecontext = $context->get_course_context();
        } else {
            $coursecontext = $context;
        }

        // Don't show on site home (course id 1).
        $courseid = $coursecontext->instanceid;
        if (!$supportmode && $courseid == SITEID) {
            return;
        }

        // Remember the last course visited for admins, so the global settings
        // page can offer a "back to last course" shortcut. Non-admins skip this
        // to avoid pointless user_preferences writes.
        //
        // Skipped in support mode: the dashboard and the profile are the pages an
        // admin passes through between courses, so recording the support course
        // here would overwrite the shortcut's value with the one course it is not
        // useful to go back to, on essentially every navigation.
        if (!$supportmode
                && (is_siteadmin() || has_capability('moodle/site:config', \context_system::instance()))) {
            $lastpref = (int) get_user_preferences('local_ai_course_assistant_last_courseid', 0);
            if ($lastpref !== (int) $courseid) {
                set_user_preference('local_ai_course_assistant_last_courseid', (int) $courseid);
            }
        }

        // Check capability. In support mode the access decision has already been
        // made by support_mode::can_use(), which checks :usesupport at system
        // context -- a learner reaching the assistant from their dashboard is by
        // definition not enrolled in the support course and holds no role in it,
        // so the per-course :use capability is the wrong question there.
        if (!$supportmode && !has_capability('local/ai_course_assistant:use', $coursecontext)) {
            return;
        }

        // Per-course SOLA enable check. Honours the site-wide
        // default_course_mode setting: new installs default to 'per_course'
        // (opt-in), upgraded installs default to 'all' (legacy behaviour).
        //
        // Support mode has its own explicit on/off switch and must not inherit
        // this one: default_course_mode='all' on an upgraded site would otherwise
        // turn support mode on for every such site without an administrator
        // choosing it.
        if (!$supportmode && !course_config_manager::is_enabled_for_course($courseid)) {
            return;
        }

        // Later logic always needs the full course record, even when learning
        // objectives are discovered from page content and the summary fallback is skipped.
        $course = get_course($courseid);

        // Hide in edit mode — widget competes with course editing controls.
        if ($PAGE->user_is_editing()) {
            return;
        }

        // Hide in excluded course categories (e.g. "Course Development").
        $hiddencats = trim((string) get_config('local_ai_course_assistant', 'hidden_categories'));
        if ($hiddencats !== '') {
            $catid = (int) $course->category;
            $catname = '';
            try {
                $cat = \core_course_category::get($catid, IGNORE_MISSING);
                $catname = $cat ? $cat->name : '';
            } catch (\Throwable $e) {
                $catname = '';
            }
            $excludes = array_map('trim', explode(',', $hiddencats));
            foreach ($excludes as $exc) {
                if ($exc !== '' && ($exc === (string) $catid || strcasecmp($exc, $catname) === 0)) {
                    return;
                }
            }
        }

        $userrole = context_builder::detect_role($courseid, $USER->id);

        // Student mode: admins can toggle into student view for demos and
        // testing. URL param ?sola_student_mode=1 enters, Ctrl+Shift+A or
        // ?sola_student_mode=0 exits. Session-scoped.
        $isadmin = has_capability('local/ai_course_assistant:manage', $coursecontext);
        // Session-scoped toggle stored in a MODE_SESSION cache, not $_SESSION.
        $uistate = \cache::make('local_ai_course_assistant', 'uistate');
        if ($isadmin) {
            $modeparam = optional_param('sola_student_mode', -1, PARAM_INT);
            if ($modeparam === 1) {
                $uistate->set('student_mode', 1);
            } else if ($modeparam === 0) {
                $uistate->delete('student_mode');
            }
        }
        $studentmode = $isadmin && (bool) $uistate->get('student_mode');

        // Quiz hide: optionally suppress widget on all quiz pages (stricter than quizLocked).
        $hideonquizforstudents = (bool)get_config('local_ai_course_assistant', 'hide_on_quiz_for_students');
        $hideonquizforstaff = (bool)get_config('local_ai_course_assistant', 'hide_on_quiz_for_staff');
        $pagetype = $PAGE->pagetype ?? '';
        $modname_early = '';
        // v7.0.6: $PAGE->cm !== null, not !empty($PAGE->cm). moodle_page serves
        // cm through __get() and defines no __isset(), so isset()/empty() on it
        // report "unset" whatever it holds -- these branches never ran. ?? is
        // unaffected, which is why $PAGE->pagetype and $PAGE->title work.
        if ($context->contextlevel === CONTEXT_MODULE && $PAGE->cm !== null) {
            $modname_early = (string)($PAGE->cm->modname ?? '');
        }
        $isquizpage = ($modname_early === 'quiz') || (strpos((string)$pagetype, 'mod-quiz-') === 0);
        if (
            $isquizpage && (
            ($hideonquizforstudents && $userrole === 'student') ||
            ($hideonquizforstaff && $userrole !== 'student')
            )
        ) {
            return;
        }

        // Get config values.
        $position = get_config('local_ai_course_assistant', 'position') ?: 'bottom-right';
        $displaymode = get_config('local_ai_course_assistant', 'display_mode') ?: 'drawer';

        // User's personally chosen avatar (falls back to site default).
        $useravatar = \get_user_preferences('local_ai_course_assistant_avatar', null);
        $avatar = $useravatar ?: (get_config('local_ai_course_assistant', 'avatar') ?: 'avatar_01');

        // Pull admin-uploaded custom avatars first so we can resolve custom:* URLs
        // and include them in the per-user picker. __DIR__ is reliable regardless
        // of whether callers have globalised $CFG in this scope.
        require_once(__DIR__ . '/../lib.php');
        $customavatars = local_ai_course_assistant_get_custom_avatars();
        $custommap = [];
        foreach ($customavatars as $ca) {
            $custommap[$ca['key']] = $ca['url'];
        }

        // Build avatar URL: custom:* maps to an uploaded file; built-ins use pix/avatars.
        if (isset($custommap[$avatar])) {
            $avatarurl = $custommap[$avatar];
        } else {
            $avatarurl = $OUTPUT->image_url("avatars/{$avatar}", 'local_ai_course_assistant')->out(false);
        }

        // Build list of all available avatars as JSON for the picker.
        $availableavatars = [];
        for ($i = 1; $i <= 10; $i++) {
            $id = 'avatar_' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $availableavatars[] = [
                'id'  => $id,
                'url' => $OUTPUT->image_url("avatars/{$id}", 'local_ai_course_assistant')->out(false),
            ];
        }
        foreach ($customavatars as $ca) {
            $availableavatars[] = [
                'id'  => $ca['key'],
                'url' => $ca['url'],
            ];
        }

        // Build SSE URL.
        $sseurl = new \moodle_url('/local/ai_course_assistant/sse.php');

        // Analytics: site admins only.
        $canviewanalytics = has_capability('moodle/site:config', \context_system::instance());
        $analyticsurl = new \moodle_url('/local/ai_course_assistant/analytics.php', ['courseid' => $courseid]);

        // Check if user can access course-level AI settings (editing teachers, managers, admins).
        $cansiteconfig = has_capability('local/ai_course_assistant:manage', $coursecontext);
        $coursesettingsurl = new \moodle_url('/local/ai_course_assistant/course_settings.php', ['courseid' => $courseid]);

        // Student mode: suppress all admin UI elements so the admin sees
        // exactly what a student sees. The role is also overridden to
        // 'student' so the system prompt matches the student experience.
        if ($studentmode) {
            $cansiteconfig = false;
            $canviewanalytics = false;
            $userrole = 'student';
        }

        // Build quiz topics from visible course sections, filtering out
        // non-content sections (enrollment, feedback, certificates, etc.).
        $modinfo = get_fast_modinfo($courseid);
        $quizsections = [];
        $excludepatterns = [
            '/\benroll/i', '/\benrol/i', '/\bregistr/i',
            '/\bcertificate/i', '/\bfinal\s*exam/i',
            '/\bfeedback\s*(survey|form)?/i', '/\bsurvey/i',
            '/\bcompletion/i', '/\bupon\s*successful/i',
            '/\bcourse\s*evaluation/i', '/\borientation/i',
            '/\bsyllabus/i', '/\bgetting\s*started/i',
        ];
        foreach ($modinfo->get_section_info_all() as $s) {
            if (!$s->visible) {
                continue;
            }
            $name = get_section_name($courseid, $s);
            if (empty($name) || $name === 'General') {
                continue;
            }
            $skip = false;
            foreach ($excludepatterns as $pattern) {
                if (preg_match($pattern, $name)) {
                    $skip = true;
                    break;
                }
            }
            if (!$skip) {
                $quizsections[] = ['name' => $name];
            }
        }

        // Build learning objectives by scanning "Unit X Learning Outcomes" pages.
        $learningobjectives = self::build_learning_objectives($courseid, $modinfo, $course);

        // Build module/activity titles from course structure.
        $moduletitles = [];
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->uservisible && !empty($cm->name)) {
                $moduletitles[] = ['name' => $cm->name];
            }
        }

        // Detect current module context (resource/activity page).
        $currentpageid = 0;
        $currentpagetitle = '';
        $modname = '';
        $pagetype = $PAGE->pagetype ?? '';
        if ($context->contextlevel === CONTEXT_MODULE && $PAGE->cm !== null) {
            $currentpageid    = (int)$PAGE->cm->id;
            $currentpagetitle = (string)($PAGE->cm->name ?? '');
            $modname          = (string)($PAGE->cm->modname ?? '');
        }

        // Per-quiz assistance level (v5.2.0). The teacher chooses, per quiz, whether
        // SOLA is full-help, coach-mode (Socratic only), or hidden. The 'default'
        // setting falls back to the legacy grade-based heuristic: graded quizzes
        // (grade > 0) hide the widget; ungraded formative quizzes get full help.
        // Quiz review pages are always allowed (review === post-attempt feedback).
        $quizlocked = false;
        $quizcoachmode = false;
        $quizcmid = 0;
        if (
            $modname === 'quiz' && $PAGE->cm !== null && (
            strpos($pagetype, 'attempt') !== false ||
            (strpos($pagetype, 'view') !== false && strpos($pagetype, 'review') === false)
            )
        ) {
            $quizcmid = (int)$PAGE->cm->id;
            $level = \local_ai_course_assistant\quiz_config_manager::get_assistance_level($quizcmid);
            if ($level === 'hidden') {
                $quizlocked = true;
            } else if ($level === 'coach') {
                $quizcoachmode = true;
            }
        }

        // v7.2.5: the server-side attempt lock, surfaced to the browser.
        //
        // The widget had no idea this existed. `$quizlocked` above is the
        // per-quiz assistance level, a different mechanism that only applies on
        // a quiz page -- so anywhere else the drawer rendered a normal, enabled
        // textarea while base_provider was going to refuse. A learner typed a
        // full question and only found out after sending it. Both sides now read
        // the same check with the same course, so the input is disabled exactly
        // when the server will refuse.
        //
        // No is_siteadmin() carve-out, deliberately. v7.2.4 moved the lock ahead
        // of the admin exemption in base_provider, so an admin with an attempt
        // open IS refused; exempting them here only means they get an enabled
        // textarea and discover it after sending -- the precise failure this
        // flag exists to remove, preserved for the people who test dev.
        $attemptlocked = false;
        if (!empty($USER->id)) {
            // v7.5.7: same site-wide fallback as the enforcing call sites, so the
            // composer is greyed on the support surface for a learner who has a
            // live attempt elsewhere. Without this the UI would invite a message
            // that the server then refuses.
            $attemptlocked = \local_ai_course_assistant\quiz_lock::is_locked_for(
                (int) $USER->id,
                \local_ai_course_assistant\support_mode::integrity_scope((int) $courseid)
            );
        }

        // Pre-rendered server-side because the string carries a [[tutorshort]]
        // brand token. Moodle's string cache hands JS the raw value, and the one
        // token-replace block in chat.js is reachable only from the greeting --
        // so a Str.get_string here would ship the literal token to every locked
        // learner. chat_open_label is the existing precedent.
        $attemptlockednotice = $attemptlocked
            ? \local_ai_course_assistant\branding::str('quizlock:blocked')
            : '';

        // Position offsets for fine-grained widget placement. ?: would treat
        // a literal 0 ("snap to corner") as falsy and silently apply the
        // default; use the explicit-default helper.
        $offsetx = self::config_int_with_default('position_offset_x', 95);
        $offsety = self::config_int_with_default('position_offset_y', 20);

        // Talking avatar availability — pedagogy default + configured driver.
        $talkingavatardriver = \local_ai_course_assistant\talking_avatar\provider_factory::make();
        $talkingavatarenabled = \local_ai_course_assistant\feature_flags::resolve('talking_avatar', $courseid)
            && $talkingavatardriver !== null
            && $talkingavatardriver->is_configured()
            // 8.4.0: not offered in Enforce mode unless the site allows it (start_avatar_session refuses too).
            && \local_ai_course_assistant\voice_safety::realtime_allowed((int) $courseid);

        // Voice mode availability (global flags only; per-course control via starter toggles).
        // 8.4.0: live voice is not offered in Enforce mode unless the site allows it; the widget then uses the
        // regular voice mode, whose answers the guidance rules can hold or block (get_realtime_token refuses too).
        $realtimeenabled = (bool)get_config('local_ai_course_assistant', 'realtime_enabled')
            && \local_ai_course_assistant\voice_safety::realtime_allowed((int) $courseid);
        // v6.2.x: gate the speaker button on whether ANY voice provider is
        // configured (a voice_providers row, or the legacy realtime/OpenAI key),
        // not the legacy key alone. tts.php resolves the actual provider through
        // the registry; the old legacy-only check hid registry-configured
        // provider TTS on sites running a non-OpenAI chat provider, silently
        // degrading the speaker to the browser SpeechSynthesis voice.
        $ttsurl = \local_ai_course_assistant\voice_registry::is_configured()
            ? (new \moodle_url('/local/ai_course_assistant/tts.php'))->out(false)
            : '';

        // Calculate course completion percentage.
        $completionpct = 0;
        $completioninfo = new \completion_info($course);
        if ($completioninfo->is_enabled()) {
            $activities = $completioninfo->get_activities();
            if (!empty($activities)) {
                $completed = 0;
                foreach ($activities as $act) {
                    $data = $completioninfo->get_data($act, $USER->id);
                    if ($data->completionstate != COMPLETION_INCOMPLETE) {
                        $completed++;
                    }
                }
                $completionpct = round(($completed / count($activities)) * 100);
            }
        }

        // Load conversation starters from config.
        // v7.0.6: pass whether this is a real activity page. Starters whose
        // prompt interpolates {page} are suppressed on the course home page,
        // where {page} would expand to the whole course name.
        $hasactivity = $PAGE->cm !== null;
        $starters = \local_ai_course_assistant\starter_manager::get_effective_starters(
            $courseid,
            !empty($ttsurl),
            $realtimeenabled,
            $hasactivity
        );

        // v7.5.7: in support mode, keep only starters that a support turn can
        // actually service. Everything that is not a plain prompt goes through an
        // endpoint still gated on the per-course capability -- quiz through
        // generate_quiz, voice and pronunciation through get_realtime_token and
        // score_speech -- so offering them renders a chip that always errors.
        // 'focus-next' and 'study-plan' are plain prompts but are about course
        // progress, which does not exist here, so they go too.
        //
        // $hasstarterdata is computed from this filtered list further down, and
        // that matters: the template renders a hardcoded fallback set INCLUDING
        // the quiz chip when it is false, so filtering to empty would put the
        // chip straight back.
        if ($supportmode) {
            $starters = \local_ai_course_assistant\support_mode::filter_starters($starters);
        }

        // v5.7.0 / Feature C — personalize the focus-next starter chip with the
        // learner's weakest objective when the mastery-aware starter flag is on.
        // Only the display name changes; the chip's prompt and behavior are
        // unchanged. starter_label() returns kind 'generic' whenever mastery is
        // off or there is no weak objective, so this is self-gating.
        //
        // v7.5.0: the chip is flagged 'personalized' so the client-side
        // re-localization pass leaves it alone. Until then focus-next was kept
        // out of STARTER_LABELS for exactly that reason, which meant the chip
        // was the one starter that never followed a language switch.
        if (\local_ai_course_assistant\feature_flags::resolve('mastery_starter', $courseid)) {
            $starterlabel = \local_ai_course_assistant\next_best_action::starter_label($USER->id, $courseid);
            if ($starterlabel['kind'] === 'weak' && $starterlabel['label'] !== '') {
                foreach ($starters as &$starter) {
                    if (($starter['key'] ?? '') === 'focus-next') {
                        $starter['name'] = $starterlabel['label'];
                        $starter['personalized'] = true;
                        break;
                    }
                }
                unset($starter);
            }
        }

        // Starter icon color (CSS custom property).
        $startericoncolor = get_config('local_ai_course_assistant', 'starter_icon_color') ?: '#023e8a';

        // Whether user has dismissed the intro overlay.
        $introdismissed = (bool)\get_user_preferences('local_ai_course_assistant_intro_dismissed', false);

        // Default TTS voice.
        $defaultvoice = get_config('local_ai_course_assistant', 'realtime_voice') ?: 'marin';

        // Context level name for debug panel.
        $contextlevelname = $context->contextlevel === CONTEXT_MODULE ? 'Module' : 'Course';

        // Server page context for debug panel and page grounding.
        $serverpageurl = $PAGE->url ? $PAGE->url->out(false) : '';
        $serverpagetitle = $PAGE->title ?? '';
        $serverpageheading = $PAGE->heading ?? '';

        // The composer's LLM provider and model pickers: only while the chat_show_model_picker setting is on, and
        // then only for holders of the manage capability (8.4.0: hidden by default). Hidden, the page carries no
        // picker markup and no provider or model list, and sse.php ignores a provider or model in the request
        // (model_picker::request_override()).
        $showmodelpicker = $cansiteconfig && \local_ai_course_assistant\model_picker::enabled();
        $llmoptions = $showmodelpicker ? \local_ai_course_assistant\model_picker::options() : [];

        // Whether admin-configured starters exist (controls fallback defaults in template).
        //
        // v7.5.7: forced true in support mode. The template's {{^hasstarterdata}}
        // branch renders a hardcoded default set that includes the practice-quiz
        // chip, and the support filter above can legitimately empty $starters --
        // most built-ins are either non-prompt types or conditional on an activity
        // page, and support mode has neither. Leaving this to !empty() would put
        // the quiz chip back through the fallback, which is the exact thing the
        // filter exists to remove. No chips is the correct support-mode outcome.
        $hasstarterdata = $supportmode ? true : !empty($starters);

        // v5.9.0 — Learning path map + next-course nudge. pathenabled gates the
        // header button and the lazy-loaded panel; the nudge fields drive the
        // dismissible in-drawer banner. Current-course readiness only (cheap);
        // the full multi-course model loads via the get_learning_path WS when the
        // panel opens. \Throwable-guarded so any program-data issue degrades to
        // no button / no banner.
        $pathenabled = false;
        $pathnudgeready = false;
        $pathnudgename = '';
        try {
            $learningpath = new \local_ai_course_assistant\program\learning_path();
            $pathenabled = $learningpath->is_enabled_for_course($courseid);
            if ($pathenabled) {
                $readiness = $learningpath->readiness((int) $USER->id, $courseid);
                if (!empty($readiness['ready']) && !empty($readiness['next_course'])) {
                    $pathnudgeready = true;
                    $pathnudgename = (string) $readiness['next_course']['name'];
                }
            }
        } catch (\Throwable $e) {
            $pathenabled = false;
        }

        // Avatar animation gate: per-course override (for A/B measurement) falls
        // back to the site setting; missing config means enabled.
        $avataranim = get_config('local_ai_course_assistant', 'avatar_animation_course_' . $courseid);
        if ($avataranim === false || $avataranim === '') {
            $avataranim = get_config('local_ai_course_assistant', 'avatar_animation_enabled');
        }
        $avataranim = ($avataranim === false || $avataranim === '') ? 1 : (int)(bool)$avataranim;

        // Footer "explore courses" link + customizable feedback text. Since 8.4.1
        // the link ships empty (hidden) on every site; an admin sets both pieces
        // to show it. Saylor's own sites carry their link as a saved value.
        $footercoursestext = trim((string) get_config('local_ai_course_assistant', 'footer_courses_text'));
        $footercoursesurl = trim((string) get_config('local_ai_course_assistant', 'footer_courses_url'));
        // Hide the link if either piece is missing.
        if ($footercoursesurl === '') {
            $footercoursestext = '';
        }
        // Feedback label defaults to empty, so the translated "Send feedback"
        // label applies; an admin value overrides it. The panel intro ships with
        // a default (false = never saved); '' means an admin cleared it.
        $feedbacklabel = trim((string) get_config('local_ai_course_assistant', 'feedback_link_label'));
        $introcfg = get_config('local_ai_course_assistant', 'feedback_panel_intro');
        $feedbackpanelintro = $introcfg === false
            ? 'Your feedback helps us improve the assistant and goes to your site administrators.'
            : trim((string) $introcfg);

        // v7.5.7: in support mode, suppress every drawer feature whose endpoint
        // still requires the per-course :use capability. The learner is not
        // enrolled in the support course, so each of these is an affordance that
        // renders and then fails when used. The active-learners indicator is the
        // one that matters most: chat.js starts a 60-second poll whenever its
        // element is present, so leaving it on would throw a login exception every
        // minute for every open dashboard tab.
        //
        // Deliberately a suppression list rather than widening the capability:
        // these features are about course material, and there is none here.
        // Render template.
        $templatedata = [
            'avataranim'         => $avataranim,
            'pathenabled'        => $pathenabled,
            'pathnudgeready'     => $pathnudgeready,
            'pathnudgename'      => $pathnudgename,
            'courseid'           => $courseid,
            'sesskey'            => sesskey(),
            'avatarurl'          => $avatarurl,
            'availableavatars'   => json_encode($availableavatars),
            'positionclass'      => $position,
            'userrole'           => $userrole,
            'sseurl'             => $sseurl->out(false),
            'canviewanalytics'   => $canviewanalytics,
            'analyticsurl'       => $analyticsurl->out(false),
            'cansiteconfig'      => $cansiteconfig,
            'coursesettingsurl'  => $coursesettingsurl->out(false),
            'quiztopics'         => json_encode($quizsections),
            'learningobjectives' => json_encode($learningobjectives),
            'moduletitles'       => json_encode($moduletitles),
            'offsetx'            => $offsetx,
            'offsety'            => $offsety,
            'userid'             => $USER->id,
            'firstname'          => $USER->firstname,
            'currentpageid'      => $currentpageid,
            'currentpagetitle'   => $currentpagetitle,
            'modname'            => $modname,
            'pagetype'           => $pagetype,
            'quizlocked'         => $quizlocked,
            'attemptlocked'      => $attemptlocked,
            'attemptlockednotice' => $attemptlockednotice,
            'quizcoachmode'      => $quizcoachmode,
            'quizcmid'           => $quizcmid,
            'realtimeenabled'         => $realtimeenabled,
            // 8.3.1: the silence limit of the regular and OpenAI/xAI voice modes (Gemini Live gets its own from the token)
            // and the words for the Resume prompt shown when a voice mode stops listening.
            'voiceidleseconds'        => \local_ai_course_assistant\voice\voice_idle::seconds(),
            'voiceidlestopped'        => get_string('voice:idle_stopped', 'local_ai_course_assistant'),
            'voiceresume'             => get_string('voice:resume', 'local_ai_course_assistant'),
            'voiceresumearia'         => get_string('voice:resume_aria', 'local_ai_course_assistant'),
            'ellpronunciationenabled' => $realtimeenabled,
            'talkingavatarenabled'    => $talkingavatarenabled,
            'ttsurl'             => $ttsurl,
            'avatarcolor'        => get_config('local_ai_course_assistant', 'avatar_color') ?: '#152233',
            'avatarfill'         => get_config('local_ai_course_assistant', 'avatar_fill') ?: '#ffffff',
            'displaymode'        => $displaymode,
            'drawermode'         => ($displaymode === 'drawer'),
            'autoopen'           => self::should_autoopen($supportmode, (int) $courseid),
            'tourpending'        => self::is_usertour_pending(),
            'studentmode'        => $studentmode,
            'displayname'        => branding::display_name(),
            'institution'        => branding::institution_name(),
            'institutionshort'   => branding::institution_short_name(),
            'practicescoring'    => (bool)get_config('local_ai_course_assistant', 'practice_scoring_enabled'),
            'shortname_label'    => branding::short_name(),
            // Pre-resolved brand label for the open button (the only brand-bearing
            // string the mustache renders directly via {{#str}}).
            'chat_open_label'    => branding::str('chat:open'),
            // Help-panel strings pre-rendered server-side because each carries
            // the brand name -- either as a {$a} placeholder filled with the
            // configured short/display name, or (data_download) as a
            // [[tutorshort]] token -- which the mustache {{#str}} helper cannot
            // resolve. chat_open_label above is the precedent. intro,
            // plans_body and data_download contain <strong> markup and are
            // triple-stached in the template, so their $a values are escaped
            // here; the rest render through escaped {{ }} tags.
            'help_title'         => get_string('help:title',
                'local_ai_course_assistant', branding::short_name()),
            'help_intro'         => get_string('help:intro',
                'local_ai_course_assistant',
                '<strong>' . s(branding::display_name()) . '</strong>'),
            'help_start_body'    => get_string('help:start_body',
                'local_ai_course_assistant', branding::short_name()),
            'help_plans_body'    => get_string('help:plans_body',
                'local_ai_course_assistant', s(branding::short_name())),
            'help_languages_body' => get_string('help:languages_body',
                'local_ai_course_assistant', branding::short_name()),
            'help_data_download' => branding::str('help:data_download'),
            // Brand token map for the browser: lets JS resolve [[tutorshort]] etc.
            // in strings fetched at runtime via the Moodle string API (e.g. the
            // personalized greeting). Consumed in chat.js init.
            'brandtokens_json'   => branding::token_map_json(),
            'welcomemessage'     => get_config('local_ai_course_assistant', 'welcome_message') ?: '',
            'chatgreeting'       => get_config('local_ai_course_assistant', 'chat_greeting') ?: '',
            'coursename'         => $course->fullname,
            'emailreminders'     => (bool)get_config('local_ai_course_assistant', 'reminders_email_enabled'),
            'whatsappreminders'  => (bool)get_config('local_ai_course_assistant', 'reminders_whatsapp_enabled'),
            'useremail'          => $USER->email,
            'userphone'          => $USER->phone1 ?: '',
            'usertestingenabled'  => self::is_usertesting_enabled($courseid),
            'usertestingexternalurl' => get_config('local_ai_course_assistant', 'usertesting_external_url') ?: '',
            // Footer links (v6.8.5): customizable "explore courses" link + feedback
            // label/intro. A config value of false means the setting has never been
            // saved, so the shipped default applies; an empty string means an admin
            // deliberately cleared it (hide the courses link).
            'showfootercourses'  => $footercoursestext !== '',
            'footercoursestext'  => $footercoursestext,
            'footercoursesurl'   => $footercoursesurl,
            'feedbacklabelcustom' => $feedbacklabel !== '',
            'feedbacklabel'      => $feedbacklabel,
            'feedbackpanelintro' => $feedbackpanelintro,
            'surveyenabled'      => get_config('local_ai_course_assistant', 'survey_enabled') !== '0' ? '1' : '0',
            'surveytrigger'      => self::config_int_with_default('survey_trigger_messages', 10),
            'completionpct'      => $completionpct,
            'contextdebugvisible' => $cansiteconfig,
            'quizenabled'        => true,
            'starters'           => $starters,
            'startersjson'       => json_encode($starters),
            'startericoncolor'   => $startericoncolor,
            'introdismissed'     => $introdismissed,
            'defaultvoice'       => $defaultvoice,
            'contextlevelname'   => $contextlevelname,
            'serverpageurl'      => $serverpageurl,
            'serverpagetitle'    => $serverpagetitle,
            'serverpageheading'  => $serverpageheading,
            'llmoptionsjson'     => json_encode($llmoptions),
            'showmodelpicker'    => $showmodelpicker,
            'hasstarterdata'     => $hasstarterdata,
            'voicetabenabled'    => self::is_voice_tab_enabled($courseid),
            'voiceenabled'       => \local_ai_course_assistant\voice_registry::any_voice_enabled(),
            // v6.9.7: active-learners indicator, off by default. Gating the
            // markup here means the 60-second poll never starts on a site that
            // has not opted in — chat.js only builds the poller if the element
            // is present.
            'activelearnersenabled' => (bool) get_config(
                'local_ai_course_assistant', 'active_learners_enabled'),
            // Mastery feature: both flags gated on master switch so the chip
            // never renders when mastery tracking is off for the course.
            'masteryenabled'     => \local_ai_course_assistant\objective_manager::is_enabled_for_course($courseid),
            'masterychipenabled' => \local_ai_course_assistant\objective_manager::is_enabled_for_course($courseid)
                && \local_ai_course_assistant\objective_manager::is_chip_enabled_for_course($courseid),
            'masterydashboardenabled' => \local_ai_course_assistant\objective_manager::is_dashboard_enabled_for_course($courseid),
            // v4.0 / M3 — soft opt-in prompt for the weekly mastery digest.
            // Only offered to learners on a mastery-enabled course who have
            // never been asked yet (preference is unset) AND who have at
            // least one objective on the course (so a digest would have
            // content to send). 'unset' means show the prompt; 'opted_in'
            // and 'declined' both mean hide it.
            'digestoptinstate'   => self::digest_optin_state($courseid),
            'showdigestoptin'    => self::digest_optin_state($courseid) === 'unset',
            'flashcardsenabled'  => \local_ai_course_assistant\flashcard_manager::is_enabled_for_course($courseid),
            'flashcardsurl'      => (new \moodle_url(
                '/local/ai_course_assistant/flashcards.php',
                ['courseid' => $courseid]
            ))->out(false),
            'workedexamplesenabled' => \local_ai_course_assistant\feature_flags::resolve('worked_examples', $courseid),
            'consentgiven'       => (bool) get_user_preferences('aica_sola_consent_given', 0),
            'privacynoticeurl'   => (new \moodle_url('/local/ai_course_assistant/privacy.php'))->out(false),
            // Pre-substituted consent banner strings. Mustache cannot pass an
            // object through {{#str}}, so we format in PHP and let the
            // template consume the final text via {{consent_*}}.
            // v5.1.1: lang string is `{$a->product}`, an object property
            // substitution. The previous bare-string $a left the placeholder
            // literal and the consent banner showed `{$a->product}` instead
            // of "SOLA". Fixed by passing the same object shape consent_body
            // already uses below.
            'consent_heading'    => get_string(
                'chat:consent_heading',
                'local_ai_course_assistant',
                (object)['product' => \local_ai_course_assistant\branding::short_name()]
            ),
            'consent_body'       => get_string(
                'chat:consent_body',
                'local_ai_course_assistant',
                (object)[
                    'product'     => \local_ai_course_assistant\branding::short_name(),
                    'institution' => \local_ai_course_assistant\branding::institution_name(),
                ]
            ),
            'consent_accept'     => get_string(
                'chat:consent_accept',
                'local_ai_course_assistant',
                \local_ai_course_assistant\branding::short_name()
            ),
            'englishlock'        => (bool)get_config('local_ai_course_assistant', 'english_lock_course_' . $courseid),
        ];

        // 8.5.0 (#383): the per-chat pause of saved personalization. Shown only when the site setting is on and at
        // least one of goals, memory notes or the learning profile is on. The paused state comes from the chat's own
        // row (never created here), so a reload shows what the server enforces.
        if (\local_ai_course_assistant\personalization_pause::available()) {
            $templatedata['personalizationcontrol'] = true;
            $templatedata['personalizationpaused'] = \local_ai_course_assistant\personalization_pause::is_paused(
                (int) $USER->id,
                (int) $courseid
            );
            $templatedata['personalizationmanageurl'] =
                \local_ai_course_assistant\personalization_pause::manage_url((int) $courseid);
            $templatedata['personalizationtogglefailed'] =
                get_string('personalization:toggle_failed', 'local_ai_course_assistant');
        }

        // 8.7.0 (#384): images in chat. Nothing renders unless the site and this course allow it, and never on a quiz
        // page or while the quiz lock applies. sse.php checks all of it again and refuses on its own.
        $imageinputdata = \local_ai_course_assistant\image_input::widget_data(
            (int) $courseid,
            $isquizpage,
            $attemptlocked || $quizlocked,
            (int) ($USER->id ?? 0)
        );
        if ($imageinputdata !== null) {
            $templatedata = array_merge($templatedata, $imageinputdata);
        }

        // CDN mode: serve JS/CSS from external CDN instead of Moodle's AMD loader.
        $cdnurl = get_config('local_ai_course_assistant', 'cdn_url');
        if (!empty($cdnurl)) {
            $cdnversion = get_config('local_ai_course_assistant', 'cdn_version') ?: '';
            $qs = $cdnversion ? '?v=' . urlencode($cdnversion) : '';
            $templatedata['use_cdn'] = true;
            $templatedata['cdn_js_url'] = rtrim($cdnurl, '/') . '/sola.min.js' . $qs;
            $templatedata['cdn_css_url'] = rtrim($cdnurl, '/') . '/sola.min.css' . $qs;
            // JSON_HEX_TAG escapes < and > so a translated string containing
            // "</script>" cannot break out of the inline script tag in the
            // template ({{{i18n_json}}} is intentionally unescaped).
            $templatedata['i18n_json'] = json_encode(self::get_js_strings(), JSON_HEX_TAG);
        }

        // v7.5.7: one pass, immediately before rendering, that forces off every
        // drawer feature whose endpoint is still gated on the per-course
        // capability. Deliberately NOT written as `!$supportmode &&` at each
        // flag's own line: that was the first implementation, and a review found
        // seven flags that had been missed that way -- the reminder toggles, the
        // mastery chip and dashboard, the survey, user testing and the talking
        // avatar. A miss is invisible in review, because the flag simply keeps
        // its course-mode value, so keeping the list in one place is the control.
        if ($supportmode) {
            $templatedata = \local_ai_course_assistant\support_mode::suppress_course_features($templatedata);
        }

        $html = $OUTPUT->render_from_template('local_ai_course_assistant/chat_widget', $templatedata);

        // Load JS: CDN mode uses <script> tags in the template; local mode uses AMD loader.
        if (empty($cdnurl)) {
            $PAGE->requires->js_call_amd('local_ai_course_assistant/chat', 'init');
        }

        // v7.2.0 (CONTRIB-10574 #201): behaviour that used to sit in inline
        // <script> blocks inside chat_widget.mustache.
        //
        // These sit OUTSIDE the CDN branch on purpose. The consent banner is not
        // CDN-gated -- it renders under {{^consentgiven}} in either delivery mode,
        // with the Accept button shipping disabled -- and the CDN bundle contains
        // neither module and only calls chat.init(). Requesting these only in
        // local mode would leave the Accept button permanently disabled on a
        // CDN-delivered site, locking the learner out of the assistant entirely.
        // The code this replaced was a plain inline <script> using
        // require(['core/ajax']), which works on any Moodle page regardless of
        // how the widget itself is delivered; js_call_amd has the same reach.
        //
        // consent_gate looks for .aica-consent-banner and returns when it is
        // absent, so it is safe unconditionally. student_mode is gated, because
        // it binds a global keydown listener and has no markup to look for: the
        // template only emitted it inside {{#studentmode}}, so requesting it
        // unconditionally would bind Ctrl+Shift+A for every learner.
        $PAGE->requires->js_call_amd('local_ai_course_assistant/consent_gate', 'init');
        if ($studentmode) {
            $PAGE->requires->js_call_amd('local_ai_course_assistant/student_mode', 'init');
        }

        $hook->add_html($html);
    }

    /**
     * Scan the course for "Unit X Learning Outcomes" pages and build the
     * learning-objectives list handed to the widget template.
     *
     * Supports two Saylor formats:
     * 1. GENERICO tags: {GENERICO:type="unit_learning_objectives",unit_objectives="[1]..."}
     * 2. HTML bullet lists: "Upon successful completion..." followed by <li> items
     *
     * @param int $courseid
     * @param \course_modinfo $modinfo Pre-built modinfo for this course.
     * @param \stdClass $course Course record; its summary is the fallback source.
     * @return array<int, array{name: string}>
     */
    private static function build_learning_objectives(
        int $courseid,
        \course_modinfo $modinfo,
        \stdClass $course
    ): array {
        global $DB;

        $learningobjectives = [];

        // Pass 1: pick the candidate modules. Pass 2 below reads their page
        // rows in ONE query — this used to be a get_record() per candidate,
        // i.e. a query per "Unit N Learning Outcomes" page on every course
        // page view, growing with the size of the course.
        $candidates = [];
        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->uservisible || empty($cm->name)) {
                continue;
            }
            $lower = strtolower($cm->name);
            if (
                strpos($lower, 'learning outcome') === false
                && strpos($lower, 'learning objective') === false
            ) {
                continue;
            }
            if ($cm->modname !== 'page') {
                continue;
            }
            $candidates[] = $cm;
        }

        $pagerows = [];
        if (!empty($candidates)) {
            $instanceids = [];
            foreach ($candidates as $cm) {
                $instanceids[(int) $cm->instance] = true;
            }
            try {
                [$insql, $inparams] = $DB->get_in_or_equal(
                    array_keys($instanceids),
                    SQL_PARAMS_NAMED,
                    'pg'
                );
                $inparams['courseid'] = $courseid;
                $pagerows = $DB->get_records_select(
                    'page',
                    "id {$insql} AND course = :courseid",
                    $inparams
                );
            } catch (\Throwable $e) {
                // Same posture as the per-page lookup this replaced: an
                // unreadable page contributes no objectives, it does not
                // break the widget.
                $pagerows = [];
            }
        }

        foreach ($candidates as $cm) {
            try {
                $page = $pagerows[(int) $cm->instance] ?? null;
                if (!$page || empty($page->content)) {
                    continue;
                }
                $content = $page->content;
                // Extract unit label from page name (e.g. "Unit 3 Learning Outcomes" -> "Unit 3").
                $unitlabel = '';
                if (preg_match('/^(Unit\s+\d+)/i', $cm->name, $um)) {
                    $unitlabel = $um[1] . ': ';
                }
                // Format 1: GENERICO tag with numbered objectives.
                if (preg_match('/unit_objectives="([^"]+)"/', $content, $gm)) {
                    $raw = $gm[1];
                    // Split on [N] markers.
                    $parts = preg_split('/\[\d+\]\s*/', $raw, -1, PREG_SPLIT_NO_EMPTY);
                    foreach ($parts as $part) {
                        $obj = trim(strip_tags($part), " ;\t\n\r\0\x0B");
                        if (strlen($obj) > 10) {
                            $learningobjectives[] = ['name' => $unitlabel . $obj];
                        }
                    }
                    continue;
                }
                // Format 2: HTML list items.
                if (preg_match_all('/<li[^>]*>(.*?)<\/li>/si', $content, $lm)) {
                    foreach ($lm[1] as $li) {
                        $obj = trim(strip_tags($li), " ;\t\n\r\0\x0B.");
                        if (strlen($obj) > 10) {
                            $learningobjectives[] = ['name' => $unitlabel . $obj];
                        }
                    }
                    continue;
                }
                // Format 3: Plain text bullet/numbered lines (fallback).
                $plaintext = strip_tags($content);
                foreach (preg_split('/[\r\n]+/', $plaintext) as $line) {
                    $line = trim(ltrim(trim($line), '-•*0123456789.)'));
                    if (strlen($line) > 10 && stripos($line, 'upon successful') === false) {
                        $learningobjectives[] = ['name' => $unitlabel . $line];
                    }
                }
            } catch (\Throwable $e) {
                // Skip pages that can't be read.
            }
        }
        // Fallback: if no learning outcome pages found, parse course summary.
        if (empty($learningobjectives)) {
            if (!empty($course->summary)) {
                $plaintext = strip_tags($course->summary);
                foreach (preg_split('/[\r\n]+/', $plaintext) as $line) {
                    $line = trim(ltrim(trim($line), '-•*0123456789.)'));
                    if (strlen($line) > 10) {
                        $learningobjectives[] = ['name' => $line];
                    }
                }
            }
        }

        return $learningobjectives;
    }

    /**
     * Get all i18n string keys used by JS at runtime (for CDN mode pre-loading).
     *
     * These are the strings fetched via Str.get_string() / Str.get_strings()
     * in the AMD modules. Template-level {{#str}} strings are resolved
     * server-side by Moodle and do not need to be included here.
     *
     * KEEP THIS LIST COMPLETE. In CDN mode the core/str shim resolves only
     * from this map and falls back to echoing the key itself, so a key missing
     * here is shown to the learner as a raw string id — which is exactly how
     * 'active_learners:line_global' reached learners on learn.saylor.org. The
     * gap is invisible on AMD-mode installs, where Moodle's real string API
     * serves any key on demand. cdn/rollup.config.mjs asserts this list covers
     * every literal key used in amd/src and fails the CDN deploy otherwise.
     *
     * Keys built at runtime cannot be caught by that check and must be listed
     * by hand; they are grouped under "dynamic" below.
     *
     * @return array Associative array of string key => translated value.
     */
    private static function get_js_strings(): array {
        $keys = [
            // chat.js strings.
            'chat:greeting',
            'chat:error',
            'chat:error_auth',
            'chat:error_ratelimit',
            'chat:error_unavailable',
            'chat:clear_confirm',
            'chat:copied',
            'chat:copy_failed',
            'chat:mic_error',
            'chat:mic_unsupported',
            'chat:quiz_error',
            'chat:quiz_locked',
            'chat:topic_picker_title',
            'chat:topic_picker_title_explain',
            'chat:topic_start',
            // Flashcard starter feedback (chat.js ~2201-2224). These are
            // requested by the browser bundle, so they must be preloaded
            // here or the CDN build's dependency-check fails.
            'flashcards:starter_saved',
            'flashcards:starter_open_review',
            'flashcards:starter_failed',
            'flashcards:starter_error',
            // quiz.js strings.
            'chat:quiz_setup_title',
            'chat:quiz_questions',
            'chat:quiz_topic',
            'chat:quiz_topic_guided',
            'chat:quiz_topic_default',
            'chat:quiz_topic_custom',
            'chat:quiz_custom_placeholder',
            'chat:quiz_start',
            'chat:quiz_cancel',
            'chat:quiz_topic_objectives',
            'chat:quiz_topic_modules',
            'chat:quiz_subtopic_select',
            'chat:quiz_correct',
            'chat:quiz_wrong',
            'chat:quiz_next',
            'chat:quiz_finish',
            'chat:quiz_score',
            'chat:quiz_review_heading',
            'chat:quiz_retake',
            'chat:quiz_your_answer',
            'chat:quiz_correct_answer',
            'chat:quiz_exit',
            'chat:quiz_score_great',
            'chat:quiz_score_good',
            'chat:quiz_score_practice',
            'chat:quiz_topic_adaptive',
            // 8.4.1: learner text moved out of chat.js, voice.js, quiz.js and audio_player.js literals.
            'chat:voice_err_record_unsupported',
            'chat:voice_err_transcribe_failed',
            'chat:voice_err_transcribe_unavailable',
            'chat:voice_err_recognition_unsupported',
            'chat:voice_err_mic_denied_settings',
            'chat:voice_err_recognition',
            'chat:voice_err_recognition_start',
            'chat:voice_err_playback_unavailable',
            'chat:voice_err_mic_denied_chat',
            'chat:voice_err_mic_blocked',
            'chat:voice_err_mic_missing',
            'chat:voice_err_mic_busy',
            'chat:voice_err_mic_unavailable',
            'chat:voice_err_start_failed',
            'chat:voice_err_connection_failed',
            'chat:voice_err_mode_failed',
            'chat:voice_live_fallback',
            'chat:voice_err_speech_input',
            'chat:voice_err_wait_response',
            'chat:voice_err_not_enabled',
            'chat:voice_err_secure_context',
            'chat:voice_err_pron_not_enabled',
            'chat:voice_err_pron_secure_context',
            'chat:voicepanel_open_page',
            'chat:voicepanel_open_generic',
            'chat:voicepanel_start_page',
            'chat:voicepanel_start_generic',
            'chat:voicepanel_status_ready',
            'chat:voicepanel_status_starting',
            'chat:voicepanel_status_live',
            'chat:voicepanel_status_https',
            'chat:history_refresh_failed',
            'chat:language_set',
            'chat:language_locked',
            'chat:survey_already_done',
            'chat:usertesting_none',
            'chat:usertesting_done',
            'chat:usertesting_load_failed',
            'chat:avatar_save_failed',
            'chat:error_stream_cap',
            'chat:error_stream_connection',
            'chat:audio_play',
            'chat:audio_pause',
            'chat:quiz_difficulty',
            'chat:quiz_difficulty_easy',
            'chat:quiz_difficulty_medium',
            'chat:quiz_difficulty_hard',
            'chat:quiz_progress',
            // Mastery chips and popover (chat.js).
            'mastery:ask_about',
            'mastery:ask_template',
            'mastery:chip_label',
            'mastery:popover_empty',
            'mastery:status_learning',
            'mastery:status_mastered',
            'mastery:status_not_started',
            // Next-best-action panel (chat.js).
            'next_best_action:empty_state',
            'next_best_action:header',
            // Dynamic: keys assembled at runtime, so the static build check
            // cannot see them. active_learners picks course vs global copy from
            // the server's reported scope; learner_digest picks its confirmation
            // from the learner's opt-in choice.
            'active_learners:line',
            'active_learners:line_global',
            'learner_digest:optin_thanks',
            'learner_digest:optin_declined',
        ];

        $strings = [];
        foreach ($keys as $key) {
            // Resolve brand tokens so the CDN-bundled i18n map carries final
            // names. (In non-CDN mode these strings are fetched via the Moodle
            // string API and brand-resolved in JS via the token map instead.)
            $strings[$key] = branding::apply(get_string($key, 'local_ai_course_assistant'));
        }
        return $strings;
    }

    /**
     * Check if the voice tab is enabled for a given course.
     *
     * Per-course override takes precedence over the global setting.
     * Values: '' (not set) = inherit global, '1' = force on, '0' = force off.
     *
     * @param int $courseid
     * @return bool
     */
    private static function is_voice_tab_enabled(int $courseid): bool {
        $per_course = get_config('local_ai_course_assistant', 'sola_voicetab_course_' . $courseid);
        if ($per_course === '1') {
            return true;
        }
        if ($per_course === '0') {
            return false;
        }
        // Inherit global setting.
        return (bool) get_config('local_ai_course_assistant', 'voice_tab_enabled');
    }

    /**
     * Check if user testing is enabled for a given course.
     *
     * Per-course override takes precedence over the global setting.
     * Values: '' (not set) = inherit global, '1' = force on, '0' = force off.
     *
     * @param int $courseid
     * @return bool
     */
    private static function is_usertesting_enabled(int $courseid): bool {
        $per_course = get_config('local_ai_course_assistant', 'sola_usertesting_course_' . $courseid);
        if ($per_course === '1') {
            return true;
        }
        if ($per_course === '0') {
            return false;
        }
        // Inherit global setting.
        return (bool) get_config('local_ai_course_assistant', 'usertesting_enabled');
    }

    /**
     * Whether the drawer should auto-open on this page.
     *
     * Never outside a course. Support mode renders the widget on the dashboard,
     * profiles and the site home against the support course, so without this the
     * support course's auto-open (or the global one) opened the assistant over
     * pages the learner came to for something else, and the per-course
     * "already opened" key meant it happened once for every browser.
     *
     * @param bool $supportmode true when the page is not a course page
     * @param int $courseid the course the widget is rendering for
     * @return bool
     */
    public static function should_autoopen(bool $supportmode, int $courseid): bool {
        if ($supportmode) {
            return false;
        }
        return self::is_autoopen_for_course($courseid);
    }

    /**
     * Check if auto-open (drawer opens on first course visit) is enabled for a given course.
     *
     * Per-course override takes precedence over the global setting.
     * Values: '' (not set) = inherit global, '1' = force on, '0' = force off.
     *
     * @param int $courseid
     * @return bool
     */
    private static function is_autoopen_for_course(int $courseid): bool {
        $per_course = get_config('local_ai_course_assistant', 'sola_autoopen_course_' . $courseid);
        if ($per_course === '1') {
            return true;
        }
        if ($per_course === '0') {
            return false;
        }
        return (bool) get_config('local_ai_course_assistant', 'auto_open');
    }

    /**
     * Whether a Moodle user tour will actually run for this user on this page.
     *
     * Auto-open and a user tour both claim the screen on a first visit, and the
     * drawer wins: it renders over the tour's popover, so the learner sees
     * neither properly. Saylor hit this on a course carrying a tour left over
     * from the assistant that SOLA replaced.
     *
     * This deliberately mirrors the predicate core uses for its own bootstrap
     * (\tool_usertours\helper): a tour must be enabled, match the page and all
     * its filters, and not already have been completed by this user. Asking
     * only "does a tour match this URL" would defer for learners who finished
     * the tour long ago and would never see one.
     *
     * @return bool True when a tour is pending, so auto-open should wait for it.
     */
    private static function is_usertour_pending(): bool {
        if (!class_exists('\tool_usertours\manager')) {
            // The tool is optional and can be uninstalled.
            return false;
        }
        try {
            foreach (\tool_usertours\manager::get_current_tours() as $tour) {
                if ($tour->should_show_for_user()) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // A tour lookup must never be able to break the widget. Falling
            // back to "no tour" keeps the previous behaviour rather than
            // suppressing auto-open on an unrelated error.
            return false;
        }
        return false;
    }

    /**
     * v4.0 / M3 — Tri-state for the weekly digest opt-in soft prompt.
     *
     * Returns:
     *   'opted_in' — preference is '1', no prompt shown.
     *   'declined' — preference is '0', no prompt shown.
     *   'unset'    — preference unset AND mastery is on AND at least one
     *                objective exists on the course, prompt should render.
     *   ''         — no offer for any other reason (mastery off, no objectives).
     *
     * @param int $courseid
     * @return string
     */
    private static function digest_optin_state(int $courseid): string {
        if (!\local_ai_course_assistant\objective_manager::is_enabled_for_course($courseid)) {
            return '';
        }
        if (empty(\local_ai_course_assistant\objective_manager::list_for_course($courseid))) {
            return '';
        }
        $pref = get_user_preferences('local_ai_course_assistant_digest_optin_' . $courseid, null);
        if ($pref === '1') {
            return 'opted_in';
        }
        if ($pref === '0') {
            return 'declined';
        }
        return 'unset';
    }
}
