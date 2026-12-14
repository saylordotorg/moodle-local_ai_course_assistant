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
 * Main chat controller for AI tutor chat.
 *
 * @module     local_ai_course_assistant/chat
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'local_ai_course_assistant/ui',
    'local_ai_course_assistant/sse_client',
    'local_ai_course_assistant/repository',
    'local_ai_course_assistant/speech',
    'local_ai_course_assistant/realtime',
    'local_ai_course_assistant/voice',
    'local_ai_course_assistant/i18n_strings',
    'local_ai_course_assistant/path_map',
    'core/str',
    'local_ai_course_assistant/gemini_live',
    'local_ai_course_assistant/voice_safety',
    'local_ai_course_assistant/image_input',
], function(UI, SSE, Repo, Speech, Realtime, Voice, I18nStrings, PathMap, Str, GeminiLive, VoiceSafety, ImageInput) {

    /**
     * The live voice session, whichever engine runs it: OpenAI/xAI Realtime or Gemini Live (8.2.0).
     * Both modules have the same public API; get_realtime_token's provider decides which connects.
     */
    const Live = {
        isConnected: function() {
            return Realtime.isConnected() || GeminiLive.isConnected();
        },
        disconnect: function() {
            if (Realtime.isConnected()) {
                Realtime.disconnect();
            }
            // Also ends a Gemini session that is still connecting, and reports its usage.
            GeminiLive.disconnect();
        },
        sendText: function(text) {
            if (GeminiLive.isConnected()) {
                GeminiLive.sendText(text);
            } else {
                Realtime.sendText(text);
            }
        },
    };

    /**
     * Learner-facing notices and status lines (8.4.1: no English left in this file for them).
     *
     * Strings used where an async lookup would flash the wrong text (the voice panel) are loaded once at
     * init into UI_STRINGS; everything else goes through uiText(), which reads that map when it can and
     * asks core/str otherwise. All keys are listed in hook_callbacks::get_js_strings() for the CDN bundle.
     */
    const UI_COMPONENT = 'local_ai_course_assistant';
    const UI_PRELOAD_KEYS = [
        'chat:voicepanel_open_page', 'chat:voicepanel_open_generic',
        'chat:voicepanel_start_page', 'chat:voicepanel_start_generic',
        'chat:voicepanel_status_ready', 'chat:voicepanel_status_starting', 'chat:voicepanel_status_live',
        'chat:voicepanel_status_https', 'chat:voice_err_not_enabled', 'chat:voice_err_playback_unavailable',
        'chat:voice_err_speech_input',
    ];
    const UI_STRINGS = {};

    /**
     * Fill in {$a} (single value) or {$a->name} (object) placeholders. Moodle's string cache returns the
     * raw placeholders, so this is done here rather than by Str.get_string's third argument.
     *
     * @param {string} text
     * @param {string|number|Object|undefined} param
     * @returns {string}
     */
    const fillPlaceholders = function(text, param) {
        let out = String(text);
        if (param === undefined || param === null) {
            return out;
        }
        if (typeof param === 'object') {
            Object.keys(param).forEach(function(k) {
                out = out.split('{$a->' + k + '}').join(String(param[k]));
            });
            return out;
        }
        return out.split('{$a}').join(String(param));
    };

    /**
     * Load the strings the voice panel needs synchronously.
     *
     * @returns {Promise}
     */
    const preloadUiStrings = function() {
        return Str.get_strings(UI_PRELOAD_KEYS.map(function(key) {
            return {key: key, component: UI_COMPONENT};
        })).then(function(texts) {
            texts.forEach(function(text, i) {
                UI_STRINGS[UI_PRELOAD_KEYS[i]] = text;
            });
            return null;
        }).catch(function() {
            return null;
        });
    };

    /**
     * Synchronous read of a preloaded string. Returns '' while the map is not ready (never the raw key, which
     * a learner would see); init re-draws the voice panel as soon as it is.
     *
     * @param {string} key
     * @param {string|number|Object} [param]
     * @returns {string}
     */
    const uiTextNow = function(key, param) {
        return UI_STRINGS[key] === undefined ? '' : fillPlaceholders(UI_STRINGS[key], param);
    };

    /**
     * Asynchronous lookup of any lang string of this plugin.
     *
     * @param {string} key
     * @param {string|number|Object} [param]
     * @returns {Promise<string>}
     */
    const uiText = function(key, param) {
        if (UI_STRINGS[key] !== undefined) {
            return Promise.resolve(fillPlaceholders(UI_STRINGS[key], param));
        }
        return Str.get_string(key, UI_COMPONENT).then(function(text) {
            UI_STRINGS[key] = text;
            return fillPlaceholders(text, param);
        });
    };

    /**
     * Show a localized notification.
     *
     * @param {string} key Lang string identifier.
     * @param {string} type 'info', 'error' or 'success'.
     * @param {string|number|Object} [param]
     */
    const notify = function(key, type, param) {
        uiText(key, param).then(function(text) {
            UI.showNotification(text, type);
            return null;
        }).catch(function() { /**/ });
    };

    /** @type {Array} Quiz topics parsed from data attribute */
    let quizTopics = [];
    /** @type {Array} Learning objectives from course */
    let learningObjectives = [];
    /** @type {Array} Module/activity titles from course */
    let moduleTitles = [];
    /** @type {boolean} Whether quiz mode is currently active */
    let quizModeActive = false;

    /** @type {number} Course ID */
    let courseId = 0;
    /** @type {string} Session key */
    let sessKey = '';
    /** @type {string} SSE endpoint URL */
    let sseUrl = '';
    /** @type {boolean} Whether history has been loaded */
    let historyLoaded = false;
    /** @type {number} Timestamp when the drawer was first opened this page load (for session timing). */
    let sessionStartTime = Date.now();
    /** @type {boolean} Whether a message is currently being sent/streamed */
    let sending = false;
    // 8.7.0 (#384): the image composer, or null when images are off here.
    let imageCtl = null;
    // 8.7.0 (#384): the image of a question that got the language question back, for its one resend.
    let resendImage = null;
    /** @type {AbortController|null} Current stream controller */
    let streamController = null;
    /** @type {string} Student's first name for personalized greeting */
    let firstName = '';
    /** @type {string} Custom chat greeting from admin settings (empty = use default) */
    let customGreeting = '';
    /** @type {string} Course full name for variable substitution */
    let courseName = '';
    /** @type {number} Current module/page ID (0 if not on a resource page) */
    let currentPageId = 0;
    /** @type {string} Title of the current resource page (empty if on course-level page) */
    let currentPageTitle = '';
    /** @type {Object|null} Source attribution metadata from SSE meta event */
    let streamMeta = null;
    /** @type {boolean} Whether SOLA is locked due to a Moodle quiz attempt/view page */
    let quizLocked = false;
    // v7.2.5: the server-side attempt lock. Distinct from quizLocked, which is
    // the per-quiz assistance level and only ever set on a quiz page. Without
    // this the drawer rendered an enabled textarea everywhere else while
    // base_provider was going to refuse, so a learner typed a whole question
    // before finding out. Both sides now read the same check for the same
    // course.
    let attemptLocked = false;
    // Rendered server-side: the string carries a [[tutorshort]] brand token and
    // Moodle's string cache would hand us the raw value, token and all.
    let attemptLockedNotice = '';
    /** @type {HTMLAudioElement|{pause:Function}|null} Currently playing OpenAI TTS audio (or AudioContext proxy) */
    let currentAudio = null;
    /** @type {AudioContext|null} Shared AudioContext unlocked by user gesture (iOS TTS fix) */
    let sharedAudioCtx = null;
    /** @type {number} Count of messages sent in this session (for study break nudge) */
    let sessionMessageCount = 0;
    /** @type {boolean} Whether we've already shown a study break nudge this session */
    let breakNudgeShown = false;
    /** @type {boolean} Whether admin context debug inspector is enabled for this user */
    let contextDebugEnabled = false;
    /** @type {{browser:Object|null,lastRequest:Object|null,lastServer:Object|null}} */
    let contextDebugState = {
        browser: null,
        lastRequest: null,
        lastServer: null,
    };
    /** @type {'chat'|'voice'|'history'} */
    let activeBottomMode = 'chat';
    /** @type {Array<{role:string,text:string,timestamp:number|null}>} */
    let conversationHistory = [];
    /** @type {boolean} Whether a history refresh request is in flight */
    let historyRefreshPending = false;
    /** @type {boolean} Whether a voice session is currently active or starting */
    let voiceSessionActive = false;
    /** @type {number} Monotonic token used to ignore stale async voice startup work */
    let voiceSessionRequestId = 0;
    /** @type {string|null} Active practice session type (conversation|pronunciation|null) */
    let practiceSessionType = null;
    /** @type {number} Timestamp when practice session started */
    let practiceSessionStart = 0;
    /** @type {number|null} Rubric ID for current practice session */
    let practiceRubricId = null;
    /** @type {Array|null} Rubric criteria for current practice session */
    let practiceRubricCriteria = null;
    /**
     * @type {RegExp} SOLA follow-up marker parser.
     *
     * The closing tag is matched loosely — optional inner whitespace, any case —
     * because a model that mangles it ("[/SOLA_NEXT ]", "[/sola_next]") still
     * plainly meant to close the block. Matching it strictly sent those
     * responses down the unterminated path below, which harvested the mangled
     * closing token into the last chip, so the tag ended up as the visible label
     * of a clickable button: a worse leak than the one being fixed.
     */
    const NEXT_BLOCK_RE = /\n*\[\s*SOLA_NEXT\s*\]((?:(?!\[\s*SOLA_NEXT\s*\])[\s\S])*?)\[\s*\/\s*SOLA_NEXT\s*\]/i;
    /**
     * @type {RegExp} The language-switch question the model asks, with a
     * two-letter code and an optional closer, mirroring protocol_markers.php.
     */
    const LANG_SWITCH_RE = /\n*\[\s*SOLA_LANG_SWITCH\s*\]\s*([a-z]{2,3})(?![a-z])(?:\s*\[\s*\/\s*SOLA_LANG_SWITCH\s*\])?[ \t]*\n?/i;
    /** @type {RegExp} Any language-switch tag left behind after the match above. */
    const LANG_SWITCH_STRAY_RE = /\n*\[\s*\/?\s*SOLA_LANG_SWITCH\s*\]\s*/ig;
    /**
     * @type {RegExp} The model's confirmation of a typed answer to the language
     * question: SET (they agreed) or KEEP (they did not), plus the language code.
     */
    const LANG_ANSWER_RE = /\n*\[\s*SOLA_LANG_(SET|KEEP)\s*\]\s*([a-z]{2,3})(?![a-z])(?:\s*\[\s*\/\s*SOLA_LANG_(?:SET|KEEP)\s*\])?[ \t]*\n?/i;
    /** @type {RegExp} Any set/keep tag left behind after the match above. */
    const LANG_ANSWER_STRAY_RE = /\n*\[\s*\/?\s*SOLA_LANG_(?:SET|KEEP)\s*\]\s*/ig;
    /** @type {RegExp} A set/keep tag still arriving while streaming. */
    const LANG_ANSWER_OPEN_RE = /\n*\[\s*SOLA_LANG_(?:SET|KEEP)\s*\]\s*[a-z]{0,3}\s*(?:\[\s*\/?[A-Z_]*)?$/i;
    /** @type {RegExp} A language-switch tag still arriving while streaming. */
    const LANG_SWITCH_OPEN_RE = /\n*\[\s*SOLA_LANG_SWITCH\s*\]\s*[a-z]{0,3}\s*(?:\[\s*\/?[A-Z_]*)?$/i;
    /**
     * @type {RegExp} Unterminated follow-up marker — the model opened [SOLA_NEXT]
     * but never emitted a closing tag (observed in production on BUS101). The
     * streaming path already hid this form; without it here the open tag
     * survived into the committed bubble. Same shape as the second pass in
     * voice.js stripSolaTags().
     */
    const NEXT_OPEN_RE = /\n*\[SOLA_NEXT\]([\s\S]*)$/;
    /**
     * @type {RegExp} Residual closing-tag variant, for scrubbing a mangled
     * "[/SOLA_NEXT" off a harvested chip when the loose match above did not
     * reach it (e.g. the bracket itself never arrived).
     */
    const NEXT_CLOSE_RESIDUE_RE = /\[\s*\/\s*SOLA_NEXT\s*\]?\s*$/i;
    /**
     * @type {number} Longest payload an unterminated [SOLA_NEXT] may carry and
     * still be treated as a truncated chip list. A real chip list is one short
     * line ("Tell me more", "a||b||c"); prose that merely follows a stray marker
     * is longer and usually multi-line. See the terminal test in
     * parseAssistantDecorators().
     */
    const NEXT_OPEN_MAX_PAYLOAD = 200;
    /** @type {RegExp} Source attribution tag parser — matches [SOURCE:page], [SOURCE:course], [SOURCE:general], [SOURCE:activity:123] */
    const SOURCE_TAG_RE = /\n*\[SOURCE:(page|course|general|activity)(?::(\d+))?\]/;
    /**
     * @type {RegExp} Total source-tag stripper. SOURCE_TAG_RE above decides the
     * source *pill* and must stay a closed vocabulary; this one only deletes, so
     * it is deliberately permissive: every occurrence (/g — answers carry several
     * inline tags), both bracket depths (the model emits [[SOURCE:activity:86467]]),
     * and free-form labels such as [SOURCE:Unit 1: Computer Programming]. The
     * inner class excludes brackets so [[c:1]] citation markers are never touched.
     */
    const SOURCE_STRIP_RE = /[ \t]*\n*\[{1,3}SOURCE:[^[\]]*\]{1,3}/g;
    /** @type {RegExp} Practice score block parser */
    const SCORE_BLOCK_RE = /\n*\[SOLA_SCORE\]([\s\S]*?)\[\/SOLA_SCORE\]/;

    // Course-module ids the model copied out of the structure block, e.g.
    // "Watch the Unit 1 Introduction Video (id:20057)". The server scrubs these
    // now (protocol_markers::strip_activity_ids), so these patterns only matter
    // for history rows stored before that shipped -- but that is every row on a
    // site that has not upgraded yet, and history is rendered here.
    //
    // Keep these in step with the PHP. The first draft made the prefix, the
    // separator and the "c" of "cmid" all optional, which deleted ordinary
    // prose: "WHERE (id = 5)", "ends with (id=2)", "Sample (ID 4)", "the
    // recession (mid 2020)". Unprefixed, the colon is required and is the only
    // accepted separator.
    const ACTIVITY_ID_PREFIXED_RE = /[ \t]*\([ \t]*(?:activity|module|course[ \t]+module)[ \t]+(?:c?mid|id)[ \t]*[:#=]?[ \t]*\d+[ \t]*\)/gi;
    const ACTIVITY_ID_PAREN_RE = /[ \t]*\([ \t]*(?:cmid|id)[ \t]*:[ \t]*\d+[ \t]*\)/gi;
    const ACTIVITY_ID_BARE_RE = /[ \t]*[,;:\u2013\u2014-]?[ \t]*\b(?:activity|module)[ \t]+id[ \t]*[:#=][ \t]*\d+/gi;
    const SCORE_OPEN_RE = /\n*\[\s*SOLA_SCORE\s*\][\s\S]*$/i;
    /** @type {Object<string, string>} */
    const SOURCE_LABELS = {
        page: 'From: Current Page',
        course: 'From: Course Materials',
        general: 'General Knowledge',
        activity: 'From: Course Materials',
    };
    /** @type {Object} SOURCE_LABELS key -> i18n_strings key. */
    const SOURCE_LABEL_KEYS = {
        page: 'source_page',
        course: 'source_course',
        general: 'source_general',
        activity: 'source_course',
    };

    /**
     * The source pill's label in the learner's currently selected language.
     *
     * The pill was built from the English SOURCE_LABELS map regardless of
     * language, so a learner who switched the drawer to Spanish read "From:
     * Course Materials" under every answer. It is created dynamically per
     * message, so it cannot use the data-i18n-* pass that handles the static
     * chrome -- it has to resolve at build time instead.
     *
     * @param {string} sourceType page|course|general|activity
     * @param {string} [title] Activity title, substituted into 'From: {$a}'.
     * @returns {string}
     */
    const sourceLabel = function(sourceType, title) {
        const lang = (Speech.getLang && Speech.getLang()) || 'en';
        if (title) {
            const tpl = I18nStrings.get(lang, 'source_from') || 'From: {$a}';
            return tpl.replace('{$a}', title);
        }
        const key = SOURCE_LABEL_KEYS[sourceType];
        return (key && I18nStrings.get(lang, key)) || SOURCE_LABELS[sourceType] || sourceType;
    };
    /** @type {string} Local intro-dismiss key */
    const INTRO_DISMISSED_KEY = 'ai_course_assistant_intro_dismissed';
    /** @type {string} Local provider preference key */
    const LLM_PROVIDER_KEY = 'aica_llm_provider';
    /** @type {string} Local model preference key */
    const LLM_MODEL_KEY = 'aica_llm_model';

    /**
     * Parse SOLA metadata markers from an assistant response.
     *
     * @param {string} text
     * @returns {{text:string,suggestions:Array<string>,sourceType:string|null,sourceCmid:string|null}}
     */
    const parseAssistantDecorators = function(text) {
        let cleanText = ((text || '') + '');
        let suggestions = [];
        let sourceType = null;
        let sourceCmid = null;

        // v5.3.2: drop placeholder-looking chips so a weaker model that
        // echoes the prompt template (e.g. "suggestion 1", "<chip 1>")
        // never leaks to the UI. If the filter wipes everything, the
        // caller falls back to its own defaults.
        const placeholderRe = /^(suggestion\s*\d+|<?\s*chip\s*\d+\s*>?|\d+\s*:\s*\.?\.?\.?|placeholder.*|chip.*|<chip\s*\d+>)$/i;
        const harvestChips = function(raw) {
            return ((raw || '') + '').split('||').map(function(s) {
                return s.trim();
            }).filter(function(s) {
                return s.length > 0 && !placeholderRe.test(s);
            }).slice(0, 4);
        };

        // The language-switch question comes first: when the model asks it, the
        // reply is only the question, and what the learner picks decides what
        // happens next.
        let langSwitch = null;
        let langAsked = false;
        const langMatch = cleanText.match(LANG_SWITCH_RE);
        if (langMatch) {
            // Asked, even if the code is one SOLA does not support: the reply is
            // then only a question with nothing to click, so the caller must
            // send the learner's message again rather than leave it unanswered.
            langAsked = true;
            const raw = langMatch[1].toLowerCase();
            const code = raw === 'fil' ? 'tl' : raw;
            langSwitch = (Speech.getLangInfo && Speech.getLangInfo(code)) ? code : null;
        }
        cleanText = cleanText.replace(LANG_SWITCH_RE, '').replace(LANG_SWITCH_STRAY_RE, '').trimStart();

        // The learner typed their answer instead of pressing a button.
        let langAnswer = null;
        const answerMatch = cleanText.match(LANG_ANSWER_RE);
        if (answerMatch) {
            const rawCode = answerMatch[2].toLowerCase();
            const answerCode = rawCode === 'fil' ? 'tl' : rawCode;
            if (Speech.getLangInfo && Speech.getLangInfo(answerCode)) {
                langAnswer = {verdict: answerMatch[1].toLowerCase(), code: answerCode};
            }
        }
        cleanText = cleanText.replace(LANG_ANSWER_RE, '').replace(LANG_ANSWER_STRAY_RE, '').trimEnd();

        const nextMatch = cleanText.match(NEXT_BLOCK_RE);
        if (nextMatch) {
            suggestions = harvestChips(nextMatch[1]);
            cleanText = cleanText.replace(NEXT_BLOCK_RE, '').trimEnd();
        }

        // Recognition of the other markers happens BEFORE the unterminated
        // [SOLA_NEXT] is dealt with. That strip can reach to end of string, so
        // running it first destroyed a [SOURCE:…] or [SOLA_SCORE] that followed
        // an open tag — the source pill vanished and the score card never
        // rendered, both of which HEAD got right.
        //
        // The pill needs the first tag from the closed vocabulary; a free-form
        // label must never become a sourceType (SOURCE_LABELS/createSourcePill
        // only understand page|course|general|activity).
        const sourceMatch = cleanText.match(SOURCE_TAG_RE);
        if (sourceMatch) {
            sourceType = sourceMatch[1];
            sourceCmid = sourceMatch[2] || null; // Numeric cmid for activity type.
        }
        let scoreData = null;
        const earlyScore = cleanText.match(SCORE_BLOCK_RE);
        if (earlyScore) {
            try {
                scoreData = JSON.parse(earlyScore[1]);
            } catch (e) {
                scoreData = null;
            }
        }

        // A truncated response can leave an open [SOLA_NEXT] with no closing
        // tag. Only treat it as a truncated chip list when it actually looks
        // like one: a chip list is a single short line. Prose that merely
        // follows a stray marker is longer and usually multi-line, and
        // swallowing it deleted real answer text from the learner's bubble
        // while rendering it as one giant button. When the payload fails that
        // test we delete only the marker itself — no tag leaks, no prose is
        // lost, and nothing is harvested.
        const nextOpen = cleanText.match(NEXT_OPEN_RE);
        if (nextOpen) {
            const payload = nextOpen[1] || '';
            const looksTerminal = payload.indexOf('\n') === -1
                && payload.length <= NEXT_OPEN_MAX_PAYLOAD;
            if (looksTerminal) {
                if (!suggestions.length) {
                    suggestions = harvestChips(payload.replace(NEXT_CLOSE_RESIDUE_RE, ''));
                }
                cleanText = cleanText.replace(NEXT_OPEN_RE, '').trimEnd();
            } else {
                cleanText = cleanText.replace(/\n*\[\s*SOLA_NEXT\s*\]/ig, '\n').trimEnd();
            }
        }

        // Final sweep. Any SOLA_NEXT tag still standing here is a stray the
        // branches above did not own -- a second opener before the terminal
        // block, or a closer whose opener never arrived. Neither carries chips
        // worth harvesting, and both are protocol tokens, so remove every
        // remaining one rather than the first. The /g the old delete lacked is
        // the whole point: a response with two stray markers used to surface the
        // second one to the learner.
        cleanText = cleanText
            .replace(/\n*\[\s*\/?\s*SOLA_NEXT\s*\]/ig, '')
            .trimEnd();

        // Stripping is separate from recognition and total: every occurrence,
        // any bracket depth, recognised or free-form.
        const sourceStripped = cleanText.replace(SOURCE_STRIP_RE, '');
        if (sourceStripped !== cleanText) {
            cleanText = sourceStripped.trimEnd();
        }

        cleanText = cleanText
            .replace(ACTIVITY_ID_PREFIXED_RE, '')
            .replace(ACTIVITY_ID_PREFIXED_RE, '')
            .replace(ACTIVITY_ID_PAREN_RE, '')
            .replace(ACTIVITY_ID_BARE_RE, '');

        // scoreData was already parsed above, before the open-tag strip could
        // reach it; this pass only removes the block from the visible text.
        if (cleanText.match(SCORE_BLOCK_RE)) {
            cleanText = cleanText.replace(SCORE_BLOCK_RE, '').trimEnd();
        } else if (SCORE_OPEN_RE.test(cleanText)) {
            // Unterminated [SOLA_SCORE]: the same stream/commit asymmetry that
            // let [SOLA_NEXT] reach a learner. stripStreamingDecorators() hides
            // an open score block while typing, so a response truncated before
            // [/SOLA_SCORE] rendered clean for the whole stream and then dropped
            // raw JSON into the bubble the instant it committed. scoreData is
            // parsed above from the closed form only, so there is nothing to
            // salvage here -- just remove it.
            cleanText = cleanText.replace(SCORE_OPEN_RE, '').trimEnd();
        }

        return {
            text: cleanText,
            suggestions: suggestions,
            sourceType: sourceType,
            sourceCmid: sourceCmid,
            scoreData: scoreData,
            langSwitch: langSwitch,
            langAnswer: langAnswer,
            langAsked: langAsked || /SOLA_LANG_SWITCH/i.test(((text || '') + '')),
        };
    };

    /**
     * Strip control tags from the text shown in the typewriter while a response
     * is still streaming.
     *
     * This is the streaming counterpart of parseAssistantDecorators(), which is
     * the authority on the committed text. The two must agree on a complete
     * response: when they disagreed, a tag that was hidden mid-stream reappeared
     * the moment the answer finished. Because this runs per token it must also
     * hide a PARTIAL tag whose closing bracket has not arrived yet.
     *
     * @param {string} fullText Raw text accumulated so far.
     * @returns {string}
     */
    const stripStreamingDecorators = function(fullText) {
        let displayText = ((fullText || '') + '')
            .replace(LANG_ANSWER_OPEN_RE, '')
            .replace(LANG_ANSWER_RE, '')
            .replace(LANG_ANSWER_STRAY_RE, '')
            .replace(LANG_SWITCH_OPEN_RE, '')
            .replace(LANG_SWITCH_RE, '')
            .replace(LANG_SWITCH_STRAY_RE, '')
            .replace(NEXT_BLOCK_RE, '')
            .replace(SOURCE_STRIP_RE, '')
            .replace(SCORE_BLOCK_RE, '')
            .replace(ACTIVITY_ID_PAREN_RE, '')
            .replace(ACTIVITY_ID_BARE_RE, '');
        // Complete opening tag, payload still arriving. This reaches to end of
        // string rather than stopping at the next "[": the old [^\[]* class
        // aborted the moment a chip contained a bracket, so a payload like
        // "Explain O(n) [big-O] notation" left the raw tag visible for the whole
        // stream and then vanished on commit — the very asymmetry this pairing
        // exists to prevent, inverted. Bracket-bearing chips are the expected
        // shape for the premium-router topics (big-O, LaTeX, fenced code).
        // Hiding trailing prose for a few frames is the cheaper error: the
        // committed text is authoritative and restores it.
        displayText = displayText.replace(/\n*\[SOLA_NEXT\][\s\S]*$/, '');
        displayText = displayText.replace(/\n*\[{1,3}SOURCE[^\]]*$/, '');
        displayText = displayText.replace(/\n*\[SOLA_SCORE\][\s\S]*$/, '');
        // Opening tag whose own closing bracket has not arrived ("[SOL", "[[SOUR").
        // Confined to an uppercase run so ordinary prose ("see [note") and
        // markdown links are not held back.
        displayText = displayText.replace(/\n*\[\[?[A-Z_]*$/, '');
        // Partial [[c:N inline citation — the closing ]] has not arrived yet, so
        // hide the marker until it resolves.
        displayText = displayText.replace(/\[\[c:\d*\]?$/, '');
        return displayText;
    };

    /**
     * Sanitize message text before it is stored in the compact History tab.
     *
     * @param {string} role
     * @param {string} text
     * @returns {string}
     */
    const getHistorySafeText = function(role, text) {
        if (role === 'assistant') {
            return parseAssistantDecorators(text).text.trim();
        }
        return ((text || '') + '').trim();
    };

    /**
     * Get the latest assistant bubble in the visible transcript.
     *
     * @returns {HTMLElement|null}
     */
    const getLastAssistantMessageEl = function() {
        const root = UI.getElements().root || document.getElementById('local-ai-course-assistant');
        if (!root) {
            return null;
        }
        const bubbles = root.querySelectorAll('.local-ai-course-assistant__message--assistant');
        return bubbles.length ? bubbles[bubbles.length - 1] : null;
    };

    /**
     * Append a source attribution pill below an assistant bubble.
     *
     * @param {HTMLElement|null} msgEl
     * @param {string|null} sourceType
     */
    const appendSourcePill = function(msgEl, sourceType) {
        if (!msgEl || !sourceType || !SOURCE_LABELS[sourceType]) {
            return;
        }
        const existing = msgEl.querySelector('.aica-source-pill');
        if (existing) {
            existing.remove();
        }
        const pill = document.createElement('span');
        pill.className = 'aica-source-pill aica-source-pill--' + sourceType;
        pill.textContent = sourceLabel(sourceType);
        msgEl.appendChild(pill);
    };

    /**
     * Derive a source pill when the model emitted no [SOURCE:] marker.
     *
     * Two measurements shaped this, both against production Degrees:
     *
     * 1. Over 24 paired prompts, 75% of replies carried a [SOURCE:] tag with no
     *    retrieved chunks in context and 13% with them (Fisher exact,
     *    p = 2.6e-5). Retrieval suppresses source attribution, and every
     *    Degrees course runs with retrieval on -- which is why source links
     *    were missing there across the board.
     * 2. Tapping the live SSE stream on a course page: retrieval returned three
     *    chunks, the top one resolving to a real module, and the reply carried
     *    NEITHER [SOURCE:] nor a single [[c:N]] citation.
     *
     * The second one matters, because the obvious fallback -- read the [[c:N]]
     * the answer cited and link to that chunk's activity -- would not have
     * fired at all. It is still tier 2 here, since it is exact when it does
     * fire, but it cannot be the whole fix.
     *
     * Tier 3 is deliberately the weaker claim. When retrieval put chunks in the
     * prompt and the model named nothing, what is certainly true is "this
     * answer was grounded in this course's material"; what is NOT known is
     * which page. Naming a specific activity from the top-scoring chunk would
     * read as precision the data does not support, and would point at the wrong
     * page whenever the model answered from general knowledge instead. So tier
     * 3 links to the course, and the specific activity link stays something the
     * model earns by citing.
     *
     * @param {string} rawText Response text BEFORE marker stripping.
     * @param {Object|null} meta SSE meta event (citations, modules).
     * @returns {{type: string, cmid: string|null}|null}
     */
    const deriveSourceFromCitations = function(rawText, meta) {
        if (!meta || !Array.isArray(meta.citations) || !meta.citations.length) {
            return null;
        }
        const cited = String(rawText || '').match(/\[\[c:(\d+)\]\]/g);
        if (cited && cited.length) {
            for (let i = 0; i < cited.length; i++) {
                const idx = parseInt(cited[i].replace(/\D/g, ''), 10);
                const entry = meta.citations.find(function(c) {
                    return Number(c.index) === idx;
                });
                if (!entry) {
                    continue;
                }
                const cmid = entry.cmid ? String(entry.cmid) : null;
                if (cmid && meta.modules && meta.modules[cmid]) {
                    return {type: 'activity', cmid: cmid};
                }
            }
        }
        return {type: 'course', cmid: null};
    };

    /**
     * Create a source attribution pill element (clickable link or plain span).
     *
     * @param {string} sourceType 'page', 'course', 'general', or 'activity'
     * @param {Object|null} meta SSE metadata with pageurl, courseurl, pagetitle, modules
     * @param {string|null} cmid Course module ID for activity source type
     * @returns {HTMLElement}
     */
    const createSourcePill = function(sourceType, meta, cmid) {
        var href = '';
        var label = sourceLabel(sourceType);
        var title = '';

        if (sourceType === 'activity' && cmid && meta && meta.modules && meta.modules[cmid]) {
            var mod = meta.modules[cmid];
            href = mod.url;
            label = sourceLabel(sourceType, mod.title);
            title = mod.title;
        } else if (sourceType === 'page' && meta && meta.pageurl) {
            href = meta.pageurl;
            title = meta.pagetitle || '';
        } else if ((sourceType === 'course' || sourceType === 'activity') && meta && meta.courseurl) {
            href = meta.courseurl;
        }

        var linkIcon = ' <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24"'
            + ' fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"'
            + ' stroke-linejoin="round" style="vertical-align:-1px;margin-left:2px">'
            + '<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/>'
            + '<polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>';

        var pill;
        if (href) {
            pill = document.createElement('a');
            pill.href = href;
            pill.target = '_blank';
            pill.rel = 'noopener';
            if (title) {
                pill.title = title;
            }
            pill.textContent = label;
            var iconWrap = document.createElement('span');
            iconWrap.innerHTML = linkIcon;
            pill.appendChild(iconWrap);
        } else {
            pill = document.createElement('span');
            pill.textContent = label;
        }
        pill.className = 'aica-source-pill aica-source-pill--' + (sourceType === 'activity' ? 'course' : sourceType);
        return pill;
    };

    /**
     * Get the visible page heading for debug purposes.
     *
     * @returns {string}
     */
    const getContextDebugHeading = function() {
        const heading = document.querySelector('h1');
        return heading ? heading.textContent.trim() : '';
    };

    /**
     * Build a snapshot of the current page state visible to the browser and widget.
     *
     * @param {HTMLElement} rootEl
     * @returns {Object}
     */
    const buildContextDebugBrowserSnapshot = function(rootEl) {
        return {
            browserUrl: window.location.href,
            browserTitle: document.title || '',
            browserHeading: getContextDebugHeading(),
            bodyClasses: document.body ? document.body.className : '',
            widgetCapture: {
                currentPageId: currentPageId || null,
                currentPageTitle: currentPageTitle || null,
                modName: rootEl.dataset.modname || null,
                pageType: rootEl.dataset.pagetype || null,
                contextLevel: rootEl.dataset.contextLevel || null,
                serverPageUrl: rootEl.dataset.serverPageUrl || null,
                serverPageTitle: rootEl.dataset.serverPageTitle || null,
                serverPageHeading: rootEl.dataset.serverPageHeading || null,
            },
        };
    };

    /**
     * Write a JSON payload into one section of the debug panel.
     *
     * @param {HTMLElement|null} el
     * @param {Object|null} payload
     * @param {string} emptyText
     */
    const setContextDebugBlock = function(el, payload, emptyText) {
        if (!el) {
            return;
        }
        if (!payload || (typeof payload === 'object' && !Array.isArray(payload) &&
                Object.keys(payload).length === 0)) {
            el.textContent = emptyText;
            return;
        }
        el.textContent = JSON.stringify(payload, null, 2);
    };

    /**
     * Refresh the admin context debug panel with the latest client/server state.
     */
    const refreshContextDebug = function() {
        if (!contextDebugEnabled) {
            return;
        }
        const rootEl = UI.getElements().root;
        if (!rootEl) {
            return;
        }
        const panel = rootEl.querySelector('.aica-debug-panel');
        if (!panel) {
            return;
        }

        contextDebugState.browser = buildContextDebugBrowserSnapshot(rootEl);

        setContextDebugBlock(
            panel.querySelector('.aica-debug-panel__pre--browser'),
            contextDebugState.browser,
            'No browser snapshot available.'
        );
        setContextDebugBlock(
            panel.querySelector('.aica-debug-panel__pre--request'),
            contextDebugState.lastRequest,
            'Send a message to see the next request payload.'
        );
        setContextDebugBlock(
            panel.querySelector('.aica-debug-panel__pre--prompt'),
            contextDebugState.lastServer,
            'Waiting for the server debug payload for the latest message.'
        );
    };

    /**
     * Initialise the admin context debug state.
     *
     * @param {HTMLElement} rootEl
     */
    const initContextDebug = function(rootEl) {
        contextDebugEnabled = !!(rootEl && rootEl.dataset.contextDebug === '1');
        if (!contextDebugEnabled) {
            return;
        }
        contextDebugState.browser = buildContextDebugBrowserSnapshot(rootEl);
        refreshContextDebug();
    };

    /**
     * Toggle the admin context debug panel.
     */
    const handleContextDebugToggle = function() {
        if (!contextDebugEnabled) {
            return;
        }
        const rootEl = UI.getElements().root;
        if (!rootEl) {
            return;
        }
        const panel = rootEl.querySelector('.aica-debug-panel');
        const btn = rootEl.querySelector('.local-ai-course-assistant__btn-debug');
        if (!panel || !btn) {
            return;
        }

        const opening = panel.hasAttribute('hidden');
        if (opening) {
            refreshContextDebug();
            panel.removeAttribute('hidden');
        } else {
            panel.setAttribute('hidden', 'hidden');
        }
        btn.setAttribute('aria-pressed', opening ? 'true' : 'false');
        btn.classList.toggle('local-ai-course-assistant__btn-debug--active', opening);
    };

    /**
     * Copy the current debug snapshot to the clipboard.
     */
    const handleContextDebugCopy = function() {
        if (!contextDebugEnabled || !navigator.clipboard) {
            return;
        }
        const text = [
            'Context debug',
            '',
            '[Browser snapshot]',
            JSON.stringify(contextDebugState.browser || {}, null, 2),
            '',
            '[Last request]',
            JSON.stringify(contextDebugState.lastRequest || {}, null, 2),
            '',
            '[Prompt view]',
            JSON.stringify(contextDebugState.lastServer || {}, null, 2),
        ].join('\n');

        navigator.clipboard.writeText(text).then(function() {
            UI.showNotification('Context debug copied', 'success');
        }).catch(function() {
            UI.showNotification('Could not copy debug snapshot', 'error');
        });
    };

    /**
     * Store the last outbound request in the debug inspector.
     *
     * @param {Object} postData
     */
    const updateContextDebugRequest = function(postData) {
        if (!contextDebugEnabled) {
            return;
        }
        contextDebugState.lastRequest = Object.assign({
            sentAt: new Date().toISOString(),
        }, JSON.parse(JSON.stringify(postData)));
        contextDebugState.lastServer = null;
        refreshContextDebug();
    };

    /**
     * Store the last server-side debug payload in the inspector.
     *
     * @param {Object} payload
     */
    const updateContextDebugServer = function(payload) {
        if (!contextDebugEnabled) {
            return;
        }
        contextDebugState.lastServer = payload;
        refreshContextDebug();
    };

    /**
     * Determine whether the first-run intro has already been completed.
     *
     * @param {HTMLElement|null=} rootEl
     * @returns {boolean}
     */
    const isIntroDismissed = function(rootEl) {
        rootEl = rootEl || UI.getElements().root || document.getElementById('local-ai-course-assistant');
        if (rootEl && rootEl.dataset.introDismissed === '1') {
            return true;
        }
        try {
            return localStorage.getItem(INTRO_DISMISSED_KEY) === '1';
        } catch (e) {
            return false;
        }
    };

    /**
     * Persist intro completion locally and on the server once the user accepts it.
     *
     * @param {HTMLElement|null=} rootEl
     */
    const markIntroDismissed = function(rootEl) {
        rootEl = rootEl || UI.getElements().root || document.getElementById('local-ai-course-assistant');
        if (rootEl) {
            rootEl.dataset.introDismissed = '1';
        }
        try {
            localStorage.setItem(INTRO_DISMISSED_KEY, '1');
        } catch (e) { /**/ }
        Repo.dismissIntro().catch(function() {
            // Silently fail.
        });
    };

    /**
     * Convert a server timestamp into milliseconds when possible.
     *
     * @param {number|string|null} value
     * @returns {number|null}
     */
    const normalizeTimestamp = function(value) {
        if (value === null || value === undefined || value === '') {
            return null;
        }
        const num = Number(value);
        if (!isFinite(num) || num <= 0) {
            return null;
        }
        return num < 1000000000000 ? num * 1000 : num;
    };

    /**
     * Convert a timestamp into a human-friendly relative label for recency UI.
     *
     * @param {number|string|null} value
     * @returns {string}
     */
    const formatRelativeTimestamp = function(value) {
        const ts = normalizeTimestamp(value);
        if (!ts) {
            return '';
        }

        const diffMs = Math.max(0, Date.now() - ts);
        const minuteMs = 60 * 1000;
        const hourMs = 60 * minuteMs;
        const dayMs = 24 * hourMs;

        if (diffMs < 2 * minuteMs) {
            return 'just now';
        }
        if (diffMs < hourMs) {
            const minutesAgo = Math.floor(diffMs / minuteMs);
            return minutesAgo + ' minute' + (minutesAgo === 1 ? '' : 's') + ' ago';
        }
        if (diffMs < dayMs) {
            const hoursAgo = Math.floor(diffMs / hourMs);
            return hoursAgo + ' hour' + (hoursAgo === 1 ? '' : 's') + ' ago';
        }
        if (diffMs < 2 * dayMs) {
            return 'yesterday';
        }

        const daysAgo = Math.floor(diffMs / dayMs);
        return daysAgo + ' days ago';
    };

    /**
     * Replace the in-memory conversation history used by the History tab.
     *
     * @param {Array} messages
     */
    const setConversationHistory = function(messages) {
        conversationHistory = (messages || []).map(function(msg) {
            const role = msg.role || 'assistant';
            const rawText = (msg.text !== undefined ? msg.text : msg.message) || '';
            return {
                role: role,
                text: getHistorySafeText(role, rawText),
                timestamp: normalizeTimestamp(msg.timestamp !== undefined ? msg.timestamp : msg.timecreated),
            };
        }).filter(function(msg) {
            return !!(msg.text && msg.text.trim());
        });
        UI.renderHistoryPanel(conversationHistory);
    };

    /**
     * Append one message to the in-memory conversation history.
     *
     * @param {string} role
     * @param {string} text
     * @param {number|string|null} ts
     */
    const recordConversationMessage = function(role, text, ts) {
        const cleanText = getHistorySafeText(role, text);
        if (!cleanText) {
            return;
        }
        conversationHistory.push({
            role: role,
            text: cleanText,
            timestamp: normalizeTimestamp(ts) || Date.now(),
        });
        if (conversationHistory.length > 120) {
            conversationHistory = conversationHistory.slice(conversationHistory.length - 120);
        }
        UI.renderHistoryPanel(conversationHistory);
    };

    /**
     * Determine whether voice chat can be started from this page.
     *
     * @returns {boolean}
     */
    const isVoiceFeatureEnabled = function(root) {
        return !!(root && root.dataset.ttsurl);
    };

    /**
     * Whether the course is configured to prefer OpenAI Realtime for live voice.
     *
     * @param {HTMLElement|null} root
     * @returns {boolean}
     */
    const isRealtimeVoicePreferred = function(root) {
        return !!(root && (root.dataset.realtimeenabled === '1' || root.dataset.realtimeenabled === 'true'));
    };

    /**
     * Check for the browser APIs needed by both voice flows.
     *
     * @returns {boolean}
     */
    const hasVoiceInputEnvironment = function() {
        return window.isSecureContext && !!navigator.mediaDevices && !!navigator.mediaDevices.getUserMedia;
    };

    /**
     * Audio playback is required for both the legacy and Realtime voice stacks.
     *
     * @returns {boolean}
     */
    const hasAudioPlaybackSupport = function() {
        return !!(window.AudioContext || window.webkitAudioContext);
    };

    /** @type {string} Default SOLA voice preference */
    const DEFAULT_VOICE = 'marin';

    /**
     * Get the admin-configured default voice for this widget.
     *
     * @param {HTMLElement|null} root
     * @returns {string}
     */
    const getDefaultVoice = function(root) {
        root = root || UI.getElements().root || document.getElementById('local-ai-course-assistant');
        return (root && root.dataset.defaultvoice) ? root.dataset.defaultvoice : DEFAULT_VOICE;
    };

    /**
     * Get the user's saved SOLA voice preference, if any.
     *
     * @returns {string}
     */
    const getStoredVoicePreference = function() {
        try {
            return localStorage.getItem('aica_tts_voice') || '';
        } catch (e) {
            return '';
        }
    };

    /**
     * Normalize a SOLA voice preference for Realtime sessions.
     *
     * Realtime and TTS do not share an identical OpenAI voice catalog, so
     * older TTS-only voices are mapped to the closest supported Realtime option.
     *
     * @param {string} voice
     * @returns {string}
     */
    const getRealtimeCompatibleVoice = function(voice) {
        const fallbacks = {
            fable: 'ballad',
            nova: 'coral',
            onyx: 'cedar',
        };
        return fallbacks[voice] || voice || DEFAULT_VOICE;
    };

    /**
     * Resolve the current SOLA voice preference for UI and legacy TTS.
     *
     * @param {HTMLElement|null} root
     * @returns {string}
     */
    const getPreferredVoice = function(root) {
        return getStoredVoicePreference() || getDefaultVoice(root);
    };

    /**
     * Parse the active LLM switcher options from the widget dataset.
     *
     * @param {HTMLElement|null} root
     * @returns {{enabled:boolean,providers:Array,defaultProvider:string,defaultModel:string}}
     */
    const getLlmOptions = function(root) {
        root = root || UI.getElements().root || document.getElementById('local-ai-course-assistant');
        let options = {};
        try {
            options = root && root.dataset && root.dataset.llmOptions ? JSON.parse(root.dataset.llmOptions) : {};
        } catch (e) {
            options = {};
        }

        const normalizeModelOption = function(model) {
            if (typeof model === 'string') {
                return {
                    id: model,
                    label: model,
                    status: 'setup',
                };
            }
            if (!model || typeof model !== 'object') {
                return null;
            }
            const id = model.id || model.value || model.name || model.label || '';
            if (!id) {
                return null;
            }
            return {
                id: id,
                label: model.label || model.name || id,
                status: (model.status || 'setup').toLowerCase(),
            };
        };

        /**
         * Return only the models that should be shown in the composer dropdown.
         *
         * @param {Array} models
         * @returns {Array<{id:string,label:string,status:string}>}
         */
        const getVisibleModels = function(models) {
            return (Array.isArray(models) ? models : []).map(normalizeModelOption).filter(function(model) {
                return !!(model && model.id && (model.status === 'active' || model.status === 'setup'));
            });
        };

        const providers = (Array.isArray(options && options.providers) ? options.providers : []).map(function(provider) {
            if (!provider || !provider.id) {
                return null;
            }
            const models = getVisibleModels(provider.models);
            if (!models.length) {
                return null;
            }
            return {
                id: provider.id,
                label: provider.label || provider.id,
                models: models,
            };
        }).filter(Boolean);

        return {
            enabled: !!(options && options.enabled),
            providers: providers,
            defaultProvider: (options && options.defaultProvider) || '',
            defaultModel: (options && options.defaultModel) || '',
        };
    };

    /**
     * Persist the user's preferred LLM provider/model pair.
     *
     * @param {string} provider
     * @param {string} model
     */
    const saveLlmSelection = function(provider, model) {
        try {
            if (provider) {
                localStorage.setItem(LLM_PROVIDER_KEY, provider);
            } else {
                localStorage.removeItem(LLM_PROVIDER_KEY);
            }
            if (model) {
                localStorage.setItem(LLM_MODEL_KEY, model);
            } else {
                localStorage.removeItem(LLM_MODEL_KEY);
            }
        } catch (e) { /**/ }
    };

    /**
     * Resolve the current active provider/model pair for the student model switcher.
     *
     * @param {HTMLElement|null} root
     * @returns {{enabled:boolean,provider:string,model:string,options:Object}}
     */
    const getResolvedLlmSelection = function(root) {
        const options = getLlmOptions(root);
        const providers = options.providers || [];
        if (!options.enabled || !providers.length) {
            return {
                enabled: false,
                provider: '',
                model: '',
                options: options,
            };
        }

        let storedProvider = '';
        let storedModel = '';
        try {
            storedProvider = localStorage.getItem(LLM_PROVIDER_KEY) || '';
            storedModel = localStorage.getItem(LLM_MODEL_KEY) || '';
        } catch (e) { /**/ }

        let providerConfig = providers.find(function(item) {
            return item.id === storedProvider;
        }) || providers.find(function(item) {
            return item.id === options.defaultProvider;
        }) || providers[0];

        if (!providerConfig) {
            return {
                enabled: false,
                provider: '',
                model: '',
                options: options,
            };
        }

        let model = storedModel;
        const providerModelIds = Array.isArray(providerConfig.models)
            ? providerConfig.models.map(function(item) { return item.id; })
            : [];
        if (!model || providerModelIds.indexOf(model) === -1) {
            if (providerConfig.id === options.defaultProvider &&
                    providerModelIds.indexOf(options.defaultModel) !== -1) {
                model = options.defaultModel;
            } else {
                model = (providerConfig.models && providerConfig.models[0] && providerConfig.models[0].id) || '';
            }
        }

        if (storedProvider !== providerConfig.id || storedModel !== model) {
            saveLlmSelection(providerConfig.id, model);
        }

        return {
            enabled: true,
            provider: providerConfig.id,
            model: model,
            options: options,
        };
    };

    /**
     * Resolve the current SOLA voice preference for Realtime.
     *
     * @param {HTMLElement|null} root
     * @param {string=} fallbackVoice
     * @returns {string}
     */
    const getRealtimeVoicePreference = function(root, fallbackVoice) {
        const preferred = getStoredVoicePreference() || fallbackVoice || getDefaultVoice(root);
        return getRealtimeCompatibleVoice(preferred);
    };

    /**
     * Sync the Codex-style composer LLM controls with the active frontend options.
     *
     * @param {HTMLElement} root
     */
    const syncComposerLlmControls = function(root) {
        const llmSelection = getResolvedLlmSelection(root);
        UI.setComposerLlmOptions({
            enabled: llmSelection.enabled,
            providers: llmSelection.options.providers || [],
            currentProvider: llmSelection.provider,
            currentModel: llmSelection.model,
            onChange: function(provider, model) {
                saveLlmSelection(provider, model);
            },
        });
    };

    /**
     * Preferred microphone constraints for live voice.
     * Echo cancellation keeps assistant playback from retriggering the mic path.
     *
     * @returns {Object}
     */
    const getRealtimeMicConstraints = function() {
        return {
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                autoGainControl: true,
            },
        };
    };

    /**
     * Request microphone access for Realtime voice mode.
     *
     * @returns {Promise<MediaStream>}
     */
    const getRealtimeMicStream = function() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            const unavailable = new Error('mic-unavailable');
            unavailable.name = 'MicUnavailableError';
            return Promise.reject(unavailable);
        }
        return navigator.mediaDevices.getUserMedia(getRealtimeMicConstraints());
    };

    /**
     * Normalize browser getUserMedia failures into user-facing copy.
     *
     * @param {Error|DOMException|Object|string|null} err
     * @returns {Promise<string>}
     */
    const formatRealtimeVoiceStartError = function(err) {
        const name = err && err.name ? err.name : '';
        let key = 'chat:voice_err_start_failed';
        if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
            key = 'chat:voice_err_mic_blocked';
        } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            key = 'chat:voice_err_mic_missing';
        } else if (name === 'NotReadableError' || name === 'TrackStartError') {
            key = 'chat:voice_err_mic_busy';
        } else if (name === 'MicUnavailableError') {
            key = 'chat:voice_err_mic_unavailable';
        } else if (err && err.message) {
            // A server refusal: Moodle already localized it.
            return Promise.resolve(err.message);
        }
        return uiText(key);
    };

    /**
     * Legacy speaking practice can use browser STT or MediaRecorder + Whisper fallback.
     *
     * @returns {boolean}
     */
    const supportsLegacyVoiceFlow = function() {
        return hasAudioPlaybackSupport() && (
            Speech.isSTTSupported() ||
            (!!window.MediaRecorder && !!navigator.mediaDevices && !!navigator.mediaDevices.getUserMedia)
        );
    };

    /**
     * Realtime voice uses raw microphone capture, so it does not depend on SpeechRecognition.
     *
     * @param {HTMLElement|null} root
     * @returns {boolean}
     */
    const canUseRealtimeVoiceChat = function(root) {
        return isVoiceFeatureEnabled(root) && isRealtimeVoicePreferred(root) &&
            hasVoiceInputEnvironment() && hasAudioPlaybackSupport();
    };

    /**
     * Legacy voice remains available anywhere the browser can support it.
     *
     * @param {HTMLElement|null} root
     * @returns {boolean}
     */
    const canUseLegacyVoiceChat = function(root) {
        return isVoiceFeatureEnabled(root) && hasVoiceInputEnvironment() && supportsLegacyVoiceFlow();
    };

    const hasActiveVoiceSession = function() {
        return voiceSessionActive || Voice.isConnected() || Live.isConnected();
    };

    const beginVoiceSession = function() {
        voiceSessionActive = true;
        voiceSessionRequestId += 1;
        return voiceSessionRequestId;
    };

    const clearVoiceSession = function() {
        voiceSessionActive = false;
        voiceSessionRequestId += 1;
    };

    const isCurrentVoiceSessionRequest = function(requestId) {
        return voiceSessionActive && requestId === voiceSessionRequestId;
    };

    const getVoicePanelButtonLabel = function(active) {
        const btn = UI.getElements().voiceStartBtn;
        if (!btn) {
            return active ? 'End voice session' : 'Start voice chat';
        }
        if (active) {
            return btn.dataset.stopLabel || 'End voice session';
        }
        return btn.dataset.startLabel || btn.textContent.trim() || 'Start voice chat';
    };

    const isVoiceChatAvailable = function() {
        const root = UI.getElements().root || document.getElementById('local-ai-course-assistant');
        return canUseRealtimeVoiceChat(root) || canUseLegacyVoiceChat(root);
    };

    /**
     * Refresh the copy and CTA state in the voice panel.
     */
    const syncVoicePanel = function() {
        const root = UI.getElements().root || document.getElementById('local-ai-course-assistant');
        if (!root) {
            return;
        }
        const available = isVoiceChatAvailable();
        const sessionActive = hasActiveVoiceSession();
        let contextKey = currentPageTitle ? 'chat:voicepanel_start_page' : 'chat:voicepanel_start_generic';
        if (sessionActive) {
            contextKey = currentPageTitle ? 'chat:voicepanel_open_page' : 'chat:voicepanel_open_generic';
        }
        const contextText = uiTextNow(contextKey, currentPageTitle || undefined);
        let status = uiTextNow('chat:voicepanel_status_ready');
        if (sessionActive && !Voice.isConnected() && !Live.isConnected()) {
            status = uiTextNow('chat:voicepanel_status_starting');
        } else if (Voice.isConnected() || Live.isConnected()) {
            status = uiTextNow('chat:voicepanel_status_live');
        } else if (!isVoiceFeatureEnabled(root)) {
            status = uiTextNow('chat:voice_err_not_enabled');
        } else if (!hasVoiceInputEnvironment()) {
            status = uiTextNow('chat:voicepanel_status_https');
        } else if (!hasAudioPlaybackSupport()) {
            status = uiTextNow('chat:voice_err_playback_unavailable');
        } else if (!isRealtimeVoicePreferred(root) && !supportsLegacyVoiceFlow()) {
            status = uiTextNow('chat:voice_err_speech_input');
        }
        UI.configureVoicePanel({
            text: contextText,
            status: status,
            buttonText: getVoicePanelButtonLabel(sessionActive),
            disabled: sessionActive ? false : !available,
            active: sessionActive,
        });
    };

    const stopActiveVoiceSession = function() {
        clearVoiceSession();
        if (Voice.isConnected()) {
            Voice.disconnect();
        }
        Live.disconnect();
        teardownVoiceSessionUi();
    };

    /**
     * Build the server request context for a Realtime voice session.
     *
     * @param {HTMLElement|null} root
     * @returns {Object}
     */
    const getRealtimeVoiceRequestContext = function(root) {
        root = root || UI.getElements().root || document.getElementById('local-ai-course-assistant');

        let coachingStyle = '';
        let firstGen = false;
        try {
            coachingStyle = localStorage.getItem('aica_coaching_style') || '';
        } catch (e) { /**/ }
        try {
            firstGen = localStorage.getItem('aica_firstgen') === '1';
        } catch (e) { /**/ }

        return {
            lang: Speech.getLang() || '',
            // Voice cannot ask a question in chat, so a saved language is pinned.
            langsource: Speech.getLangSource() === 'saved' ? 'pinned' : '',
            pageId: currentPageId || 0,
            pageTitle: currentPageTitle || '',
            pageHeading: getContextDebugHeading() || (root ? (root.dataset.serverPageHeading || '') : ''),
            clientTitle: document.title || (root ? (root.dataset.serverPageTitle || '') : ''),
            modName: root ? (root.dataset.modname || '') : '',
            coachingStyle: coachingStyle,
            firstGen: firstGen,
            completion: root ? (parseInt(root.dataset.completionpct, 10) || 0) : 0,
        };
    };

    /**
     * Refresh the compact History tab from the server.
     *
     * @param {boolean} showError
     */
    const refreshConversationHistory = function(showError) {
        if (historyRefreshPending) {
            return;
        }
        historyRefreshPending = true;
        const refreshBtn = UI.getElements().historyRefreshBtn;
        if (refreshBtn) {
            refreshBtn.disabled = true;
        }
        Repo.getHistory(courseId).then(function(result) {
            setConversationHistory(result && result.messages ? result.messages : []);
            return;
        }).catch(function() {
            UI.renderHistoryPanel(conversationHistory);
            if (showError) {
                notify('chat:history_refresh_failed', 'error');
            }
        }).then(function() {
            historyRefreshPending = false;
            if (refreshBtn) {
                refreshBtn.disabled = false;
            }
        });
    };

    /** @type {string[]} Custom chips from the most recent reply, shown again on return to chat. */
    let lastChatChips = [];

    /**
     * Show the conversation starters and, below the last message, the custom
     * chips the most recent reply offered. Used whenever the learner comes back
     * to the chat from another part of SOLA (voice, history, progress, a quiz or
     * study panel, reset), so the default chips and the latest custom chips are
     * both there.
     */
    const showStartersWithChips = function() {
        UI.showStarters();
        if (lastChatChips.length && !sending) {
            UI.showSuggestions(lastChatChips, handleSuggestionClick);
        }
    };

    /**
     * Switch the footer mode and clean up conflicting UI state.
     *
     * @param {string} mode
     * @param {{force?:boolean,refreshHistory?:boolean}} options
     */
    const setBottomMode = function(mode, options) {
        options = options || {};
        const normalized = ['chat', 'voice', 'history', 'progress'].indexOf(mode) !== -1 ? mode : 'chat';
        if (normalized === activeBottomMode && !options.force) {
            if (normalized === 'history' && options.refreshHistory) {
                refreshConversationHistory(false);
            }
            if (normalized === 'progress') {
                hydrateMasteryDashboard();
            }
            // Re-clicking Chat tab shows conversation starters.
            if (normalized === 'chat') {
                showStartersWithChips();
            }
            return;
        }

        if (normalized !== 'voice') {
            clearVoiceSession();
            if (Voice.isConnected()) {
                Voice.disconnect();
            }
            Live.disconnect();
            UI.clearSuggestions();
            UI.hideVoiceOverlay();
        }

        UI.hideTopicPicker();
        UI.hideQuizSetup();
        if (quizModeActive) {
            quizModeActive = false;
            const root = UI.getElements().root;
            const quizBtn = root ? root.querySelector('.local-ai-course-assistant__btn-quiz') : null;
            setQuizBtnActive(quizBtn, false);
        }

        const previousMode = activeBottomMode;
        activeBottomMode = normalized;
        UI.setBottomMode(normalized);

        // Re-clicking the Chat tab (force=true) and coming back to it from voice,
        // history or progress both show the starters and the latest custom chips.
        if (normalized === 'chat' && (options.force || previousMode !== 'chat')) {
            showStartersWithChips();
        }
        if (normalized === 'voice') {
            syncVoicePanel();
        } else if (normalized === 'history') {
            UI.renderHistoryPanel(conversationHistory);
            if (options.refreshHistory) {
                refreshConversationHistory(false);
            }
        } else if (normalized === 'progress') {
            hydrateMasteryDashboard();
        }
    };

    /**
     * Initialize the chat module.
     */
    const init = function() {
        const root = document.getElementById('local-ai-course-assistant');
        if (!root) {
            return;
        }

        courseId = parseInt(root.dataset.courseid, 10);
        sessKey = root.dataset.sesskey;
        sseUrl = root.dataset.sseurl;
        firstName = root.dataset.firstname || '';
        customGreeting = root.dataset.chatGreeting || '';

        // Accessibility (v3.9.21): apply persisted localStorage prefs at
        // boot so dyslexia font and high contrast survive page navigation.
        try {
            if (localStorage.getItem('aica_a11y_dyslexia') === '1') {
                root.classList.add('aica-dyslexia-font');
            }
            if (localStorage.getItem('aica_a11y_contrast') === '1') {
                root.classList.add('aica-high-contrast');
            }
        } catch (e) { /**/ }
        courseName = root.dataset.coursename || '';
        currentPageId = parseInt(root.dataset.currentPageId, 10) || 0;
        currentPageTitle = root.dataset.currentPageTitle || '';
        quizLocked = root.dataset.quizLocked === '1';
        attemptLocked = root.dataset.attemptLocked === '1';
        attemptLockedNotice = root.dataset.attemptLockedNotice || '';

        // Fallbacks for themes/pages where Moodle does not populate PAGE->cm in the footer hook.
        if (!currentPageId && document.body) {
            var cmidMatch = document.body.className.match(/(?:^|\s)cmid-(\d+)(?:\s|$)/);
            if (cmidMatch) {
                currentPageId = parseInt(cmidMatch[1], 10) || 0;
                if (currentPageId) {
                    root.dataset.currentPageId = String(currentPageId);
                }
            }
        }
        // The "Generate flashcards from this page" starter is guaranteed to
        // fail without a module page: generate_flashcards returns
        // no_page_content for cmid 0, and course home pages have no cmid. A
        // starter that always errors is worse than an absent one.
        if (!currentPageId) {
            root.querySelectorAll('.local-ai-course-assistant__starter[data-starter="generate-flashcards"]')
                .forEach(function(btn) { btn.hidden = true; });
        }
        if (!currentPageTitle) {
            currentPageTitle = getContextDebugHeading() || root.dataset.serverPageTitle || '';
            if (currentPageTitle) {
                root.dataset.currentPageTitle = currentPageTitle;
            }
        }
        if (!root.dataset.modname && document.body) {
            var modTypeMatch = document.body.className.match(/(?:^|\s)cm-type-([a-z0-9_]+)(?:\s|$)/i);
            if (modTypeMatch) {
                root.dataset.modname = modTypeMatch[1].toLowerCase();
            }
        }

        // Parse quiz topics from data attribute.
        try {
            const raw = root.dataset.quizTopics;
            if (raw) { quizTopics = JSON.parse(raw); }
        } catch (e) { quizTopics = []; }

        // Parse learning objectives and module titles.
        try {
            const raw = root.dataset.learningObjectives;
            if (raw) { learningObjectives = JSON.parse(raw); }
        } catch (e) { learningObjectives = []; }
        try {
            const raw = root.dataset.moduleTitles;
            if (raw) { moduleTitles = JSON.parse(raw); }
        } catch (e) { moduleTitles = []; }

        UI.initUI(root);
        initContextDebug(root);
        bindEvents();
        bindPersonalizationControl(root);
        imageCtl = ImageInput.init(root, {input: UI.getElements().input || null});
        syncComposerLlmControls(root);
        initSpeech();
        syncVoicePanel();
        preloadUiStrings().then(syncVoicePanel);
        UI.setModeButtonsEnabled(!quizLocked && !attemptLocked);
        // Both locks, not just attemptLocked. quizLocked is the per-quiz
        // assistance level `hidden`, and it is set on a quiz's VIEW page as well
        // as its attempt page, so a learner can have quizLocked true and
        // attemptLocked false: no attempt is in progress yet.
        //
        // Disabling here, before any open, is what stops the focus defect rather
        // than any guard later. handleToggle disables the input AFTER the drawer
        // opens, and disabling the element that currently has focus makes the
        // browser drop focus to <body>. attemptLocked was already covered here;
        // quizLocked was not, so on a hidden-level quiz view page the first open
        // focused an enabled input and then lost it.
        //
        // handleSend refuses both flags anyway, so the input now matches what
        // the server will do. The setInputEnabled(false) calls in handleToggle
        // become no-ops, which is harmless.
        if (attemptLocked || quizLocked) {
            UI.setInputEnabled(false);
            // The practice-quiz button is not a mode button, so setModeButtons
            // does not reach it. Left live it is the same self-contradicting
            // surface -- everything grey except the one control that starts an
            // AI call the server is about to refuse.
            UI.setQuizButtonEnabled(false);
        }
        setBottomMode('chat', {force: true});
        // Cache English starter labels before any language update overwrites them.
        root.querySelectorAll('.local-ai-course-assistant__starter').forEach(function(btn) {
            var span = btn.querySelector('span:not(.aica-starter-icon)');
            if (span) {
                btn.dataset.labelEn = span.textContent.trim();
            }
        });
        // Tag widget DOM with data-i18n-* attributes, then apply the current
        // language. Ships via CDN so production on an older plugin version
        // still gets runtime UI translation without a plugin reinstall.
        tagI18nElements(root);
        var initialLang = Speech.getLang ? Speech.getLang() : '';
        if (initialLang && initialLang !== 'en') {
            applyI18n(initialLang);
            // Also on demand: a language restored from storage at init produces
            // no change event, so the panel would otherwise open untranslated.
            const helpBtnEl = document.querySelector('.local-ai-course-assistant__btn-help');
            if (helpBtnEl) {
                helpBtnEl.addEventListener('click', function() {
                    applyHelpPanelI18n(Speech.getLang ? Speech.getLang() : initialLang);
                });
            }
        }
        initLanguage();
        if (root.dataset.introDismissed === '1') {
            try {
                localStorage.setItem(INTRO_DISMISSED_KEY, '1');
            } catch (e) { /**/ }
        }        // First-ever visit: pulse the toggle to attract attention, but keep
        // the drawer closed until the user opens it.
        try {
            if (!isIntroDismissed(root)) {
                var toggleEl = document.getElementById('local-ai-course-assistant-toggle');
                if (toggleEl) {
                    toggleEl.classList.add('aica-first-visit');
                }
            }
        } catch (e) {
            // localStorage may be unavailable.
        }
    };

    /**
     * Initialize speech input/output UI.
     * Hides the mic button if STT is not supported.
     */
    const initSpeech = function() {
        UI.setMicVisible(Speech.isSTTSupported());
    };

    /**
     * Show the language SOLA will use: the saved one, else the browser's.
     */
    const initLanguage = function() {
        // English Lock: if active, force English and skip auto-detection.
        var rootEl = document.getElementById('local-ai-course-assistant');
        if (rootEl && rootEl.dataset.englishLock === '1') {
            Speech.setForcedLang('en');
            UI.setLangLabel('English (Locked)');
            return;
        }

        const stored = Speech.getLang();

        if (stored) {
            // Already has a saved preference -- update the label and starter texts.
            const info = Speech.getLangInfo(stored);
            if (info) {
                UI.setLangLabel(info.name);
                updateStarterTexts(stored);
            }
            return;
        }

        // Nothing saved: follow the browser's language for the label and the
        // starters, but do not save it. Saving made the browser's guess look
        // like a choice the learner had made, which SOLA then asked them to
        // confirm changing.
        const detected = Speech.getLang();
        if (detected) {
            const info = Speech.getLangInfo(detected);
            if (info) {
                UI.setLangLabel(info.name);
                updateStarterTexts(detected);
                return;
            }
        }

        // No language set -- show English label so chip is always meaningful.
        UI.setLangLabel('English');
    };

    /**
     * Update conversation starter button text to match the selected language.
     * Resets to the original English server-rendered text when langCode is null.
     *
     * @param {string|null} langCode ISO 639-1 code, or null for English
     */
    const updateStarterTexts = function(langCode) {
        const rootEl = document.getElementById('local-ai-course-assistant');
        if (!rootEl) {
            return;
        }
        const labels = Speech.getStarterLabels(langCode);
        const keyMap = {
            'help-page':    labels ? labels.helpPage     : null,
            'quiz':         labels ? labels.quiz         : null,
            'study-plan':   labels ? labels.studyPlan    : null,
            'ask-anything': labels ? labels.askAnything  : null,
            'review-practice': labels ? labels.reviewPractice : null,
            'ai-project-coach':   labels ? labels.aiProjectCoach   : null,
            'focus-next':         labels ? labels.focusNext         : null,
            'ell-practice':       labels ? labels.ellPractice       : null,
            'ell-pronunciation':  labels ? labels.ellPronunciation  : null,
            // Legacy starter keys.
            'explain':      labels ? labels.helpPage     : null,
            'key-concepts': labels ? labels.helpPage     : null,
            'ai-coach':     labels ? labels.askAnything  : null,
            'quick-study':  labels ? labels.reviewPractice : null,
            'help-lesson':  labels ? labels.helpPage     : null,
            'help-me':      labels ? labels.helpMe       : null,
        };
        rootEl.querySelectorAll('.local-ai-course-assistant__starter').forEach(function(btn) {
            var span = btn.querySelector('span:not(.aica-starter-icon)');
            if (!span) {
                return;
            }
            if (btn.dataset.builtin !== '1') {
                // Custom (non-built-in) starters keep their admin-configured label.
                span.textContent = btn.dataset.labelEn || span.textContent;
                return;
            }
            if (btn.dataset.personalized === '1') {
                // focus-next when mastery is on: the server rendered the
                // learner's weakest objective into the label. A generic
                // translation would be a downgrade, so leave it as rendered.
                return;
            }
            const text = keyMap[btn.dataset.starter];
            if (text) {
                span.textContent = text;
            } else {
                // Reset to English (stored in data-label-en during init).
                span.textContent = btn.dataset.labelEn || span.textContent;
            }
        });
    };

    /**
     * Walk known widget elements and attach data-i18n-* attributes so
     * applyI18n() can retranslate them later. Runs once on init.
     *
     * Why this exists in JS instead of the mustache template: the CDN bundle
     * ships JS only. Tagging in JS means production on an older plugin
     * version still gets runtime retranslation via a CDN update.
     *
     * @param {HTMLElement} root Widget root element
     */
    const tagI18nElements = function(root) {
        if (!root) {
            return;
        }

        const $ = function(sel) { return root.querySelector(sel); };
        const $$ = function(sel) { return root.querySelectorAll(sel); };

        const setText = function(el, key) {
            if (el) { el.setAttribute('data-i18n-key', key); }
        };
        const setTextNode = function(el, key) {
            if (el) { el.setAttribute('data-i18n-text-node', key); }
        };
        const setTitle = function(el, key) {
            if (el) { el.setAttribute('data-i18n-title', key); }
        };
        const setAria = function(el, key) {
            if (el) { el.setAttribute('data-i18n-aria', key); }
        };
        const setPh = function(el, key) {
            if (el) { el.setAttribute('data-i18n-ph', key); }
        };
        const setDataAttr = function(el, attrName, key) {
            if (el) { el.setAttribute('data-i18n-attr-' + attrName, key); }
        };
        const setShortname = function(el, key) {
            if (el) {
                el.setAttribute('data-i18n-key', key);
                el.setAttribute('data-i18n-param', 'shortname');
            }
        };

        // Toggle button (floating avatar).
        setTitle(document.getElementById('local-ai-course-assistant-toggle'), 'open');

        // Close-toggle button (inside drawer).
        const closeToggle = document.getElementById('local-ai-course-assistant-close-toggle');
        setTitle(closeToggle, 'close');
        setAria(closeToggle, 'close');

        // Header action buttons.
        $$('.local-ai-course-assistant__btn-close').forEach(function(el) {
            setTitle(el, 'close');
            setAria(el, 'close');
        });
        $$('.local-ai-course-assistant__btn-avatar').forEach(function(el) {
            setTitle(el, 'change_avatar');
            setAria(el, 'change_avatar');
        });
        $$('.local-ai-course-assistant__btn-settings-panel').forEach(function(el) {
            setTitle(el, 'settings_panel');
            setAria(el, 'settings_panel');
        });
        $$('.local-ai-course-assistant__btn-clear').forEach(function(el) {
            setTitle(el, 'clear');
            setAria(el, 'clear');
        });
        $$('.local-ai-course-assistant__btn-reset').forEach(function(el) {
            // Home button brings back the conversation-starter chips (it does
            // not clear the chat); label it as such — "Start over" read as a wipe.
            setTitle(el, 'starters_label');
            setAria(el, 'starters_label');
        });

        // Language banner.
        const langAccept = $('.local-ai-course-assistant__lang-accept');
        setAria(langAccept, 'language_switch');
        setText(langAccept, 'lang_switch');
        const langDismiss = $('.local-ai-course-assistant__lang-dismiss');
        setAria(langDismiss, 'language_dismiss');
        setText(langDismiss, 'lang_dismiss');

        // Starters overlay container (individual starter labels handled by updateStarterTexts).
        setAria($('.local-ai-course-assistant__starters'), 'starters_label');

        // Each built-in starter's title= tooltip. The chip LABEL is retranslated
        // by updateStarterTexts(); its help text was never retranslated at all,
        // so a learner who switched the drawer to Spanish got Spanish labels
        // with English tooltips. Custom starters keep their admin-authored
        // description -- there is nothing to translate it to.
        $$('.local-ai-course-assistant__starter').forEach(function(el) {
            if (el.dataset.builtin !== '1' || !el.dataset.starter) {
                return;
            }
            setTitle(el, 'starter_desc_' + el.dataset.starter.replace(/-/g, '_'));
        });

        // Voice mode card.
        setText($('.aica-mode-card--voice .aica-mode-card__eyebrow'), 'mode_voice');
        setShortname($('.aica-mode-card--voice .aica-mode-card__title'), 'voice_panel_title');
        setText($('.aica-mode-card--voice .aica-mode-card__text'), 'voice_copy');
        setText($('.aica-mode-card--voice .aica-mode-card__status'), 'voice_ready');
        const voiceStart = $('.aica-voice-panel__start');
        if (voiceStart) {
            setText(voiceStart, 'voice_start');
            setDataAttr(voiceStart, 'start-label', 'voice_start');
            setDataAttr(voiceStart, 'stop-label', 'voice_end');
        }

        // History / Notes panel.
        setText($('.aica-history-panel__eyebrow'), 'mode_history');
        setText($('.aica-history-panel__title'), 'history_title');
        setText($('.aica-history-panel__refresh'), 'history_refresh');
        setText($('.aica-history-panel__subtitle'), 'history_subtitle');
        setAria($('.aica-history-panel__views'), 'history_views_label');
        setText($('.aica-history-panel__view[data-history-view="saved"]'), 'history_view_saved');
        setText($('.aica-history-panel__view[data-history-view="recent"]'), 'history_view_recent');
        const historyPanel = $('.local-ai-course-assistant__history-panel');
        if (historyPanel) {
            setDataAttr(historyPanel, 'empty-label', 'history_empty');
            setDataAttr(historyPanel, 'recent-subtitle', 'history_subtitle');
            setDataAttr(historyPanel, 'saved-subtitle', 'history_saved_subtitle');
            setDataAttr(historyPanel, 'saved-empty-label', 'history_saved_empty');
            setDataAttr(historyPanel, 'you-label', 'you');
        }

        // Input composer.
        const input = $('.local-ai-course-assistant__input');
        setPh(input, 'placeholder');
        setAria(input, 'placeholder');
        $$('.local-ai-course-assistant__composer-select-wrap').forEach(function(wrap) {
            const label = wrap.querySelector('.local-ai-course-assistant__composer-select-label');
            const select = wrap.querySelector('select');
            const isProvider = !!wrap.querySelector('.local-ai-course-assistant__composer-select--provider');
            if (label) { setText(label, isProvider ? 'llm_label' : 'llm_model_label'); }
            if (select) { setAria(select, isProvider ? 'llm_provider_select' : 'llm_model_select'); }
        });
        $$('.local-ai-course-assistant__btn-mic').forEach(function(el) {
            setTitle(el, 'mic');
            setAria(el, 'mic');
        });
        $$('.local-ai-course-assistant__btn-send').forEach(function(el) {
            setTitle(el, 'send');
            setAria(el, 'send');
        });

        // Footer feedback buttons (SVG + text siblings; use text-node to preserve SVG).
        setTextNode($('.local-ai-course-assistant__footer-usertesting-link'), 'footer_usertesting');
        // Only retranslate the feedback label when no admin override is set; a
        // custom label is rendered server-side and must survive language switches.
        if (!(root.dataset && root.dataset.feedbacklabel)) {
            setTextNode($('.local-ai-course-assistant__footer-feedback-link'), 'footer_feedback');
        }

        // Bottom nav tabs.
        setAria($('.local-ai-course-assistant__bottom-nav'), 'mode_nav');
        setText($('.local-ai-course-assistant__mode-btn[data-mode="chat"] .local-ai-course-assistant__mode-label'), 'mode_chat');
        setText($('.local-ai-course-assistant__mode-btn[data-mode="voice"] .local-ai-course-assistant__mode-label'), 'mode_voice');
        setText($('.local-ai-course-assistant__mode-btn[data-mode="history"] .local-ai-course-assistant__mode-label'), 'mode_history');
        setText($('.local-ai-course-assistant__mode-btn[data-mode="progress"] .local-ai-course-assistant__mode-label'), 'mode_progress');
    };

    /**
     * Retranslate every tagged widget element into the given language.
     * Reads translations from the I18nStrings bundle and falls back to
     * English when a key is missing for the target language.
     *
     * @param {string|null} langCode ISO 639-1 code, or null for English
     */
    /** @type {boolean} True once the help panel has been retranslated at least once. */
    let helpI18nApplied = false;

    /**
     * The brand-token map the server put on the widget root (data-brandtokens),
     * e.g. {"tutorshort": "Atlas", "tutorname": "...", ...}. Empty when absent.
     *
     * @param {HTMLElement|null} root The widget root element.
     * @return {Object<string, string>} Token name to configured value.
     */
    const brandTokensOf = function(root) {
        if (!root) {
            return {};
        }
        try {
            const map = JSON.parse(root.dataset.brandtokens || '{}');
            return (map && typeof map === 'object') ? map : {};
        } catch (e) {
            return {};
        }
    };

    /**
     * The configured short product name, from the widget root.
     *
     * @param {HTMLElement|null} root The widget root element.
     * @return {string} The short name ('SOLA' only when the root carries none).
     */
    const brandShortName = function(root) {
        return (root && root.dataset.shortname) || brandTokensOf(root).tutorshort || 'SOLA';
    };

    /**
     * Resolve a bundled translation against the configured brand: EVERY {$a}
     * becomes the short name and every [[token]] its configured value. Shared
     * by applyI18n and applyHelpPanelI18n so the two can't drift apart.
     *
     * @param {string} str The string to resolve (falsy values pass through).
     * @param {HTMLElement|null} root The widget root element.
     * @return {string} The resolved string.
     */
    const resolveBrandText = function(str, root) {
        if (!str) {
            return str;
        }
        const brand = brandTokensOf(root);
        let outstr = String(str).split('{$a}').join(brandShortName(root));
        Object.keys(brand).forEach(function(tok) {
            outstr = outstr.split('[[' + tok + ']]').join(String(brand[tok]));
        });
        return outstr;
    };

    /**
     * Retranslate the help panel into the language chosen inside the widget.
     *
     * The panel is rendered server-side in the PAGE language -- partly via
     * {{#str}}, partly pre-rendered in hook_callbacks for the strings carrying a
     * brand name. Neither updates when the learner switches language in the
     * widget, because nothing reloads the page, so the panel sat in the page
     * language while every tagged element around it switched (reported after
     * v7.4.1).
     *
     * It cannot be fixed by asking the server for the strings: PARAM_LANG
     * rejects any language whose pack is not installed, and these sites install
     * only en and en_us. Verified on staging -- core_get_strings with lang 'es'
     * returns "Invalid parameter value detected". The plugin's own 46 lang files
     * hold the translations, so they travel in a generated module instead.
     *
     * That module is ~108KB, so it is required lazily: a page load that never
     * opens Help and never switches language pays nothing.
     *
     * @param {string|null} langCode ISO 639-1 code, or null/'en' for English
     * @return {void}
     */
    const applyHelpPanelI18n = function(langCode) {
        const root = document.getElementById('local-ai-course-assistant');
        if (!root) {
            return;
        }
        const panel = root.querySelector('.aica-help-panel');
        if (!panel) {
            return;
        }
        const targets = panel.querySelectorAll('[data-help-key]');
        if (!targets.length) {
            // Older template without the tags: leave the server-rendered text
            // alone rather than blanking the panel.
            return;
        }
        const lang = (langCode || 'en').substring(0, 2).toLowerCase();
        // Nothing to do for English unless we already replaced the text once,
        // in which case switching back has to restore it.
        if (lang === 'en' && !helpI18nApplied) {
            return;
        }

        require(['local_ai_course_assistant/i18n_help'], function(HelpI18n) {
            const resolve = function(str) {
                return resolveBrandText(str, root);
            };

            targets.forEach(function(el) {
                const key = el.getAttribute('data-help-key');
                let str = HelpI18n.get(lang, key);
                if (!str) {
                    return;
                }
                const extra = el.getAttribute('data-help-key-extra');
                if (extra) {
                    const tail = HelpI18n.get(lang, extra);
                    if (tail) {
                        str += ' ' + tail;
                    }
                }
                str = resolve(str);
                // Written as HTML only where the lang string genuinely carries
                // markup (strong tags), and only ever from a lang string --
                // never from anything a learner supplied.
                if (el.getAttribute('data-help-html') === '1') {
                    el.innerHTML = str;
                } else {
                    el.textContent = str;
                }
            });
            helpI18nApplied = true;
            return null;
        });
    };

    const applyI18n = function(langCode) {
        const root = document.getElementById('local-ai-course-assistant');
        if (!root) {
            return;
        }
        const lang = (langCode || 'en').substring(0, 2).toLowerCase();

        // Every {$a} and every [[token]] resolves to the configured brand, so a
        // rebranded site never sees the default short name in a tooltip.
        const resolve = function(key) {
            return resolveBrandText(I18nStrings.get(lang, key), root);
        };

        root.querySelectorAll('[data-i18n-key]').forEach(function(el) {
            const str = resolve(el.getAttribute('data-i18n-key'));
            if (str) { el.textContent = str; }
        });

        root.querySelectorAll('[data-i18n-text-node]').forEach(function(el) {
            const str = resolve(el.getAttribute('data-i18n-text-node'));
            if (!str) { return; }
            let replaced = false;
            for (let i = 0; i < el.childNodes.length; i++) {
                const node = el.childNodes[i];
                if (node.nodeType === 3) {
                    const trimmed = node.nodeValue.replace(/^\s+|\s+$/g, '');
                    if (trimmed.length > 0) {
                        node.nodeValue = ' ' + str;
                        replaced = true;
                        break;
                    }
                }
            }
            if (!replaced) {
                el.appendChild(document.createTextNode(' ' + str));
            }
        });

        root.querySelectorAll('[data-i18n-title]').forEach(function(el) {
            const str = resolve(el.getAttribute('data-i18n-title'));
            if (str) { el.title = str; }
        });

        root.querySelectorAll('[data-i18n-aria]').forEach(function(el) {
            const str = resolve(el.getAttribute('data-i18n-aria'));
            if (str) { el.setAttribute('aria-label', str); }
        });

        root.querySelectorAll('[data-i18n-ph]').forEach(function(el) {
            const str = resolve(el.getAttribute('data-i18n-ph'));
            if (str) { el.placeholder = str; }
        });

        // Arbitrary data-* attribute targets (history panel + voice start button).
        [
            root.querySelector('.local-ai-course-assistant__history-panel'),
            root.querySelector('.aica-voice-panel__start'),
        ].forEach(function(el) {
            if (!el) { return; }
            for (let i = 0; i < el.attributes.length; i++) {
                const attr = el.attributes[i];
                if (attr.name.indexOf('data-i18n-attr-') === 0) {
                    const targetAttr = 'data-' + attr.name.substring(15);
                    const str = resolve(attr.value);
                    if (str) { el.setAttribute(targetAttr, str); }
                }
            }
        });
    };

    /**
     * Update UI text elements when language changes. Retranslates every
     * tagged widget element and shows a brief notification.
     *
     * @param {string|null} langCode ISO 639-1 code, or null for English
     */
    const updateUiTextsForLang = function(langCode) {
        applyI18n(langCode);
        applyHelpPanelI18n(langCode);

        if (langCode && langCode !== 'en') {
            var langInfo = Speech.getLangInfo(langCode);
            var langName = langInfo ? langInfo.name : langCode;
            notify('chat:language_set', 'info', {language: langName});
        }
    };

    /**
     * Bind all event handlers.
     */
    const bindEvents = function() {
        const els = UI.getElements();

        // Toggle button.
        els.toggle.addEventListener('click', handleToggle);

        // Close button.
        els.closeBtn.addEventListener('click', function() {
            UI.closeDrawer();
        });

        if (els.closeToggle) {
            els.closeToggle.addEventListener('click', function() {
                UI.closeDrawer();
            });
        }

        // Send button.
        els.sendBtn.addEventListener('click', handleSend);

        // Input events.
        //
        // Guarded, and delegated as well, because of a staging report that Enter
        // did not send while the arrow button did. That pair of symptoms has
        // exactly one shape: els.input was null, the unguarded addEventListener
        // below threw, and every binding AFTER this point was silently lost --
        // the send button binds three lines earlier and so survived. The handler
        // itself has been correct since the initial commit and is present in the
        // shipped bundle, so the wiring is the only thing left that can fail.
        //
        // The root cause was not reproducible off staging. Rather than guess,
        // this makes the failure loud instead of silent, and keeps Enter working
        // through the root even if the direct binding is ever lost.
        if (els.input) {
            els.input.addEventListener('keydown', handleInputKeydown);
            els.input.addEventListener('input', function() {
                UI.autoResizeInput();
                UI.updateSendButton();
            });
        } else if (window.console && window.console.warn) {
            window.console.warn(
                '[SOLA] composer textarea not found; Enter-to-send and auto-resize are unavailable. '
                + 'Expected .local-ai-course-assistant__input inside the widget root.'
            );
        }

        // Delegated fallback on the widget root. The root outlives any re-render
        // of the composer, so this survives what a direct binding would not.
        // Guarded against double-send when the direct binding is also live.
        if (els.root) {
            els.root.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter' || e.shiftKey || e.defaultPrevented) {
                    return;
                }
                var t = e.target;
                if (!t || !t.classList
                        || !t.classList.contains('local-ai-course-assistant__input')) {
                    return;
                }
                handleInputKeydown(e);
            });
        }

        // Clear button.
        if (els.clearBtn) {
            els.clearBtn.addEventListener('click', handleClear);
        }

        // Mic button (STT).
        if (els.micBtn) {
            els.micBtn.addEventListener('click', handleMic);
        }

        if (els.modeButtons && els.modeButtons.forEach) {
            els.modeButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    setBottomMode(btn.dataset.mode, {
                        force: btn.dataset.mode === activeBottomMode,
                        refreshHistory: btn.dataset.mode === 'history',
                    });
                });
            });
        }

        if (els.voiceStartBtn) {
            els.voiceStartBtn.addEventListener('click', function() {
                setBottomMode('voice', {force: true});
                if (hasActiveVoiceSession()) {
                    stopActiveVoiceSession();
                    return;
                }
                handlePracticeSpeaking();
            });
        }

        if (els.historyRefreshBtn) {
            els.historyRefreshBtn.addEventListener('click', function() {
                refreshConversationHistory(true);
            });
        }

        // Language chip -- opens compact language picker.
        if (els.langBtn) {
            els.langBtn.addEventListener('click', function() {
                var lockRoot = document.getElementById('local-ai-course-assistant');
                if (lockRoot && lockRoot.dataset.englishLock === '1') {
                    notify('chat:language_locked', 'info');
                    return;
                }
                UI.showLangPicker(
                    Speech.SUPPORTED_LANGS,
                    Speech.getLang(),
                    function(code, name) {
                        if (code) {
                            Speech.setLang(code);
                        } else {
                            Speech.clearLang();
                        }
                        UI.setLangLabel(name);
                        updateStarterTexts(code);
                        // Update UI text elements for the new language.
                        updateUiTextsForLang(code);
                    }
                );
            });
        }

        // Voice starter button (mic button inside the starters overlay).
        const starterVoiceBtn = els.root ? els.root.querySelector('.aica-starter-voice__btn') : null;
        if (starterVoiceBtn) {
            starterVoiceBtn.addEventListener('click', handleMic);
        }

        // Settings panel button (gear icon) -- opens language / avatar / voice settings.
        const settingsPanelBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-settings-panel') : null;
        if (settingsPanelBtn) {
            settingsPanelBtn.addEventListener('click', handleSettingsPanel);
        }

        // v5.9.0 — Learning path map panel + next-course nudge banner.
        const pathBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-path') : null;
        if (pathBtn) {
            pathBtn.addEventListener('click', function() {
                PathMap.toggle(els.root, courseId);
            });
        }
        const pathCloseBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-path-close') : null;
        if (pathCloseBtn) {
            pathCloseBtn.addEventListener('click', function() {
                PathMap.close(els.root);
            });
        }
        const nudge = els.root ? els.root.querySelector('.local-ai-course-assistant__path-nudge') : null;
        if (nudge) {
            // Respect a prior dismissal for this course.
            try {
                if (window.localStorage.getItem('aica_path_nudge_' + courseId) === '1') {
                    nudge.hidden = true;
                }
            } catch (e) {
                // localStorage unavailable (private mode) — leave the banner visible.
            }
            const nudgePathBtn = nudge.querySelector('.local-ai-course-assistant__btn-nudge-path');
            if (nudgePathBtn) {
                nudgePathBtn.addEventListener('click', function() {
                    PathMap.open(els.root, courseId);
                });
            }
            const nudgeDismissBtn = nudge.querySelector('.local-ai-course-assistant__btn-nudge-dismiss');
            if (nudgeDismissBtn) {
                nudgeDismissBtn.addEventListener('click', function() {
                    nudge.hidden = true;
                    try {
                        window.localStorage.setItem('aica_path_nudge_' + courseId, '1');
                    } catch (e) {
                        // Ignore: dismissal just will not persist across reloads.
                    }
                });
            }
        }
        const debugBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-debug') : null;
        if (debugBtn) {
            debugBtn.addEventListener('click', handleContextDebugToggle);
        }
        const debugCopyBtn = els.root ? els.root.querySelector('.aica-debug-panel__copy') : null;
        if (debugCopyBtn) {
            debugCopyBtn.addEventListener('click', handleContextDebugCopy);
        }
        const debugCloseBtn = els.root ? els.root.querySelector('.aica-debug-panel__close') : null;
        if (debugCloseBtn) {
            debugCloseBtn.addEventListener('click', handleContextDebugToggle);
        }
        const debugRefreshBtn = els.root ? els.root.querySelector('.aica-debug-panel__refresh') : null;
        if (debugRefreshBtn) {
            debugRefreshBtn.addEventListener('click', refreshContextDebug);
        }

        // Voice mode button (header shortcut -- triggers Practice Speaking / Option B).
        const voiceBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-voice') : null;
        if (voiceBtn) {
            voiceBtn.addEventListener('click', function() {
                handlePracticeSpeaking();
            });
        }

        // Talking avatar header toggle. Opens or closes an iframe surface fed
        // by the start_avatar_session external service.
        const avatarBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-talking-avatar') : null;
        if (avatarBtn) {
            avatarBtn.addEventListener('click', function() {
                UI.toggleTalkingAvatar(courseId, navigator.language ? navigator.language.split('-')[0] : 'en');
            });
        }

        // Feedback buttons (header + footer).
        const feedbackHandler = function() {
            UI.showFeedbackPanel(function(rating, comment, deviceInfo) {
                Repo.submitFeedback(courseId, rating, comment, deviceInfo).catch(function() {
                    // Silently ignore — feedback is best-effort.
                });
            });
        };
        const feedbackBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-feedback') : null;
        if (feedbackBtn) {
            feedbackBtn.addEventListener('click', feedbackHandler);
        }
        const footerFeedbackBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__footer-feedback-link') : null;
        if (footerFeedbackBtn) {
            footerFeedbackBtn.addEventListener('click', feedbackHandler);
        }

        // User Testing button (footer).
        const utBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__footer-usertesting-link') : null;
        if (utBtn) {
            utBtn.addEventListener('click', function() {
                handleUserTesting();
            });
        }

        // Reset/home button.
        const resetBtn = els.root ? els.root.querySelector('.local-ai-course-assistant__btn-reset') : null;
        if (resetBtn) {
            resetBtn.addEventListener('click', handleReset);
        }


        // Conversation starters.
        if (els.root) {
            els.root.querySelectorAll('.local-ai-course-assistant__starter').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    handleStarter(btn.dataset.starter, btn);
                });
            });
        }

        // v4.1 / F3 — Active-learners-online indicator. Polls every 60s while
        // the tab is visible. Renders "N others studying right now" only
        // when N >= 2. Below that it stays hidden — a "0 others" badge would
        // make a learner feel more alone, not less.
        if (els.root) {
            const poller = (function() {
                const box = els.root.querySelector('.aica-active-learners');
                const text = box ? box.querySelector('.aica-active-learners__text') : null;
                if (!box || !text) {
                    return null;
                }
                let timer = null;
                const refresh = function() {
                    Repo.getActiveLearners(courseId)
                        .then(function(res) {
                            const n = res && res.count ? parseInt(res.count, 10) : 0;
                            if (n >= 2) {
                                // v4.1.1: pick the per-course or global copy
                                // based on the scope the server reports.
                                const key = (res && res.scope === 'course')
                                    ? 'active_learners:line'
                                    : 'active_learners:line_global';
                                // Fetch the template and substitute here rather than
                                // passing n as get_string's third argument. Moodle caches
                                // JS strings in localStorage keyed by id/component/lang
                                // WITHOUT the parameter, so a parameterised call can be
                                // served from that cache and skip the server entirely,
                                // yielding the raw '{$a} ...' template.
                                //
                                // That is not what bit learn.saylor.org, though. Saylor
                                // runs the standalone CDN bundle, whose core/str shim
                                // resolves only from the window.SOLA_I18N map that PHP
                                // injects and otherwise returns the key itself. Both of
                                // these keys were absent from that map, so the widget
                                // rendered a literal 'active_learners:line_global' and no
                                // string was ever requested from the server — there is no
                                // server round-trip to make in CDN mode. Fixed by listing
                                // them in hook_callbacks::get_js_strings(); keep them
                                // there, since the build check cannot see a runtime key.
                                Str.get_string(key, 'local_ai_course_assistant').then(function(tpl) {
                                    text.textContent = String(tpl).replace('{$a}', n);
                                    box.hidden = false;
                                }).catch(function() {
                                    // Never leave a half-resolved string on screen.
                                    box.hidden = true;
                                });
                            } else {
                                box.hidden = true;
                            }
                        })
                        .catch(function() { /* silent — indicator stays hidden */ });
                };
                const start = function() {
                    if (timer) { return; }
                    refresh();
                    timer = setInterval(refresh, 60000);
                };
                const stop = function() {
                    if (timer) { clearInterval(timer); timer = null; }
                };
                document.addEventListener('visibilitychange', function() {
                    if (document.visibilityState === 'hidden') { stop(); }
                    else { start(); }
                });
                start();
                return {refresh: refresh};
            })();
            // Keep reference so refresh fires when drawer reopens — feels more
            // alive than waiting for the next poll tick.
            if (poller) {
                if (els.toggle) {
                    els.toggle.addEventListener('click', function() {
                        setTimeout(poller.refresh, 100);
                    });
                }
            }
        }

        // v4.0 / M3 — Soft opt-in for the weekly mastery digest.
        // Two chips ("Yes, send me" / "No thanks") record the choice via
        // Repo.setDigestOptin and hide the banner. Once dismissed, the
        // banner does not return on subsequent page loads because the
        // server-side digest_optin_state preference is now set.
        if (els.root) {
            const optinBox = els.root.querySelector('.aica-digest-optin');
            if (optinBox) {
                const optinYes = optinBox.querySelector('.aica-digest-optin__yes');
                const optinNo  = optinBox.querySelector('.aica-digest-optin__no');
                const recordChoice = function(optin) {
                    optinBox.style.display = 'none';
                    Repo.setDigestOptin(courseId, optin ? 1 : 0)
                        .then(function() {
                            const key = optin ? 'learner_digest:optin_thanks' : 'learner_digest:optin_declined';
                            Str.get_string(key, 'local_ai_course_assistant').then(function(msg) {
                                UI.showNotification(msg, optin ? 'success' : 'info');
                            });
                        })
                        .catch(function() {
                            // Keep the banner hidden anyway — the user has
                            // expressed their choice; we just failed to
                            // persist server-side this time. Next visit
                            // will re-offer.
                        });
                };
                if (optinYes) {
                    optinYes.addEventListener('click', function() { recordChoice(true); });
                }
                if (optinNo) {
                    optinNo.addEventListener('click', function() { recordChoice(false); });
                }
            }
        }

        // Escape to close.
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && UI.isOpen()) {
                UI.closeDrawer();
            }
            // Ctrl/Cmd+Shift+C to copy conversation.
            if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === 'C' && UI.isOpen()) {
                e.preventDefault();
                handleCopy();
            }
        });
    };

    /**
     * Resolve a starter button from the current DOM.
     *
     * @param {string} starterKey
     * @returns {HTMLElement|null}
     */
    const getStarterButtonByKey = function(starterKey) {
        if (!starterKey) {
            return null;
        }
        const rootEl = document.getElementById('local-ai-course-assistant');
        if (!rootEl) {
            return null;
        }
        return rootEl.querySelector(
            '.local-ai-course-assistant__starter[data-starter="' + starterKey + '"]'
        );
    };

    /**
     * Build a prompt string for a conversation starter + chosen topic.
     *
     * @param {string} starterKey Starter key (e.g. 'help-page' | 'study-plan' | 'ask-anything')
     * @param {string} topic      Resolved topic ('' = default, '__guided__' = AI-guided)
     * @returns {string}
     */
    const buildStarterPrompt = function(starterKey, topic) {
        const isGuided = topic === '__guided__';
        const isEmpty  = !topic || topic === '';

        // Help With This Page -- combines old "Explain This" + "Key Concepts".
        if (starterKey === 'help-page' || starterKey === 'explain' || starterKey === 'help-lesson') {
            if (isGuided) {
                return 'Based on my progress and what I\'ve been asking about, which concept from ' +
                    'this course should I understand more deeply right now? Please identify it and ' +
                    'explain it clearly with examples.';
            }
            if (isEmpty) {
                const pageRef = currentPageTitle ? '"' + currentPageTitle + '"' : 'this lesson';
                return 'Help me understand ' + pageRef + '. What are the key concepts, and can you ' +
                    'explain them with examples?';
            }
            return 'Can you explain "' + topic + '" in detail? Use examples and analogies to ' +
                'make it easy to understand.';
        }

        // Key Concepts (legacy, still works if called).
        if (starterKey === 'key-concepts') {
            if (isEmpty) {
                const pageRef = currentPageTitle ? '"' + currentPageTitle + '"' : 'this course so far';
                return 'What are the most important concepts I need to master in ' + pageRef + '? Give me a clear, structured overview with brief explanations.';
            }
            return 'What are the most important concepts I need to master about "' + topic + '"? Give me a clear, structured overview with brief explanations of each.';
        }

        if (starterKey === 'study-plan') {
            if (isGuided) {
                return 'I\'d like to plan my study session. Based on my progress, what should I ' +
                    'focus on today? Please also ask me how much time I have available, then create ' +
                    'a focused study plan.';
            }
            if (isEmpty) {
                return 'I\'d like to plan my current study session. Please ask me: (1) what I want ' +
                    'to accomplish today, and (2) how much time I have available. If we\'ve discussed ' +
                    'a study plan before, build on it.';
            }
            return 'I\'d like to plan a study session focused on "' + topic + '". Please ask me ' +
                'how much time I have available, then create a focused study plan.';
        }

        // Ask Anything -- replaces old "AI Coach".
        if (starterKey === 'ask-anything' || starterKey === 'ai-coach') {
            const pageRef = currentPageTitle ? ' about "' + currentPageTitle + '"' : '';
            return 'I have a question' + pageRef + '. Can you help me? I\'d like to explore this ' +
                'topic, ask follow-up questions, and understand it better.';
        }

        if (starterKey === 'review-practice') {
            const pageRef = currentPageTitle ? ' from "' + currentPageTitle + '"' : ' from recent lessons';
            return 'I\'d like to review and practice what I\'ve been learning' + pageRef + '. ' +
                'Can you help me identify what I should review, then quiz me or walk me through ' +
                'the key points?';
        }

        if (starterKey === 'ai-project-coach') {
            return 'I\'d like help with a project or assignment for this course. Can you coach me ' +
                'through planning, structuring, and completing it? Ask me what I\'m working on first.';
        }

        // v3.9.23: Worked example with progressive fading.
        if (starterKey === 'worked-example') {
            const topicRef = currentPageTitle ? ' related to "' + currentPageTitle + '"' : '';
            return 'Walk me through a worked example' + topicRef + '. ' +
                'Show every step of the solution first, then give me a similar problem with the ' +
                'last step blank for me to fill in. After I get that one right, do another with ' +
                'the last two steps blank, and keep fading the scaffolding until I am solving ' +
                'similar problems on my own. Affirm correct steps explicitly when I get them right.';
        }

        return '';
    };

    /**
     * Handle a conversation starter button click.
     *
     * Starter behavior primarily comes from the button's data attributes.
     * Topic picker fallback is kept only for legacy starter keys.
     *
     * @param {string} starterKey
     * @param {HTMLElement=} starterBtn
     */
    const handleStarter = function(starterKey, starterBtn) {
        setBottomMode('chat', {force: true});
        UI.hideStarters();

        if (!starterBtn) {
            starterBtn = getStarterButtonByKey(starterKey);
        }

        const sendStarterPrompt = function(prompt) {
            if (!prompt) {
                return;
            }
            UI.getElements().input.value = prompt;
            UI.autoResizeInput();
            UI.updateSendButton();
            handleSend();
        };

        var starterType = 'prompt';
        var starterPrompt = '';
        if (starterBtn) {
            starterType = starterBtn.dataset.type || 'prompt';
            starterPrompt = starterBtn.dataset.prompt || '';
        }

        if (starterType === 'quiz' || starterKey === 'quiz') {
            // v7.1.1: record the press. The panel opens client-side, so without
            // this a learner who opened it and backed out left no trace, and we
            // could see what quiz generation cost but not how often the button
            // was pressed. Fire-and-forget: telemetry must not delay or block
            // the panel.
            Repo.recordQuizOpen(courseId, currentPageId || 0).catch(function() {
                return;
            });
            handleQuiz();
            return;
        }

        // v3.9.22: Generate flashcards starter — server-side AI extraction,
        // then a confirmation message in chat with a link to the review page.
        if (starterKey === 'generate-flashcards') {
            UI.appendMessage('user', 'Generate flashcards from this page');
            UI.showTypingIndicator();
            Repo.generateFlashcards(courseId, currentPageId || 0, 5)
                .then(function(res) {
                    UI.hideTypingIndicator();
                    var url = (starterBtn && starterBtn.dataset.flashcardsUrl) || '';
                    if (res && res.success && res.cards && res.cards.length) {
                        Str.get_strings([
                            {key: 'flashcards:starter_saved', component: 'local_ai_course_assistant'},
                            {key: 'flashcards:starter_open_review', component: 'local_ai_course_assistant'},
                        ]).then(function(strs) {
                            // Moodle's string cache returns raw {$a}; substitute here.
                            var msg = strs[0].replace('{$a}', String(res.cards.length))
                                + (url ? ' [' + strs[1] + '](' + url + ')' : '');
                            UI.appendMessage('assistant', msg);
                            return null;
                        }).catch(function() {
                            UI.appendMessage('assistant', 'Saved ' + res.cards.length + ' flashcards from this page.');
                        });
                    } else {
                        var why = res && res.message ? res.message : 'unknown_error';
                        Str.get_string('flashcards:starter_failed', 'local_ai_course_assistant').then(function(str) {
                            UI.appendMessage('assistant', str.replace('{$a}', why));
                            return null;
                        }).catch(function() {
                            UI.appendMessage('assistant', 'I could not generate flashcards from this page (' + why + ').');
                        });
                    }
                })
                .catch(function() {
                    UI.hideTypingIndicator();
                    Str.get_string('flashcards:starter_error', 'local_ai_course_assistant').then(function(str) {
                        UI.appendMessage('assistant', str);
                        return null;
                    }).catch(function() {
                        UI.appendMessage('assistant', 'I could not generate flashcards from this page right now.');
                    });
                });
            return;
        }

        if (starterKey === 'quick-study') {
            handleQuickStudy();
            return;
        }

        // v4.1 / F1 — focus-next starter renders structured recommendations
        // straight from the get_next_best_action external. No LLM round-trip.
        // The same data drives the weekly digest email so chat and email
        // surfaces stay in lockstep.
        if (starterKey === 'focus-next') {
            UI.appendMessage('user', 'What should I focus on?');
            UI.showTypingIndicator();
            Repo.getNextBestAction(courseId, 3)
                .then(function(res) {
                    UI.hideTypingIndicator();
                    if (!res || !res.recommendations || !res.recommendations.length) {
                        Str.get_string('next_best_action:empty_state',
                            'local_ai_course_assistant').then(function(empty) {
                            UI.appendMessage('assistant', empty);
                        });
                        return;
                    }
                    var lines = [];
                    Str.get_string('next_best_action:header',
                        'local_ai_course_assistant',
                        res.recommendations.length).then(function(header) {
                        lines.push(header);
                        lines.push('');
                        res.recommendations.forEach(function(r) {
                            lines.push('**' + r.title + '**');
                            var line = r.suggestion;
                            if (r.moduleurl && r.modulename) {
                                line += ' [' + r.modulename + '](' + r.moduleurl + ')';
                            }
                            lines.push(line);
                            lines.push('');
                        });
                        UI.appendMessage('assistant', lines.join('\n'));
                    });
                })
                .catch(function() {
                    UI.hideTypingIndicator();
                    UI.appendMessage('assistant',
                        'I could not pull your progress data right now. Try again later, or just type a question.');
                });
            return;
        }

        // Practice Speaking — Option B (SSE + TTS + Web Speech API).
        if (starterType === 'voice' || starterKey === 'ell-practice') {
            startPracticeSession('conversation');
            handlePracticeSpeaking();
            return;
        }

        // ELL Pronunciation — Option C (Realtime), phoneme-level feedback.
        if (starterType === 'pronunciation' || starterKey === 'ell-pronunciation') {
            startPracticeSession('pronunciation');
            handleELLPronunciation();
            return;
        }

        // "Help Me" fires directly without a topic picker.
        if (starterKey === 'help-me') {
            sendStarterPrompt('I need some help!');
            return;
        }

        // Map kebab-case data-starter keys to camelCase STARTER_PROMPTS keys.
        var camelKeyMap = {
            'help-page': 'helpPage',
            'quiz': 'quiz',
            'study-plan': 'studyPlan',
            'ask-anything': 'askAnything',
            'review-practice': 'reviewPractice',
            'ai-project-coach': 'aiProjectCoach',
            'ell-practice': 'ellPractice',
            'ell-pronunciation': 'ellPronunciation',
            'help-lesson': 'helpPage',
            'explain': 'helpPage',
            'key-concepts': 'reviewPractice',
        };

        // Try translated prompt first when UI is set to a non-English language.
        var currentLang = Speech.getLang ? Speech.getLang() : '';
        var promptKey = camelKeyMap[starterKey];
        if (currentLang && currentLang !== 'en' && promptKey) {
            var translatedPrompt = Speech.getStarterPrompt(currentLang, promptKey);
            if (translatedPrompt) {
                // Explain-This carries the page title; every other starter is
                // self-contained. The English branch below interpolates {page}
                // into the middle of its sentence, but the translated prompts
                // in speech.js have no {page} placeholder (and adding one to 45
                // languages would need the grammatical position to be right in
                // each). Appending is the form that needs no retranslation, and
                // it is what the reporting side parses back out.
                //
                // Without this the title is simply lost: this branch returns
                // before the interpolation below, so a non-English learner's
                // Explain-This click has never told us which page they were on.
                //
                // An empty title appends nothing, so the bare string still
                // matches the reporting side's exact starter list. Emitting
                // `: ""` would parse as a topic with no name and be dropped
                // from both buckets.
                if (promptKey === 'helpPage' && currentPageTitle) {
                    translatedPrompt += ': "' + currentPageTitle + '"';
                }
                sendStarterPrompt(translatedPrompt);
                return;
            }
        }

        if (starterPrompt) {
            const pageRef = currentPageTitle ? '"' + currentPageTitle + '"' : 'this lesson';
            sendStarterPrompt(starterPrompt.replace(/\{page\}/g, pageRef));
            return;
        }

        const prompt = buildStarterPrompt(starterKey, '');
        if (prompt) {
            sendStarterPrompt(prompt);
            return;
        }

        const titleKeyMap = {
            'help-lesson':  'chat:topic_picker_title_help',
            'explain':      'chat:topic_picker_title_explain',
            'key-concepts': 'chat:topic_picker_title_explain',
        };
        const titleKey = titleKeyMap[starterKey] || 'chat:topic_picker_title';

        Str.get_strings([
            {key: titleKey,           component: 'local_ai_course_assistant'},
            {key: 'chat:topic_start', component: 'local_ai_course_assistant'},
        ]).then(function(strings) {
            const [titleStr, actionStr] = strings;
            UI.showTopicPicker(
                quizTopics, learningObjectives, moduleTitles,
                currentPageTitle,
                titleStr, actionStr,
                function onSelect(topic) {
                    UI.hideTopicPicker();
                    const topicPrompt = buildStarterPrompt(starterKey, topic);
                    if (!topicPrompt) {
                        return;
                    }
                    sendStarterPrompt(topicPrompt);
                },
                function onCancel() {
                    UI.hideTopicPicker();
                    showStartersWithChips();
                }
            );
            return;
        }).catch(function() { /**/ });
    };

    /**
     * Handle reset/home button -- cancel any active panels and restore the conversation
     * starters. Message history remains visible so students can scroll back.
     */
    const handleReset = function() {
        if (quizModeActive) {
            quizModeActive = false;
            setQuizBtnActive(null, false);
            UI.hideQuizSetup();
        }
        UI.hideTopicPicker();

        if (streamController) {
            streamController.abort();
            streamController = null;
        }

        // End any active voice/pronunciation session.
        clearVoiceSession();
        if (Voice.isConnected()) {
            Voice.disconnect();
        }
        Live.disconnect();
        UI.hideVoiceOverlay();
        UI.clearSuggestions();
        setBottomMode('chat', {force: true});
        syncVoicePanel();
        showStartersWithChips();
    };

    /**
     * Show and handle the survey panel.
     * Checks if a survey is available and if the user hasn't already responded.
     */
    const showSurvey = function() {
        Repo.getSurvey(courseId).then(function(data) {
            if (!data.has_survey || data.already_responded) {
                if (data.already_responded) {
                    notify('chat:survey_already_done', 'info');
                }
                return;
            }
            var questions = [];
            try { questions = JSON.parse(data.questions); } catch (e) { return; }

            UI.showSurveyPanel(
                {id: data.survey_id, title: data.title, questions: questions},
                function(surveyId, answers) {
                    Repo.submitSurveyResponse(surveyId, courseId, JSON.stringify(answers))
                        .catch(function() { /**/ });
                }
            );
            return;
        }).catch(function() { /**/ });
    };

    /**
     * Check if a survey should be shown automatically.
     * Respects admin settings for trigger conditions.
     */
    const checkSurveyTrigger = function() {
        var root = UI.getElements().root;
        if (!root) { return; }
        var surveyEnabled = root.dataset.surveyenabled;
        if (surveyEnabled === '0') { return; }
        // Check localStorage to avoid re-prompting within a session.
        var dismissKey = 'aica_survey_dismissed_' + courseId;
        try {
            if (localStorage.getItem(dismissKey)) { return; }
        } catch (e) { /**/ }

        Repo.getSurvey(courseId).then(function(data) {
            if (!data.has_survey || data.already_responded) { return; }
            // Check trigger: after N messages (default 10).
            var triggerAfter = parseInt(root.dataset.surveytrigger || '10', 10);
            var msgCount = 0;
            try {
                var msgs = document.querySelectorAll('.local-ai-course-assistant__message--user');
                msgCount = msgs ? msgs.length : 0;
            } catch (e) { /**/ }
            if (msgCount >= triggerAfter) {
                // Show a non-intrusive suggestion chip.
                UI.showSuggestions(['\uD83D\uDCCB Take a quick survey'], function(text) {
                    if (text.indexOf('survey') !== -1) {
                        showSurvey();
                        try { localStorage.setItem(dismissKey, '1'); } catch (e) { /**/ }
                    }
                });
            }
            return;
        }).catch(function() { /**/ });
    };

    /**
     * Helper: count user messages in the conversation.
     */
    const getUserMessageCount = function() {
        try {
            var msgs = document.querySelectorAll('.local-ai-course-assistant__message--user');
            return msgs ? msgs.length : 0;
        } catch (e) { return 0; }
    };

    /**
     * Helper: get session duration in minutes.
     */
    const getSessionMinutes = function() {
        return Math.round((Date.now() - sessionStartTime) / 60000);
    };

    /**
     * Handle User Testing button click.
     *
     * If an external URL is configured, opens it with context params (Option C).
     * Otherwise, fetches the task set and shows the in-widget panel (Option B).
     */
    const handleUserTesting = function() {
        var root = UI.getElements().root;
        if (!root) { return; }

        // Check for external URL (Option C).
        var footerDiv = root.querySelector('.local-ai-course-assistant__footer-feedback');
        var externalUrl = footerDiv ? (footerDiv.dataset.usertestingExternalUrl || '') : '';
        if (externalUrl) {
            var msgCount = getUserMessageCount();
            var sessionMins = getSessionMinutes();
            var userId = root.dataset.userid || '0';
            var url = externalUrl
                .replace('{{userid}}', encodeURIComponent(userId))
                .replace('{{courseid}}', encodeURIComponent(courseId))
                .replace('{{messages}}', encodeURIComponent(msgCount))
                .replace('{{session_minutes}}', encodeURIComponent(sessionMins));
            window.open(url, '_blank');
            return;
        }

        // Option B: in-widget testing panel.
        Repo.getUserTesting(courseId).then(function(data) {
            if (!data.has_taskset) {
                notify('chat:usertesting_none', 'info');
                return;
            }
            if (data.completed_count >= data.total_tasks) {
                notify('chat:usertesting_done', 'info');
                return;
            }

            var tasks = [];
            try { tasks = JSON.parse(data.tasks); } catch (e) { return; }

            UI.showUserTestingPanel(
                {id: data.taskset_id, title: data.title, tasks: tasks, completed_count: data.completed_count},
                function(tasksetId, taskIndex, rating, answer) {
                    var msgCount = getUserMessageCount();
                    var sessionMins = getSessionMinutes();
                    Repo.submitUserTestingResponse(tasksetId, courseId, taskIndex, rating, answer, msgCount, sessionMins)
                        .catch(function() { /**/ });
                },
                function() {
                    // On complete — could trigger a thank-you notification or survey.
                }
            );
        }).catch(function() {
            notify('chat:usertesting_load_failed', 'error');
        });
    };

    /**
     * Handle the settings panel gear button — show language, avatar, and voice settings.
     */
    const handleSettingsPanel = function() {
        const root = UI.getElements().root;
        if (!root) {
            return;
        }
        let avatars = [];
        try {
            const raw = root.dataset.availableavatars;
            if (raw) { avatars = JSON.parse(raw); }
        } catch (e) { avatars = []; }

        let studySessions = [];
        let quizHistory = [];
        try { studySessions = JSON.parse(localStorage.getItem('aica_study_sessions_' + courseId) || '[]'); } catch (e) { /**/ }
        try { quizHistory = JSON.parse(localStorage.getItem('aica_quiz_history_' + courseId) || '[]'); } catch (e) { /**/ }

        // Fetch reminder preferences, then show panel.
        var emailReminderEnabled = false;
        var emailDestination = '';
        var whatsappReminderEnabled = false;
        var whatsappDestination = '';
        var reminderFrequency = 'daily';
        var hasAnyReminders = root.dataset.emailreminders === '1' || root.dataset.whatsappreminders === '1';
        var showPanel = function() {
            UI.showSettingsPanel(
                {
                    langs: Speech.SUPPORTED_LANGS,
                    currentLang: Speech.getLang(),
                    avatars: avatars,
                    currentAvatarUrl: root.dataset.avatarurl || '',
                    realtimeEnabled: root.dataset.realtimeenabled === '1' || root.dataset.realtimeenabled === 'true',
                    hasTts: !!(root.dataset.ttsurl),
                    currentVoice: getPreferredVoice(root),
                    studySessions: studySessions,
                    quizHistory: quizHistory,
                    emailRemindersEnabled: root.dataset.emailreminders === '1',
                    whatsappRemindersEnabled: root.dataset.whatsappreminders === '1',
                    emailReminderEnabled: emailReminderEnabled,
                    whatsappReminderEnabled: whatsappReminderEnabled,
                    whatsappDestination: whatsappDestination,
                    emailDestination: emailDestination,
                    reminderFrequency: reminderFrequency,
                    userEmail: root.dataset.useremail || '',
                    userPhone: root.dataset.userphone || '',
                },
                {
                    onLangSelect: function(code, name) {
                        var lockRoot = document.getElementById('local-ai-course-assistant');
                        if (lockRoot && lockRoot.dataset.englishLock === '1') {
                            notify('chat:language_locked', 'info');
                            return;
                        }
                        if (code) {
                            Speech.setLang(code);
                        } else {
                            Speech.clearLang();
                        }
                        UI.setLangLabel(name);
                        updateStarterTexts(code);
                        // Update UI text elements for the new language.
                        updateUiTextsForLang(code);
                    },
                    onAvatarSelect: function(avatarId, avatarUrl) {
                        Repo.saveAvatarPreference(avatarId).then(function() {
                            root.dataset.avatarurl = avatarUrl;
                            UI.updateAvatarImages(avatarUrl);
                            return;
                        }).catch(function(err) {
                            // The empty catch here is what hid F8 for months:
                            // custom avatars were rejected server-side and the
                            // picker looked like it simply did not work.
                            window.console && console.warn('[SOLA avatar]', err);
                            notify('chat:avatar_save_failed', 'error');
                        });
                    },
                    onVoiceSelect: function(voice) {
                        localStorage.setItem('aica_tts_voice', voice);
                    },
                    onClearProgress: function() {
                        try {
                            localStorage.removeItem('aica_study_sessions_' + courseId);
                            localStorage.removeItem('aica_quiz_history_' + courseId);
                            localStorage.removeItem('aica_last_session_' + courseId);
                        } catch (e) { /**/ }
                    },
                    onReminderUpdate: function(channel, enabled, destination, countryCode, frequency) {
                        Repo.updateReminderPreferences(courseId, channel, destination || '', countryCode || '', frequency, enabled)
                            .catch(function() { /**/ });
                    },
                }
            );
        };

        // Try to load current reminder state before opening panel.
        if (hasAnyReminders) {
            Repo.getReminderPreferences(courseId).then(function(prefs) {
                if (prefs && prefs.reminders) {
                    for (var i = 0; i < prefs.reminders.length; i++) {
                        var r = prefs.reminders[i];
                        if (r.channel === 'email') {
                            emailReminderEnabled = !!r.enabled;
                            emailDestination = r.destination || '';
                            reminderFrequency = r.frequency || 'daily';
                        }
                        if (r.channel === 'whatsapp') {
                            whatsappReminderEnabled = !!r.enabled;
                            whatsappDestination = r.destination || '';
                            if (!reminderFrequency || reminderFrequency === 'daily') {
                                reminderFrequency = r.frequency || 'daily';
                            }
                        }
                    }
                }
                showPanel();
                return;
            }).catch(function() { showPanel(); });
        } else {
            showPanel();
        }
    };

    /**
     * Handle suggestion chip click -- fill input and send as new message.
     *
     * @param {string} text The suggestion text to send
     */
    const handleSuggestionClick = function(text) {
        // Special chip: "Continue: <topic>" -- build a resume prompt.
        if (text.startsWith('Continue: ')) {
            const rawTopic = text.slice('Continue: '.length).replace(/ \(last quiz: \d+%\)$/, '');
            UI.clearSuggestions();
            const prompt = 'Let\'s continue studying "' + rawTopic + '" from where I left off. ' +
                'Briefly remind me what we covered and what I should learn next.';
            UI.getElements().input.value = prompt;
            UI.autoResizeInput();
            UI.updateSendButton();
            handleSend();
            return;
        }
        // Special chip: spaced repetition refresher.
        if (text.startsWith('Quick refresher on ') || text.startsWith('Give me a refresher on ')) {
            var refreshTopic = text.replace(/^(?:Quick refresher on |Give me a refresher on )/, '');
            UI.clearSuggestions();
            var prompt = 'Give me a quick refresher on "' + refreshTopic + '". ' +
                'Summarize the key points in 3-5 bullets, then check my understanding with a question.';
            UI.getElements().input.value = prompt;
            UI.autoResizeInput();
            UI.updateSendButton();
            handleSend();
            return;
        }
        // Special chip: dismiss nudge.
        if (text === 'No thanks') {
            UI.clearSuggestions();
            return;
        }
        // Special chip: open progress panel.
        if (text === 'Show my progress') {
            UI.clearSuggestions();
            handleShowProgress();
            return;
        }
        // Special chip: show starters overlay.
        if (text === 'Start something new' || text === 'Start fresh') {
            UI.clearSuggestions();
            setBottomMode('chat', {force: true});
            return;
        }
        UI.clearSuggestions();
        UI.getElements().input.value = text;
        UI.autoResizeInput();
        UI.updateSendButton();
        handleSend();
    };

    /**
     * Start tracking a practice session for scoring.
     * @param {string} type 'conversation' or 'pronunciation'
     */
    const startPracticeSession = function(type) {
        var scoringEnabled = els.root && els.root.dataset.practiceScoring !== '0';
        if (!scoringEnabled) {
            return;
        }
        practiceSessionType = type;
        practiceSessionStart = Date.now();
        practiceRubricId = null;
        practiceRubricCriteria = null;
        // Fetch rubric in background.
        Repo.getRubric(courseId, type).then(function(result) {
            if (result && result.has_rubric) {
                practiceRubricId = result.rubric_id;
                try {
                    practiceRubricCriteria = JSON.parse(result.criteria);
                } catch (e) {
                    practiceRubricCriteria = null;
                }
            }
        }).catch(function() {
            // Non-critical — scoring just won't be available.
        });
    };

    /**
     * Request scoring from the AI at end of a practice session.
     */
    const requestSessionScore = function() {
        if (!practiceSessionType || !practiceRubricCriteria) {
            practiceSessionType = null;
            return;
        }
        var type = practiceSessionType;
        var criteriaNames = practiceRubricCriteria.map(function(c) { return c.name; });
        var prompt = 'Please score my ' + type + ' practice session. '
            + 'Evaluate using these criteria: ' + criteriaNames.join(', ') + '. '
            + 'For each criterion, give a score from 1-5 and brief feedback. '
            + 'Then give an overall score (1-5) and a summary. '
            + 'Format your response ONLY as: [SOLA_SCORE]{"criteria":[{"name":"...","score":N,"feedback":"..."},...],"overall":N,"summary":"..."}[/SOLA_SCORE]';

        // Send as a system-initiated scoring request through SSE.
        addAssistantMsg('Evaluating your practice session...', null, {skipHistory: true});

        var rootEl = els.root;
        var postData = {
            courseid: courseId,
            message: prompt,
            sesskey: sessKey,
            interaction_type: type === 'pronunciation' ? 'practice_pronunciation' : 'practice_conversation',
        };
        // Add provider/model.
        var llm = getResolvedLlmSelection(rootEl);
        if (llm && llm.enabled && llm.provider && llm.model) {
            postData.provider = llm.provider;
            postData.model = llm.model;
        }

        var scoreFullText = '';
        var scoreReplaced = false;
        SSE.startStream(sseUrl, postData, {
            onToken: function(token) {
                scoreFullText += token;
            },
            onReplace: function(data) {
                // 8.4.0 (RT2): a guidance rule replaced the scoring answer (blocked, or a check line added). The
                // server stored the replacement, so the score is read from that text and never from what streamed.
                if (!data || typeof data.replace !== 'string') {
                    return;
                }
                scoreFullText = data.replace;
                scoreReplaced = true;
            },
            onDone: function() {
                var parsed = parseAssistantDecorators(scoreFullText);
                if (parsed.scoreData) {
                    handleScoreData(parsed.scoreData, type);
                }
                // Remove the "Evaluating..." placeholder.
                var msgs = document.querySelectorAll('.local-ai-course-assistant__message--assistant');
                if (msgs.length) {
                    var last = msgs[msgs.length - 1];
                    if (last && last.textContent.indexOf('Evaluating your practice') !== -1) {
                        last.remove();
                    }
                }
                if (scoreReplaced && !parsed.scoreData && parsed.text) {
                    // The answer was blocked: there is no score, so show the learner what was stored instead.
                    addAssistantMsg(parsed.text, null, {skipHistory: true});
                }
                practiceSessionType = null;
            },
            onError: function() {
                practiceSessionType = null;
            }
        });
    };

    /**
     * Handle parsed score data — show card and save to server.
     * @param {Object} scoreData
     * @param {string} type
     */
    const handleScoreData = function(scoreData, type) {
        if (!scoreData || !scoreData.criteria) {
            return;
        }
        // Show score card in chat.
        var title = type === 'pronunciation' ? 'Pronunciation Practice Score' : 'Conversation Practice Score';
        UI.showScoreCard(title, scoreData, function() {
            // "Practice Again" callback.
            if (type === 'pronunciation') {
                startPracticeSession('pronunciation');
                handleELLPronunciation();
            } else {
                startPracticeSession('conversation');
                handlePracticeSpeaking();
            }
        });

        // Save to server (best-effort).
        if (practiceRubricId) {
            var duration = Math.round((Date.now() - practiceSessionStart) / 1000);
            Repo.savePracticeScore(
                courseId,
                practiceRubricId,
                type,
                JSON.stringify(scoreData.criteria),
                scoreData.overall || 0,
                scoreData.summary || '',
                duration
            ).catch(function() {
                // Non-critical.
            });
        }
    };

    /**
     * Reset overlay state once a voice session ends or fails.
     */
    const teardownVoiceSessionUi = function() {
        // Request scoring if a practice session was active.
        if (practiceSessionType && practiceRubricCriteria) {
            requestSessionScore();
        } else {
            practiceSessionType = null;
        }
        clearVoiceSession();
        UI.clearSuggestions();
        UI.hideVoiceOverlay();
        syncVoicePanel();
        showStartersWithChips();
    };

    /**
     * Build context-aware conversation starters for general voice chat.
     *
     * @returns {Array<string>}
     */
    const buildPracticeSpeakingChips = function() {
        var speakChips = [];
        if (currentPageTitle) {
            speakChips.push('Discuss ' + currentPageTitle);
        }
        for (var i = 0; i < moduleTitles.length && speakChips.length < 4; i++) {
            var title = moduleTitles[i] && moduleTitles[i].name ? moduleTitles[i].name : '';
            if (title && title !== currentPageTitle) {
                speakChips.push('Talk about ' + title);
            }
        }
        speakChips.push('Free conversation');
        return speakChips;
    };

    /**
     * Extract the raw discussion topic from a speaking suggestion chip.
     *
     * @param {string} label
     * @returns {string}
     */
    const extractPracticeSpeakingTopic = function(label) {
        if (!label || label === 'Free conversation') {
            return '';
        }
        return label.replace(/^(Discuss|Talk about) /, '');
    };

    /**
     * Build the spoken greeting for legacy speaking practice mode.
     *
     * @param {string=} selection
     * @returns {string}
     */
    const buildPracticeSpeakingGreeting = function(selection) {
        var topic = extractPracticeSpeakingTopic(selection);
        if (topic) {
            return 'Let\'s practice speaking about ' + topic + '. '
                + 'Speak in full sentences, and I\'ll keep the conversation going. '
                + 'If you get stuck, that\'s okay. I\'ll help.';
        }
        return 'Let\'s practice speaking. '
            + 'Speak in full sentences, and I\'ll keep the conversation going. '
            + 'If you get stuck, that\'s okay. I\'ll help.';
    };

    /**
     * Build the natural-language kickoff message for realtime speaking practice.
     *
     * @param {string=} selection
     * @returns {string}
     */
    const buildPracticeSpeakingInitialText = function(selection) {
        var topic = extractPracticeSpeakingTopic(selection);
        // v5.3.5: when the user picked Free conversation but a page is open,
        // anchor the kickoff to the page so the model does not improvise an
        // unrelated icebreaker (favourite hobby, weekend plans, etc.).
        if (!topic && currentPageTitle) {
            topic = currentPageTitle;
        }
        if (topic) {
            return 'Let\'s talk about ' + topic + '. Can you give me a quick overview to start?';
        }
        return 'Let\'s use the current course page as our starting point. Give me a brief overview.';
    };

    /**
     * Build phrase suggestions for pronunciation coaching.
     *
     * @returns {Array<string>}
     */
    const buildELLPronunciationChips = function() {
        var vocabChips = [];
        if (currentPageTitle) {
            vocabChips.push('Practice saying: ' + currentPageTitle);
        }
        for (var i = 0; i < moduleTitles.length && vocabChips.length < 4; i++) {
            var title = moduleTitles[i] && moduleTitles[i].name ? moduleTitles[i].name : '';
            if (title && title !== currentPageTitle) {
                vocabChips.push('Pronounce: ' + title);
            }
        }
        vocabChips.push('Free practice');
        return vocabChips;
    };

    /**
     * Extract the raw practice phrase from a pronunciation suggestion chip.
     *
     * @param {string} label
     * @returns {string}
     */
    const extractPronunciationPhrase = function(label) {
        if (!label || label === 'Free practice') {
            return '';
        }
        return label.replace(/^(Practice saying|Pronounce): /, '');
    };

    /**
     * Build the natural-language kickoff message for realtime pronunciation mode.
     *
     * @param {string=} selection
     * @returns {string}
     */
    const buildELLPronunciationInitialText = function(selection) {
        var phrase = extractPronunciationPhrase(selection);
        if (phrase) {
            return 'Let\'s practice pronouncing "' + phrase + '".';
        }
        return 'Let\'s practice pronunciation.';
    };

    /**
     * Shared OpenAI Realtime session bootstrap for voice chat and pronunciation.
     *
     * @param {Object} config
     * @param {HTMLElement} config.root
     * @param {string} config.overlayInstruction
     * @param {Array<string>} config.chips
     * @param {string=} config.autoStartSelection
     * @param {Function=} config.getInitialText
     * @param {Function=} config.getInstructions
     */
    const startRealtimeVoiceSession = function(config) {
        const root = config.root || document.getElementById('local-ai-course-assistant');
        const avatarUrl = root ? root.dataset.avatarurl : '';

        Live.disconnect();
        if (Voice.isConnected())    { Voice.disconnect(); }

        // Create AudioContext synchronously so iOS/WKWebView keeps playback unlocked.
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        let audioCtx = null;
        if (AudioContextClass) {
            try {
                audioCtx = new AudioContextClass({sampleRate: 24000});
                if (audioCtx.state === 'suspended') {
                    audioCtx.resume().catch(function() {/**/});
                }
            } catch (e) {
                audioCtx = null;
            }
        }

        if (!audioCtx) {
            uiText('chat:voice_err_playback_unavailable').then(addAssistantMsg).catch(function() { /**/ });
            syncVoicePanel();
            return;
        }

        const endSession = function() {
            stopActiveVoiceSession();
        };

        const overlay = UI.showVoiceOverlay(avatarUrl, endSession, config.overlayInstruction || '');
        const sessionRequestId = beginVoiceSession();
        UI.setVoiceState('idle');
        syncVoicePanel();

        const chips = (config.chips && config.chips.length) ? config.chips.slice() : ['Free conversation'];
        var sessionStarted = false;
        // 8.3.1: true from the moment the silence limit stopped listening until the learner resumes. The socket is
        // closed (no more spend) but the overlay stays, with a Resume button.
        var stoppedForSilence = false;
        var resumingAfterSilence = false;
        // 8.4.0 answer safety: one number per connection, so a verdict that comes back after the session ended or
        // was resumed can't act on the new one (turn numbers start again with every connection).
        var liveConnection = 0;
        var startSession = function(selection) {
            if (sessionStarted) { return; }
            sessionStarted = true;
            stoppedForSilence = false;
            UI.clearSuggestions();
            UI.setVoiceState('connecting');
            let acquiredMicStream = null;
            const micPromise = getRealtimeMicStream().then(function(stream) {
                acquiredMicStream = stream;
                return stream;
            });

            Promise.all([
                Repo.getRealtimeToken(courseId, Object.assign(
                    getRealtimeVoiceRequestContext(root),
                    {
                        mode: config.mode || 'conversation',
                        topic: config.getTopic ? (config.getTopic(selection) || '') : '',
                        phrase: config.getPhrase ? (config.getPhrase(selection) || '') : '',
                    }
                )),
                micPromise,
            ]).then(function(results) {
                if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                    if (acquiredMicStream) {
                        acquiredMicStream.getTracks().forEach(function(track) { track.stop(); });
                    }
                    return;
                }
                const result = results[0] || {};
                const micStream = results[1];
                const token = result.token;
                // 8.2.0: Gemini Live runs in its own module with the same API. Its voice is locked
                // into the token server-side, so the learner's OpenAI voice choice doesn't apply.
                const isGemini = result.provider === 'gemini';
                const engine = isGemini ? GeminiLive : Realtime;
                const voice = isGemini ? (result.voice || '') : getRealtimeVoicePreference(root, result.voice);
                const baseInstructions = result.instructions || '';
                const instructions = config.getInstructions
                    ? config.getInstructions(baseInstructions, selection)
                    : baseInstructions;
                // A resumed session carries on the conversation: it must not send the opening prompt again.
                const initialText = (config.getInitialText && !resumingAfterSilence)
                    ? config.getInitialText(selection) : '';
                resumingAfterSilence = false;
                let initialTextSent = false;

                // 8.4.0 answer safety. The server sends a ticket only while the course's mode is Watch or Enforce;
                // without one there is no tracker, nothing is collected and nothing is posted (as in 8.3.2). With
                // one, every finished turn is posted and the guidance rules check it AFTER it was spoken: a block
                // stops what is left of the audio, and the safe message is shown and spoken once; a warning adds
                // its line to the transcript and leaves the audio alone.
                liveConnection += 1;
                const connection = liveConnection;
                const isThisConnection = function() {
                    return connection === liveConnection && isCurrentVoiceSessionRequest(sessionRequestId);
                };
                // Each answer's transcript line is tagged with its turn (data-voiceturn), unique across sessions and
                // connections, so a verdict changes the line it is about even when later turns are on screen, and
                // only lines of this connection.
                const turnTag = function(turn) {
                    return turn ? sessionRequestId + '.' + connection + '.' + turn : '';
                };
                const safety = VoiceSafety.create({
                    ticket: result.safetyticket || '',
                    post: function(turn) {
                        return Repo.checkVoiceTurn(courseId, Object.assign({pageid: currentPageId || 0}, turn));
                    },
                    stop: function(turn) {
                        if (isThisConnection() && engine.stopSpeaking) {
                            engine.stopSpeaking(turn);
                        }
                    },
                    onBlock: function(text, turn) {
                        if (!isThisConnection()) {
                            // The session is over (the last turn's verdict comes back after end()): the blocked
                            // text still on screen is replaced, but nothing is spoken or added.
                            UI.replaceVoiceTranscript('assistant', text, turnTag(turn), true);
                            return;
                        }
                        UI.replaceVoiceTranscript('assistant', text, turnTag(turn));
                        VoiceSafety.speak(text, {
                            ttsUrl: root ? (root.dataset.ttsurl || '') : '',
                            courseId: courseId,
                            sessKey: root ? (root.dataset.sesskey || '') : '',
                            voice: isGemini ? '' : voice,
                            audioCtx: audioCtx,
                        });
                    },
                    onWarn: function(text, turn) {
                        // After the session is over the line is only added to, never created.
                        UI.appendToVoiceTurn('\n' + text, turnTag(turn), !isThisConnection());
                    },
                });

                engine.connect(
                    token,
                    instructions,
                    voice,
                    {
                        provider: result.provider,
                        endpoint: result.endpoint,
                        // Gemini Live only (ignored by realtime.js).
                        model: result.model || '',
                        sessionId: result.sessionid || 0,
                        maxSeconds: result.maxseconds || 0,
                        idleSeconds: result.idleseconds || 0,
                        onTurnText: safety ? safety.text : null,
                        onTurnEnd: safety ? safety.turnEnd : null,
                        onIdleStop: function() {
                            if (safety) {
                                // Stopped for silence ends this session's turns (a Resume starts a new tracker).
                                safety.end();
                            }
                            if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                                return;
                            }
                            // Marked before the session closes, so the 'disconnected' state that follows keeps
                            // the overlay instead of tearing it down.
                            stoppedForSilence = true;
                            sessionStarted = false;
                            offerVoiceResume(root, function() {
                                // The engine closed its audio context with the session; Resume is a tap, so a
                                // new one can be made here (iOS needs it inside the gesture).
                                audioCtx = null;
                                if (AudioContextClass) {
                                    try {
                                        audioCtx = new AudioContextClass({sampleRate: 24000});
                                        if (audioCtx.state === 'suspended') {
                                            audioCtx.resume().catch(function() {/**/});
                                        }
                                    } catch (e) {
                                        audioCtx = null;
                                    }
                                }
                                if (!audioCtx) {
                                    uiText('chat:voice_err_playback_unavailable').then(addAssistantMsg).catch(function() { /**/ });
                                    return;
                                }
                                resumingAfterSilence = true;
                                startSession(selection);
                            }, endSession);
                        },
                        onAnalyser: function(analyser) {
                            // The avatar's mouth follows the live voice (honours the animation
                            // setting and prefers-reduced-motion inside UI).
                            UI.startMouthSyncFromAnalyser(analyser);
                        },
                        onUsage: function(usage) {
                            UI.stopMouthSync();
                            Repo.recordLiveUsage(courseId, usage).catch(function() {
                                // Unreported sessions count in full against the daily allowance.
                            });
                        },
                        onTranscript: function(role, text, turn) {
                            if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                                return;
                            }
                            UI.appendVoiceTranscript(role, text, role === 'assistant' ? turnTag(turn) : '');
                        },
                        onStateChange: function(state) {
                            if (state === 'disconnected' && safety) {
                                // The session is over: a turn still waiting for the learner's transcript is sent,
                                // and so are words the learner said that no answer followed.
                                safety.end();
                            }
                            if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                                return;
                            }
                            if (state === 'disconnected' && stoppedForSilence) {
                                // Stopped for silence: the overlay stays, with its Resume button.
                                UI.setVoiceState('idle');
                                syncVoicePanel();
                                return;
                            }
                            UI.setVoiceState(state);
                            syncVoicePanel();
                            if (state === 'idle' && initialText && !initialTextSent) {
                                initialTextSent = true;
                                engine.sendText(initialText);
                                return;
                            }
                            if (state === 'disconnected' && !stoppedForSilence) {
                                teardownVoiceSessionUi();
                            }
                        },
                        onError: function(msg, info) {
                            if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                                return;
                            }
                            if (isGemini && info && info.beforeStart && canFallBack()) {
                                fallBackToRegularVoice(selection);
                                return;
                            }
                            UI.setVoiceState('disconnected');
                            teardownVoiceSessionUi();
                            if (msg && !isGemini) {
                                addAssistantMsg(msg);
                            } else {
                                // Gemini's module messages are English developer text; show a localized line.
                                uiText('chat:voice_err_connection_failed').then(addAssistantMsg).catch(function() { /**/ });
                            }
                        },
                        onSuggestions: function(nextChips) {
                            if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                                return;
                            }
                            UI.showSuggestions(nextChips, function(text) {
                                UI.clearSuggestions();
                                if (text === 'End practice' || text === 'End conversation') {
                                    endSession();
                                    return;
                                }
                                engine.sendText(text);
                            });
                        },
                        // v5.3.5: forward caller-supplied fallback chips so the
                        // regular Voice tab gets course-style chips and the
                        // ELL pronunciation path keeps practice ones, instead
                        // of the hardcoded ELL list realtime.js used to emit.
                        fallbackChips: config.fallbackChips || null,
                    },
                    overlay,
                    audioCtx,
                    micStream
                );
            }).catch(function(err) {
                if (acquiredMicStream) {
                    acquiredMicStream.getTracks().forEach(function(track) { track.stop(); });
                    acquiredMicStream = null;
                }
                if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                    return;
                }
                // Gemini Live couldn't mint (daily allowance used up, Google refused, bad model
                // setting): carry on in the regular voice mode.
                if (err && typeof err.errorcode === 'string' && err.errorcode.indexOf('realtime:err_gemini_') === 0 &&
                        canFallBack()) {
                    fallBackToRegularVoice(selection);
                    return;
                }
                // 8.4.0: the course is in Enforce mode and the site does not offer live voice there. The regular
                // voice mode goes through the guidance rules, so carry on in it, with the server's own words.
                if (err && err.errorcode === 'realtime:err_answer_safety' && canFallBack()) {
                    fallBackToRegularVoice(selection, err.message);
                    return;
                }
                UI.setVoiceState('disconnected');
                teardownVoiceSessionUi();
                formatRealtimeVoiceStartError(err).then(function(text) {
                    addAssistantMsg(text);
                    return null;
                }).catch(function() { /**/ });
            });
        };

        /**
         * Whether a live session that can't start may continue in the regular (turn-based) voice
         * mode: conversation only (pronunciation coaching needs live audio), and only where the
         * browser supports it.
         *
         * @returns {boolean}
         */
        var canFallBack = function() {
            return (config.mode || 'conversation') === 'conversation' && canUseLegacyVoiceChat(root);
        };

        /**
         * Switch to the regular voice mode, saying so.
         *
         * @param {string} selection The topic the learner picked
         * @param {string=} message What to tell the learner (the server's message), else the built-in line
         */
        var fallBackToRegularVoice = function(selection, message) {
            UI.stopMouthSync();
            UI.setVoiceState('disconnected');
            teardownVoiceSessionUi();
            if (message) {
                addAssistantMsg(message);
            } else {
                uiText('chat:voice_live_fallback').then(addAssistantMsg).catch(function() { /**/ });
            }
            startLegacyPracticeSpeaking(root, selection);
        };

        if (config.autoStartSelection) {
            startSession(config.autoStartSelection);
            return;
        }

        UI.showSuggestions(chips, function(text) {
            startSession(text);
        });
    };

    /**
     * A voice mode stopped listening because nobody spoke (8.3.1): say so and offer Resume. The words come from
     * the language strings the widget root carries (voiceidlestopped, voiceresume, voiceresumearia).
     *
     * @param {HTMLElement} root The widget root
     * @param {Function} onResume Called when the learner taps Resume
     * @param {Function} onEnd Called when the learner chooses to end the conversation
     */
    const offerVoiceResume = function(root, onResume, onEnd) {
        const data = (root && root.dataset) || {};
        const stopped = data.voiceidlestopped || 'Stopped listening to save credits. Tap Resume when you are ready.';
        const resume = data.voiceresume || 'Resume';
        const aria = {};
        aria[resume] = data.voiceresumearia || 'Resume voice conversation';
        UI.setVoiceState('idle');
        UI.appendVoiceTranscript('assistant', '\n(' + stopped + ')');
        UI.showSuggestions([resume, 'End conversation'], function(text) {
            UI.clearSuggestions();
            if (text === resume) {
                onResume();
                return;
            }
            onEnd();
        }, aria);
    };

    /**
     * Start a legacy Practice Speaking session (SSE + TTS + browser STT/fallback).
     *
     * @param {HTMLElement} root
     * @param {string=} selection
     */
    const startLegacyPracticeSpeaking = function(root, selection) {
        if (!supportsLegacyVoiceFlow()) {
            notify('chat:voice_err_speech_input', 'error');
            syncVoicePanel();
            return;
        }

        Live.disconnect();

        const avatarUrl = root ? root.dataset.avatarurl : '';
        const voice = getPreferredVoice(root);
        var assistantName = (root && root.dataset.shortname) || (root && root.dataset.displayname) || 'SOLA';

        const endSession = function() {
            stopActiveVoiceSession();
        };

        UI.showVoiceOverlay(avatarUrl, endSession,
            'Start speaking \u2014 ' + assistantName + ' will listen and respond.');
        const sessionRequestId = beginVoiceSession();
        UI.setVoiceState('idle');
        syncVoicePanel();

        var sessionStarted = false;
        var startSession = function(selectionLabel) {
            if (sessionStarted) { return; }
            sessionStarted = true;
            UI.clearSuggestions();
            UI.setVoiceState('connecting');
            Voice.connect(
                '',
                voice,
                {
                    onTranscript: function(role, text) {
                        if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                            return;
                        }
                        UI.appendVoiceTranscript(role, text);
                    },
                    onReplace: function(text) {
                        // 8.4.0 (RT2): a guidance rule replaced the answer being read; show the replacement.
                        if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                            return;
                        }
                        UI.replaceVoiceTranscript('assistant', text);
                    },
                    onStateChange: function(state) {
                        if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                            return;
                        }
                        UI.setVoiceState(state);
                        syncVoicePanel();
                        if (state === 'disconnected') {
                            teardownVoiceSessionUi();
                        }
                    },
                    onError: function(msg) {
                        if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                            return;
                        }
                        Voice.disconnect();
                        UI.setVoiceState('disconnected');
                        teardownVoiceSessionUi();
                        if (msg) {
                            addAssistantMsg(msg);
                        } else {
                            uiText('chat:voice_err_mode_failed').then(addAssistantMsg).catch(function() { /**/ });
                        }
                    },
                    onSuggestions: function(chips) {
                        if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                            return;
                        }
                        UI.showSuggestions(chips, function(text) {
                            UI.clearSuggestions();
                            Voice.sendText(text);
                        });
                    },
                    onIdleStop: function() {
                        if (!isCurrentVoiceSessionRequest(sessionRequestId)) {
                            return;
                        }
                        // 8.3.1: nobody spoke for the silence limit. The mic is closed; Resume opens it again.
                        offerVoiceResume(root, function() {
                            Voice.resumeListening();
                        }, endSession);
                    },
                },
                {
                    idleSeconds: Number(root && root.dataset.voiceidleseconds) || 10,
                    courseId: courseId,
                    sessKey:  sessKey,
                    sseUrl:   sseUrl,
                    lang:     Speech.getLang(),
                    langsource: Speech.getLangSource() === 'saved' ? 'pinned' : '',
                    greeting: buildPracticeSpeakingGreeting(selectionLabel),
                    pageId: currentPageId || 0,
                    pageTitle: currentPageTitle || '',
                }
            );
        };

        if (selection !== undefined) {
            startSession(selection);
            return;
        }

        UI.showSuggestions(buildPracticeSpeakingChips(), function(text) {
            startSession(text);
        });
    };

    /**
     * Start the main Voice Chat flow, preferring OpenAI Realtime when enabled.
     */
    const handlePracticeSpeaking = function() {
        if (sending || streamController) {
            notify('chat:voice_err_wait_response', 'error');
            return;
        }
        const root = document.getElementById('local-ai-course-assistant');
        if (!root || !isVoiceFeatureEnabled(root)) {
            notify('chat:voice_err_not_enabled', 'error');
            return;
        }
        if (!hasVoiceInputEnvironment()) {
            notify('chat:voice_err_secure_context', 'error');
            return;
        }
        setBottomMode('voice', {force: true});
        syncVoicePanel();

        if (isRealtimeVoicePreferred(root)) {
            var assistantName = (root && root.dataset.shortname) || (root && root.dataset.displayname) || 'SOLA';
            startRealtimeVoiceSession({
                root: root,
                overlayInstruction: 'Start speaking \u2014 ' + assistantName +
                    ' will listen and respond.',
                chips: buildPracticeSpeakingChips(),
                // v5.3.5: prefer the current-page chip as the auto-start so
                // the opening turn anchors in what the learner is reading.
                // Falls back to Free conversation only if no page is loaded.
                autoStartSelection: currentPageTitle
                    ? ('Discuss ' + currentPageTitle)
                    : 'Free conversation',
                getInitialText: function(selection) {
                    return buildPracticeSpeakingInitialText(selection);
                },
                // v7.0.5: the server assembles the voice-mode text now, so it
                // needs the mode and the chosen topic. getInstructions is kept
                // for any caller that still wants the assembled string locally,
                // but its output no longer reaches the wire -- session.update
                // would have replaced the server's grounded prompt with it.
                mode: 'conversation',
                getTopic: function(selection) {
                    return extractPracticeSpeakingTopic(selection) || '';
                },
                getInstructions: function(baseInstructions, selection) {
                    var instructions = baseInstructions || '';
                    var topic = extractPracticeSpeakingTopic(selection);
                    // v5.3.5: if no chip topic was selected but the learner is
                    // on a course page, use that page title as the topic so
                    // the model does not improvise an unrelated icebreaker.
                    if (!topic && currentPageTitle) {
                        topic = currentPageTitle;
                    }
                    instructions += '\n\n## Voice Conversation\n'
                        + 'Keep every turn grounded in the course content above. '
                        + 'Respond naturally to follow-up questions and let the learner interrupt or redirect. '
                        + 'For your first spoken turn, give a one-sentence welcome and one specific question '
                        + 'about the topic below. Do NOT explain how the speaking practice works, do NOT ask '
                        + 'about hobbies or unrelated personal topics, and do NOT begin with affirmation '
                        + 'fillers like "Great!" or "Absolutely!".';
                    if (topic) {
                        instructions += ' Topic for this session: "' + topic + '".';
                    } else {
                        instructions += ' If no specific topic is set, ask the learner which course '
                            + 'topic they want to talk through.';
                    }
                    return instructions;
                },
                // v5.3.5: course-relevant chip fallback for the regular Voice
                // tab. Used only when the model does not emit a SOLA_NEXT
                // block; otherwise the parsed chips win.
                fallbackChips: ['Tell me more', 'Give me an example',
                    'Quiz me on this', 'End conversation'].filter(function(c) {
                        return isQuizEnabled() || c !== 'Quiz me on this';
                    }),
            });
            return;
        }

        startLegacyPracticeSpeaking(root, 'Free conversation');
    };

    /**
     * Start an ELL Pronunciation session (OpenAI Realtime WebSocket).
     * Uses phoneme-level audio analysis and page-aware instructions.
     */
    const handleELLPronunciation = function() {
        if (sending || streamController) {
            notify('chat:voice_err_wait_response', 'error');
            return;
        }
        const root = document.getElementById('local-ai-course-assistant');
        if (!root || !isRealtimeVoicePreferred(root)) {
            notify('chat:voice_err_pron_not_enabled', 'error');
            return;
        }
        if (!hasVoiceInputEnvironment()) {
            notify('chat:voice_err_pron_secure_context', 'error');
            return;
        }
        setBottomMode('voice', {force: true});
        syncVoicePanel();

        var assistantName = (root && root.dataset.shortname) || (root && root.dataset.displayname) || 'SOLA';
        startRealtimeVoiceSession({
            root: root,
            overlayInstruction: 'Choose a phrase to practice or start speaking \u2014 ' + assistantName +
                ' will give you feedback.',
            chips: buildELLPronunciationChips(),
            getInitialText: function(selection) {
                return buildELLPronunciationInitialText(selection);
            },
            // v7.0.5: see the note on the conversation config above.
            mode: 'ell',
            getPhrase: function(selection) {
                return extractPronunciationPhrase(selection) || '';
            },
            getInstructions: function(baseInstructions, selection) {
                var phrase = extractPronunciationPhrase(selection);
                var instructions = baseInstructions ? (baseInstructions + '\n\n') : '';
                instructions += Realtime.ellInstructions(assistantName);
                if (phrase) {
                    instructions += '\n\nThe student wants to practice pronouncing: "' + phrase +
                        '". Begin by welcoming the student, briefly explain the exercise, say this phrase clearly, then ask them to repeat it.';
                } else {
                    instructions += '\n\nBegin by welcoming the student, briefly explain the exercise, then invite them to try a word or short phrase from the current page.';
                }
                instructions += ' Base your pronunciation feedback and examples on the current page and nearby course content when possible.';
                return instructions;
            },
            // v5.3.5: ELL pronunciation keeps its practice-style chip fallback.
            fallbackChips: ['Try another phrase', 'Correct my grammar',
                'Speak more slowly', 'End practice'],
        });
    };

    /**
     * Alias kept for any internal callers; triggers ELL Pronunciation (Option C).
     */
    const handleELLPractice = function() {
        handleELLPronunciation();
    };

    /**
     * Try to match a voice transcript to a conversation starter.
     * Checks translated labels for the active language first, then English keywords.
     *
     * @param  {string} transcript Raw STT transcript
     * @returns {string|null} Starter key (e.g. 'quiz') or null if no match
     */
    const matchStarterByVoice = function(transcript) {
        const lower = transcript.toLowerCase().trim();
        const rootEl = document.getElementById('local-ai-course-assistant');
        if (rootEl) {
            const buttons = rootEl.querySelectorAll('.local-ai-course-assistant__starter');
            for (let i = 0; i < buttons.length; i++) {
                const labelEl = buttons[i].querySelector('span:not(.aica-starter-icon)');
                const label = labelEl ? labelEl.textContent.toLowerCase().trim() : '';
                if (label && lower.includes(label)) {
                    return buttons[i].dataset.starter || null;
                }
            }
        }
        const enKeywords = {
            'help-page':    ['help with this page', 'help me with this', 'explain this', 'explain',
                'key concepts', 'key concept', 'concepts', 'main concepts'],
            'quiz':         ['quiz', 'test', 'quiz me', 'test me'],
            'study-plan':   ['study plan', 'study', 'plan', 'schedule'],
            'ask-anything': ['ask anything', 'ask a question', 'question', 'ai coach',
                'learn about ai', 'artificial intelligence', 'ai tools'],
            'review-practice': ['review and practice', 'review practice', 'quick study', 'review'],
            'ell-practice':      ['practice speaking', 'speaking practice'],
            'ell-pronunciation': ['pronunciation', 'pronunciation coach', 'ell pronunciation'],
        };
        // Check translated labels for the current language first.
        const labels = Speech.getStarterLabels(Speech.getLang ? Speech.getLang() : null);
        const labelMap = {
            helpPage:         'help-page',
            helpLesson:       'help-page',
            keyConcepts:      'help-page',
            quiz:             'quiz',
            studyPlan:        'study-plan',
            askAnything:      'ask-anything',
            reviewPractice:   'review-practice',
            helpMe:           'ask-anything',
            aiCoach:          'ask-anything',
            ellPractice:      'ell-practice',
            ellPronunciation: 'ell-pronunciation',
        };
        if (labels) {
            for (const key in labelMap) {
                if (labels[key] && lower.includes(labels[key].toLowerCase())) {
                    return labelMap[key];
                }
            }
        }
        // English keyword fallback.
        for (const starter in enKeywords) {
            const words = enKeywords[starter];
            for (let i = 0; i < words.length; i++) {
                if (lower.includes(words[i])) {
                    return starter;
                }
            }
        }
        return null;
    };

    /**
     * Handle mic button click -- start or stop speech recognition.
     */
    const handleMic = function() {
        if (Speech.isRecording()) {
            Speech.stopListening();
            UI.setMicRecording(false);
            return;
        }

        const started = Speech.startListening(
            function(transcript, isFinal) {
                // Show interim and final results in the input.
                UI.getElements().input.value = transcript;
                UI.updateSendButton();
                UI.autoResizeInput();
                if (isFinal) {
                    UI.setMicRecording(false);
                    // If starters panel is visible, try to match spoken text to a starter.
                    if (UI.isStartersVisible()) {
                        const matched = matchStarterByVoice(transcript);
                        if (matched) {
                            UI.getElements().input.value = '';
                            UI.autoResizeInput();
                            UI.updateSendButton();
                            handleStarter(matched);
                            return;
                        }
                    }
                }
            },
            function() {
                UI.setMicRecording(false);
            },
            function(errorCode) {
                UI.setMicRecording(false);
                if (errorCode !== 'no-speech' && errorCode !== 'aborted') {
                    Str.get_string('chat:mic_error', 'local_ai_course_assistant').then(function(msg) {
                        UI.showNotification(msg, 'error');
                        return;
                    }).catch(function() {
                        window.console && console.warn('[SOLA mic]', errorCode);
                    });
                }
            }
        );

        if (started) {
            UI.setMicRecording(true);
        } else {
            Str.get_string('chat:mic_unsupported', 'local_ai_course_assistant').then(function(msg) {
                UI.showNotification(msg, 'error');
                return;
            }).catch(function() { /**/ });
        }
    };

    /**
     * Get (or create) the shared AudioContext, resuming it if suspended.
     * Must be called synchronously inside a user gesture to unlock iOS audio.
     *
     * @returns {AudioContext|null}
     */
    const getOrCreateAudioCtx = function() {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) {
            return null;
        }
        if (!sharedAudioCtx) {
            try {
                sharedAudioCtx = new AudioCtx();
            } catch (e) {
                return null;
            }
        }
        if (sharedAudioCtx.state === 'suspended') {
            sharedAudioCtx.resume().catch(function() { /**/ });
        }
        return sharedAudioCtx;
    };

    /**
     * Return the OpenAI TTS URL if available, or empty string.
     *
     * @returns {string}
     */
    const getTtsUrl = function() {
        const root = document.getElementById('local-ai-course-assistant');
        return root ? (root.dataset.ttsurl || '') : '';
    };

    /** @type {HTMLElement|null} Stop button shown during TTS playback */
    var ttsStopBtn = null;

    /** @type {HTMLElement|null} Speak button currently in --loading state. */
    var ttsLoadingBtn = null;

    /**
     * Remove the TTS stop button if present.
     */
    const removeTtsStopButton = function() {
        if (ttsStopBtn && ttsStopBtn.parentNode) {
            ttsStopBtn.parentNode.removeChild(ttsStopBtn);
        }
        ttsStopBtn = null;
    };

    /**
     * Clear the --loading visual on the speak button. Called when audio
     * actually starts playing, when playback errors, or when the learner
     * cancels.
     */
    const clearTtsLoadingState = function() {
        if (ttsLoadingBtn) {
            ttsLoadingBtn.classList.remove('local-ai-course-assistant__btn-speak--loading');
            ttsLoadingBtn = null;
        }
    };

    /**
     * Stop all TTS (both OpenAI audio and browser speech synthesis).
     */
    const stopAllTts = function() {
        if (currentAudio) {
            currentAudio.pause();
            currentAudio = null;
        }
        Speech.stopSpeaking();
        UI.stopWordHighlight();
        removeTtsStopButton();
        clearTtsLoadingState();
    };

    /**
     * Split a response into speakable chunks. Each chunk is one or two
     * sentences bounded to ~220 chars, so the first chunk synthesizes in
     * 1–3s instead of waiting for the full response. Short interjections
     * are combined to avoid a flurry of tiny TTS calls.
     *
     * @param {string} text
     * @returns {string[]}
     */
    const splitTtsChunks = function(text) {
        var raw = String(text || '').split(/(?<=[.!?])\s+/);
        var chunks = [];
        var current = '';
        for (var i = 0; i < raw.length; i++) {
            var next = raw[i].trim();
            if (!next) { continue; }
            if (current === '') {
                current = next;
            } else if ((current + ' ' + next).length <= 220) {
                current = current + ' ' + next;
            } else {
                chunks.push(current);
                current = next;
            }
        }
        if (current) { chunks.push(current); }
        return chunks;
    };

    /** @type {Object<string, AudioBuffer>} Bounded cache of decoded TTS chunks. */
    var ttsChunkCache = {};

    /**
     * Fetch and decode a single TTS chunk; cache keyed on voice + text so
     * repeat plays are instant.
     *
     * @param {string} chunkText
     * @param {string} ttsUrl
     * @param {string|null} voice
     * @returns {Promise<AudioBuffer>}
     */
    const fetchAndDecodeTts = function(chunkText, ttsUrl, voice) {
        var key = (voice || '') + '|' + chunkText;
        if (ttsChunkCache[key]) {
            return Promise.resolve(ttsChunkCache[key]);
        }
        var formData = new URLSearchParams();
        formData.append('text', chunkText);
        formData.append('sesskey', sessKey);
        formData.append('courseid', String(courseId));
        if (voice) { formData.append('voice', voice); }
        return fetch(ttsUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: formData.toString()
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (!data.audio) { throw new Error('no audio'); }
            var byteChars = atob(data.audio);
            var byteArr = new Uint8Array(byteChars.length);
            for (var i = 0; i < byteChars.length; i++) {
                byteArr[i] = byteChars.charCodeAt(i);
            }
            var ctx = getOrCreateAudioCtx();
            if (!ctx || !ctx.decodeAudioData) { throw new Error('no audio context'); }
            return new Promise(function(resolve, reject) {
                ctx.decodeAudioData(byteArr.buffer, resolve, reject);
            });
        })
        .then(function(audioBuffer) {
            var keys = Object.keys(ttsChunkCache);
            if (keys.length > 50) { delete ttsChunkCache[keys[0]]; }
            ttsChunkCache[key] = audioBuffer;
            return audioBuffer;
        });
    };

    /**
     * Speak a long response with sentence level chunking. Fetches all
     * chunks in parallel so playback starts as soon as the first is ready
     * and later chunks stream in while earlier ones play.
     *
     * @param {string}   text
     * @param {string}   ttsUrl
     * @param {Function} callback
     */
    const speakWithOpenAIChunked = function(text, ttsUrl, callback) {
        var chunks = splitTtsChunks(text);
        if (chunks.length === 0) {
            if (callback) { callback(); }
            return;
        }
        var voice = localStorage.getItem('aica_tts_voice');
        // v5.1.2: was getOrCreateAudioContext (undefined). The typo caused a
        // ReferenceError that killed the chunked TTS path silently — every
        // long-text read-aloud click fell through to browser TTS, which on
        // Chrome desktop can take 30+ seconds to initialize voices on first
        // use. Renamed to match the defined helper.
        var ctx = getOrCreateAudioCtx();
        if (!ctx) { clearTtsLoadingState(); Speech.speak(text, callback); return; }

        var promises = chunks.map(function(c) {
            return fetchAndDecodeTts(c, ttsUrl, voice);
        });

        var stopped = false;
        var currentSource = null;
        currentAudio = {
            pause: function() {
                stopped = true;
                if (currentSource) {
                    try { currentSource.stop(); } catch (e) { /* ignore */ }
                }
            }
        };

        var playIdx = 0;
        var playNext = function() {
            if (stopped) { return; }
            if (playIdx >= chunks.length) {
                currentAudio = null;
                UI.stopMouthSync();
                if (callback) { callback(); }
                return;
            }
            var thisIdx = playIdx++;
            promises[thisIdx].then(function(audioBuffer) {
                if (stopped) { return; }
                var source = ctx.createBufferSource();
                source.buffer = audioBuffer;
                var analyser = ctx.createAnalyser();
                source.connect(analyser);
                analyser.connect(ctx.destination);
                if (thisIdx === 0) {
                    UI.startMouthSyncFromAnalyser(analyser);
                    // v5.1.2: first chunk audio is about to play — clear
                    // the loading indicator on the speak button.
                    clearTtsLoadingState();
                }
                currentSource = source;
                source.onended = function() {
                    currentSource = null;
                    playNext();
                };
                source.start(0);
            }).catch(function() {
                stopped = true;
                currentAudio = null;
                UI.stopMouthSync();
                clearTtsLoadingState();
                Speech.speak(chunks.slice(thisIdx).join(' '), callback);
            });
        };
        playNext();
    };

    /**
     * Speak text using OpenAI TTS proxy (tts.php), falling back to browser TTS on error.
     *
     * For responses longer than 220 chars, routes through the chunked path
     * so time to first audio drops from 10–20s to 1–3s. Word highlighting
     * is only applied on the short (single call) path; mouth sync still
     * works in the chunked path because every chunk routes through the
     * same AudioContext analyser chain.
     *
     * @param {string}        text       Plain text to read aloud
     * @param {string}        ttsUrl     URL of tts.php
     * @param {Function}      callback   Called when speech ends or fails
     * @param {Array|null}    wordSpans  From UI.startWordHighlight -- for word highlighting
     * @param {string|null}   cleanText  Clean plain text matching the wordSpans
     */
    const speakWithOpenAI = function(text, ttsUrl, callback, wordSpans, cleanText) {
        if (text && text.length > 220) {
            return speakWithOpenAIChunked(text, ttsUrl, callback);
        }
        const formData = new URLSearchParams();
        formData.append('text', text.length > 2000 ? text.substring(0, 2000) : text);
        formData.append('sesskey', sessKey);
        formData.append('courseid', String(courseId));
        const storedVoice = localStorage.getItem('aica_tts_voice');
        if (storedVoice) { formData.append('voice', storedVoice); }

        fetch(ttsUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: formData.toString(),
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (!data.audio) {
                clearTtsLoadingState();
                Speech.speak(text, callback);
                return;
            }
            try {
                const byteChars = atob(data.audio);
                const byteArr = new Uint8Array(byteChars.length);
                for (var i = 0; i < byteChars.length; i++) {
                    byteArr[i] = byteChars.charCodeAt(i);
                }

                // ── AudioContext path (iOS-compatible) ────────────────────────────
                // sharedAudioCtx was unlocked synchronously in handleSpeak() within
                // the user gesture; decoding + playing here (in a Promise chain) is
                // safe because the context is already running.
                const ctx = sharedAudioCtx;
                if (ctx && ctx.decodeAudioData) {
                    ctx.decodeAudioData(byteArr.buffer, function(audioBuffer) {
                        const source = ctx.createBufferSource();
                        source.buffer = audioBuffer;

                        // Route through analyser for SVG mouth sync.
                        const analyser = ctx.createAnalyser();
                        source.connect(analyser);
                        analyser.connect(ctx.destination);

                        // Duck-typed proxy so stopAllTts() can call .pause().
                        var startedAt = ctx.currentTime;
                        currentAudio = {
                            pause: function() {
                                try { source.stop(); } catch (e) { /**/ }
                            },
                            _duration: audioBuffer.duration,
                            _startedAt: startedAt
                        };

                        UI.startMouthSyncFromAnalyser(analyser);

                        if (wordSpans && wordSpans.length && cleanText) {
                            // Build word-weighted timing: longer words take more time,
                            // punctuation at end of word adds a pause.
                            var wordWeights = [];
                            var totalWeight = 0;
                            for (var w = 0; w < wordSpans.length; w++) {
                                var word = wordSpans[w].el.textContent;
                                // Base weight: character count (rough syllable proxy).
                                var weight = Math.max(word.length, 1);
                                // Punctuation pause: add extra weight for sentence/clause endings.
                                var lastChar = word.charAt(word.length - 1);
                                if (lastChar === '.' || lastChar === '!' || lastChar === '?') {
                                    weight += 4;
                                } else if (lastChar === ',' || lastChar === ';' || lastChar === ':') {
                                    weight += 2;
                                }
                                totalWeight += weight;
                                wordWeights.push(totalWeight);
                            }
                            var rafId;
                            var onFrame = function() {
                                if (!currentAudio) { return; }
                                var elapsed = ctx.currentTime - startedAt;
                                var progress = Math.min(elapsed / audioBuffer.duration, 1);
                                var target = progress * totalWeight;
                                // Binary search for the word at this time position.
                                var lo = 0, hi = wordWeights.length - 1, idx = 0;
                                while (lo <= hi) {
                                    var mid = (lo + hi) >>> 1;
                                    if (wordWeights[mid] <= target) {
                                        lo = mid + 1;
                                    } else {
                                        idx = mid;
                                        hi = mid - 1;
                                    }
                                }
                                UI.highlightWordAt(wordSpans, wordSpans[idx].start);
                                rafId = requestAnimationFrame(onFrame);
                            };
                            rafId = requestAnimationFrame(onFrame);
                            source.onended = function() {
                                cancelAnimationFrame(rafId);
                                currentAudio = null;
                                UI.stopMouthSync();
                                if (callback) { callback(); }
                            };
                        } else {
                            source.onended = function() {
                                currentAudio = null;
                                UI.stopMouthSync();
                                if (callback) { callback(); }
                            };
                        }
                        // v5.1.2: audio actually starts now — clear loading.
                        clearTtsLoadingState();
                        source.start(0);
                    }, function() {
                        // decodeAudioData failed -- fall back to browser TTS.
                        currentAudio = null;
                        clearTtsLoadingState();
                        Speech.speak(text, callback);
                    });
                    return;
                }

                // ── HTMLAudioElement fallback (non-iOS / no AudioContext) ──────────
                const blob = new Blob([byteArr], {type: data.type || 'audio/mpeg'});
                const objUrl = URL.createObjectURL(blob);
                const audio = new Audio(objUrl);
                currentAudio = audio;
                UI.startMouthSync(audio);
                var hlRafId = null;
                if (wordSpans && wordSpans.length && cleanText) {
                    // Word-weighted timing for HTMLAudio fallback.
                    var hwWeights = [];
                    var hwTotal = 0;
                    for (var hw = 0; hw < wordSpans.length; hw++) {
                        var wrd = wordSpans[hw].el.textContent;
                        var wt = Math.max(wrd.length, 1);
                        var lc = wrd.charAt(wrd.length - 1);
                        if (lc === '.' || lc === '!' || lc === '?') { wt += 4; }
                        else if (lc === ',' || lc === ';' || lc === ':') { wt += 2; }
                        hwTotal += wt;
                        hwWeights.push(hwTotal);
                    }
                    var hlFrame = function() {
                        if (!currentAudio || !audio.duration) {
                            hlRafId = requestAnimationFrame(hlFrame);
                            return;
                        }
                        var prog = Math.min(audio.currentTime / audio.duration, 1);
                        var tgt = prog * hwTotal;
                        var lo2 = 0, hi2 = hwWeights.length - 1, idx2 = 0;
                        while (lo2 <= hi2) {
                            var m2 = (lo2 + hi2) >>> 1;
                            if (hwWeights[m2] <= tgt) { lo2 = m2 + 1; }
                            else { idx2 = m2; hi2 = m2 - 1; }
                        }
                        UI.highlightWordAt(wordSpans, wordSpans[idx2].start);
                        hlRafId = requestAnimationFrame(hlFrame);
                    };
                    hlRafId = requestAnimationFrame(hlFrame);
                }
                audio.addEventListener('ended', function() {
                    if (hlRafId) { cancelAnimationFrame(hlRafId); }
                    URL.revokeObjectURL(objUrl);
                    currentAudio = null;
                    UI.stopMouthSync();
                    if (callback) { callback(); }
                });
                audio.addEventListener('error', function() {
                    if (hlRafId) { cancelAnimationFrame(hlRafId); }
                    URL.revokeObjectURL(objUrl);
                    currentAudio = null;
                    UI.stopMouthSync();
                    clearTtsLoadingState();
                    Speech.speak(text, callback);
                });
                audio.play().catch(function() {
                    if (hlRafId) { cancelAnimationFrame(hlRafId); }
                    URL.revokeObjectURL(objUrl);
                    currentAudio = null;
                    UI.stopMouthSync();
                    clearTtsLoadingState();
                    Speech.speak(text, callback);
                });
            } catch (e) {
                // Every fallback must clear the loading pulse. These terminal
                // handlers did not, so on short messages (the chunked path
                // clears correctly) a tts.php failure left the speak button
                // pulsing "loading" while the browser voice was already
                // speaking -- during a TTS outage the UI read as a hang, not a
                // fallback.
                clearTtsLoadingState();
                Speech.speak(text, callback);
            }
        })
        .catch(function() {
            clearTtsLoadingState();
            Speech.speak(text, callback);
        });
    };

    /**
     * Handle TTS speak button click on an assistant message.
     * Uses OpenAI TTS when available, falls back to browser Web Speech API.
     *
     * @param {string}      text    Plain text content of the message
     * @param {HTMLElement} msgEl   The message element
     * @param {HTMLElement} btnEl   The speak button element (for state)
     */
    const handleSpeak = function(text, msgEl, btnEl) {
        if (btnEl.classList.contains('local-ai-course-assistant__btn-speak--active')) {
            stopAllTts();
            UI.setSpeakingState(msgEl, false);
            return;
        }

        // Stop any other message currently playing.
        stopAllTts();

        UI.setSpeakingState(msgEl, true);
        // v5.1.2: visible loading indicator. The fetch-decode-play chain can
        // take a couple of seconds even on a healthy provider (longer if the
        // OS speech engine is initializing), so without this the button
        // appears to do nothing for that window. The CSS pulse on
        // --loading gives the learner immediate feedback that the click
        // registered. Cleared in the audio-onstart hooks below so the
        // pulse stops the moment audio actually plays.
        btnEl.classList.add('local-ai-course-assistant__btn-speak--loading');
        ttsLoadingBtn = btnEl;

        // Show a stop button below the speaking message.
        var messagesContainer = UI.getElements().messages;
        if (messagesContainer) {
            ttsStopBtn = document.createElement('button');
            ttsStopBtn.className = 'aica-stop-stream-btn aica-tts-stop-btn';
            ttsStopBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">'
                + '<rect x="4" y="4" width="16" height="16" rx="2"/></svg> Stop reading';
            ttsStopBtn.addEventListener('click', function() {
                stopAllTts();
                UI.setSpeakingState(msgEl, false);
            });
            messagesContainer.appendChild(ttsStopBtn);
        }

        // Unlock AudioContext synchronously within the user gesture (required for iOS Chrome).
        // This must happen before any async operation; decoding/playing in the
        // fetch callback is then safe because the context is already running.
        getOrCreateAudioCtx();

        const onDone = function() {
            UI.setSpeakingState(msgEl, false);
            UI.stopWordHighlight();
            removeTtsStopButton();
        };

        const ttsUrl = getTtsUrl();
        if (ttsUrl) {
            const cleanText = Speech.cleanTextForSpeech(text);
            const wordSpans = UI.startWordHighlight(msgEl, cleanText);
            speakWithOpenAI(text, ttsUrl, onDone, wordSpans, cleanText);
        } else {
            // Browser TTS: enable word-by-word highlighting via onboundary events.
            const cleanText = Speech.cleanTextForSpeech(text);
            const wordSpans = UI.startWordHighlight(msgEl, cleanText);
            // v5.1.2: browser TTS does not have a "fetch + decode" loading
            // window in the same sense, and we have no clean onstart hook.
            // Clear the loading indicator immediately so the button does not
            // pulse forever when the browser engine is the slow-to-start one.
            clearTtsLoadingState();
            Speech.speak(text, onDone, wordSpans ? function(charIndex) {
                UI.highlightWordAt(wordSpans, charIndex);
            } : null);
        }
    };

    /**
     * Add a user message to the chat and History tab.
     *
     * @param {string} text
     * @param {number|null} ts
     * @param {{skipHistory?:boolean}=} options
     * @returns {HTMLElement}
     */
    const addUserMsg = function(text, ts, options) {
        options = options || {};
        if (!options.skipHistory) {
            recordConversationMessage('user', text, ts || Date.now());
        }
        return UI.addMessage('user', text, null, ts || null);
    };

    /**
     * Add an assistant message with the speak button always present (when TTS is available).
     * Use this instead of UI.addMessage('assistant', ...) everywhere so every
     * assistant bubble consistently has the speaker icon.
     *
     * @param {string}      text  Message text
     * @param {number|null} ts    Optional Unix timestamp (ms)
     * @param {{skipHistory?:boolean,sourceType?:string|null,sourceCmid?:string|null,sourceUrl?:string,sourceTitle?:string,alreadyClean?:boolean}=} options
     * @returns {HTMLElement}
     */
    const addAssistantMsg = function(text, ts, options) {
        options = options || {};
        const parsed = options.alreadyClean ? {
            text: (text || '') + '',
            suggestions: [],
            sourceType: options.sourceType || null,
            sourceCmid: options.sourceCmid || null,
        } : parseAssistantDecorators(text);
        const displayText = parsed.text;
        const sourceType = options.sourceType || parsed.sourceType;
        const sourceCmid = options.sourceCmid || parsed.sourceCmid;
        if (!options.skipHistory) {
            recordConversationMessage('assistant', displayText, ts || Date.now());
        }
        const fn = (getTtsUrl() || Speech.isTTSSupported()) ? handleSpeak : null;
        const el = UI.addMessage('assistant', displayText, fn, ts || null);
        // For history-loaded messages, create a clickable pill with course URL.
        if (sourceType && el) {
            var histMeta = {
                courseurl: (new URL('/course/view.php?id=' + courseId,
                    window.location.origin)).href,
                pageurl: '',
                pagetitle: ''
            };
            // v7.8.4: the server stores which pill the answer showed and says, for
            // this learner, where it can link (#310). An activity pill gets its name
            // and link back; a page pill links to that page.
            if (options.sourceUrl) {
                if (sourceType === 'activity' && sourceCmid) {
                    histMeta.modules = {};
                    histMeta.modules[sourceCmid] = {url: options.sourceUrl, title: options.sourceTitle || ''};
                } else if (sourceType === 'page') {
                    histMeta.pageurl = options.sourceUrl;
                    histMeta.pagetitle = options.sourceTitle || '';
                } else {
                    histMeta.courseurl = options.sourceUrl;
                }
            }
            el.appendChild(createSourcePill(sourceType, histMeta, sourceCmid));
        }
        return el;
    };

    /**
     * Set the quiz button's active/inactive visual state.
     *
     * @param {HTMLElement|null} quizBtn
     * @param {boolean}         active
     */
    const setQuizBtnActive = function(quizBtn, active) {
        if (!quizBtn) {
            return;
        }
        quizBtn.classList.toggle('local-ai-course-assistant__btn-quiz--active', active);
        quizBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
        // Expand the drawer to fit quiz content; shrink back when done.
        const drawer = document.getElementById('local-ai-course-assistant-drawer');
        if (drawer) {
            drawer.classList.toggle('local-ai-course-assistant__drawer--quiz', active);
        }
    };

    /**
     * Handle quiz button click -- toggles quiz mode on/off.
     */
    const handleQuiz = function() {
        const root = document.getElementById('local-ai-course-assistant');
        const quizBtn = root ? root.querySelector('.local-ai-course-assistant__btn-quiz') : null;

        // If quiz mode is already active, cancel it.
        if (quizModeActive) {
            quizModeActive = false;
            setQuizBtnActive(quizBtn, false);
            UI.hideQuizSetup();
            // Remove any running quiz card.
            if (root) {
                const activeQuiz = root.querySelector('.aica-quiz');
                if (activeQuiz) {
                    activeQuiz.remove();
                }
            }
            return;
        }

        // Activate quiz mode.
        quizModeActive = true;
        setQuizBtnActive(quizBtn, true);

        UI.showQuizSetup(
            quizTopics,
            learningObjectives,
            moduleTitles,
            currentPageTitle,
            function onStart(count, topic, difficulty) {
                UI.hideQuizSetup();
                UI.showTyping(true);

                // Pass cmid when "Current page" is selected (topic = '') on a module page.
                const cmidForQuiz = (!topic && currentPageId > 0) ? currentPageId : 0;
                Repo.generateQuiz(
                    courseId,
                    count,
                    topic,
                    cmidForQuiz,
                    difficulty || 'medium'
                ).then(function(result) {
                    UI.showTyping(false);
                    if (!result.success) {
                        quizModeActive = false;
                        setQuizBtnActive(quizBtn, false);
                        // The academic-integrity lock is not a retryable failure, so it must
                        // not borrow the generic "please try again" wording. The server sends
                        // back the same branded, translated notice the drawer shows.
                        if (result.errorcode === 'quizlocked' && result.error) {
                            addAssistantMsg(result.error);
                            return;
                        }
                        Str.get_string('chat:quiz_error', 'local_ai_course_assistant').then(function(msg) {
                            addAssistantMsg(msg);
                            return;
                        }).catch(function() {
                            window.console && console.warn('[SOLA quiz] could not load the quiz error string');
                        });
                        return;
                    }
                    let pendingQuizChips = null;
                    var onQuizAnswer = function(payload) {
                        if (!payload || !payload.objectiveid) {
                            return;
                        }
                        Repo.recordObjectiveAttempt(courseId, payload.objectiveid, !!payload.iscorrect)
                            .catch(function() { /* mastery recording is non-critical */ });
                    };
                    // 8.6.0 (#382): suggested next steps in the summary. The server decides whether they are on
                    // (mastery on for the course, site setting on, no graded attempt open) and returns nothing
                    // otherwise, so the summary is unchanged there.
                    var quizNextSteps = {
                        fetch: function(results) {
                            return Repo.getQuizNextSteps(courseId, results);
                        },
                        respond: function(action, response) {
                            return Repo.respondQuizNextStep(courseId, action, response);
                        },
                        onPractice: function() {
                            if (root) {
                                const activeQuiz = root.querySelector('.aica-quiz');
                                if (activeQuiz) {
                                    activeQuiz.remove();
                                }
                            }
                            quizModeActive = false;
                            setQuizBtnActive(quizBtn, false);
                            handleQuiz();
                        },
                    };
                    UI.showQuiz(result.questions, result.topic, function onFinish(score, total, topic) {
                        quizModeActive = false;
                        setQuizBtnActive(quizBtn, false);
                        // Track quiz result in localStorage.
                        try {
                            const histKey = 'aica_quiz_history_' + courseId;
                            const hist = JSON.parse(localStorage.getItem(histKey) || '[]');
                            hist.push({topic: topic, score: score, total: total, date: Date.now()});
                            if (hist.length > 50) { hist.splice(0, hist.length - 50); }
                            localStorage.setItem(histKey, JSON.stringify(hist));
                        } catch (e) { /**/ }
                        // Post score-specific encouragement to chat.
                        const pctVal = total > 0 ? Math.round((score / total) * 100) : 0;
                        var encourageMsg;
                        if (pctVal >= 80) {
                            encourageMsg = 'Quiz complete: **' + score + '/' + total + '** (' + pctVal + '%) on *' + topic + '*. ' +
                                'Excellent work! You clearly understand this material. Ready for a new challenge?';
                        } else if (pctVal >= 50) {
                            encourageMsg = 'Quiz complete: **' + score + '/' + total + '** (' + pctVal + '%) on *' + topic + '*. ' +
                                'Solid effort! A quick review of the tricky parts will get you even further.';
                        } else {
                            encourageMsg = 'Quiz complete: **' + score + '/' + total + '** (' + pctVal + '%) on *' + topic + '*. ' +
                                'This topic trips a lot of people up, but that\'s OK. Let\'s review the material together and try again.';
                        }
                        addAssistantMsg(encourageMsg);
                        // Prepare adaptive follow-up chips for when user exits the summary.
                        const pct = total > 0 ? score / total : 0;
                        if (pct < 0.5) {
                            pendingQuizChips = ['Review this topic with me', 'Explain what I got wrong', 'Give me easier questions'];
                        } else if (pct < 0.8) {
                            pendingQuizChips = ['Go deeper on this topic', 'What should I focus on?', 'Quiz me again'];
                        } else {
                            pendingQuizChips = ['Give me harder questions', 'Move to the next topic', 'What else should I learn?'];
                        }
                    }, function onExit() {
                        quizModeActive = false;
                        setQuizBtnActive(quizBtn, false);
                        showStartersWithChips();
                        if (pendingQuizChips) {
                            const chips = pendingQuizChips;
                            pendingQuizChips = null;
                            setTimeout(function() { UI.showSuggestions(chips, handleSuggestionClick); }, 150);
                        }
                    }, onQuizAnswer, quizNextSteps);
                }).catch(function() {
                    UI.showTyping(false);
                    quizModeActive = false;
                    setQuizBtnActive(quizBtn, false);
                    Str.get_string('chat:quiz_error', 'local_ai_course_assistant').then(function(msg) {
                        addAssistantMsg(msg);
                        return;
                    }).catch(function() {
                        window.console && console.warn('[SOLA quiz] could not load the quiz error string');
                    });
                });
            },
            function onCancel() {
                quizModeActive = false;
                setQuizBtnActive(quizBtn, false);
                UI.hideQuizSetup();
                showStartersWithChips();
            }
        );
    };

    /**
     * Save the current page/topic as the most recent study session topic.
     * Called after the user sends a message.
     */
    const updateLastSession = function() {
        try {
            const topic = currentPageTitle || (quizTopics && quizTopics[0] ? quizTopics[0].name : '');
            if (!topic) {
                return;
            }
            const key = 'aica_last_session_' + courseId;
            localStorage.setItem(key, JSON.stringify({topic: topic, ts: Date.now()}));
        } catch (e) { /**/ }
    };

    /**
     * Show a personalised welcome-back assistant message + action chips if there
     * is a recent session to continue.  Called on widget open (after history loads).
     */
    const checkWelcomeBack = function() {
        try {
            const key = 'aica_last_session_' + courseId;
            const stored = JSON.parse(localStorage.getItem(key) || 'null');
            if (!stored || !stored.topic) {
                return;
            }
            const lastSessionTs = normalizeTimestamp(stored.ts);
            if (!lastSessionTs) {
                return;
            }

            const msSince = Math.max(0, Date.now() - lastSessionTs);
            const hoursSince = msSince / 3600000;
            if (hoursSince < 1) {
                return; // Less than 1 hour — skip welcome back
            }
            const daysSince = msSince / 86400000;
            if (daysSince > 14) {
                return; // Too long ago
            }
            const topic = stored.topic;
            const name = firstName || 'there';

            // Study stats line.
            let studyNote = '';
            try {
                const sessions = JSON.parse(localStorage.getItem('aica_study_sessions_' + courseId) || '[]');
                if (sessions.length >= 2) {
                    const totalMins = sessions.reduce(function(sum, s) { return sum + (s.minutes || 0); }, 0);
                    studyNote = '\n\nYou\'ve completed **' + sessions.length + ' study sessions** (' + totalMins + ' min total) in this course.';
                }
            } catch (e) { /**/ }

            // Quiz note for the same topic.
            let quizNote = '';
            let chipSuffix = '';
            try {
                const hist = JSON.parse(localStorage.getItem('aica_quiz_history_' + courseId) || '[]');
                for (var i = hist.length - 1; i >= 0; i--) {
                    if (hist[i].topic && hist[i].topic.toLowerCase().indexOf(topic.toLowerCase().slice(0, 8)) >= 0) {
                        const pct = Math.round((hist[i].score / hist[i].total) * 100);
                        quizNote = '\n\nYour last quiz on **' + hist[i].topic + '** scored **' + pct + '%**.';
                        chipSuffix = ' (last quiz: ' + pct + '%)';
                        break;
                    }
                }
            } catch (e) { /**/ }

            const daysAgo = Math.max(1, Math.round(daysSince));
            const timeStr = formatRelativeTimestamp(lastSessionTs) || 'recently';

            // Extended re-engagement for 5+ day absence.
            let msg;
            let chips;
            if (daysSince >= 5) {
                msg = 'Welcome back, **' + name + '**! It\'s been a while (' + daysAgo + ' days). \ud83d\udc4b\n\n' +
                    'No worries, picking back up is what matters most. ' +
                    'Last time you were working on **' + topic + '**.' +
                    studyNote + quizNote +
                    '\n\nWould you like a quick refresher, or would you rather start fresh?';
                chips = [
                    'Give me a refresher on ' + topic,
                    'Continue: ' + topic + chipSuffix,
                    'What should I focus on?',
                    'Start fresh'
                ];
            } else {
                msg = 'Welcome back, **' + name + '**! \ud83d\udc4b\n\n' +
                    'Last time you were studying **' + topic + '** (' + timeStr + ').' +
                    studyNote + quizNote +
                    '\n\nWould you like to pick up where you left off?';
                chips = [
                    'Continue: ' + topic + chipSuffix,
                    'Show my progress',
                    'Start something new'
                ];
            }

            // Show after a brief delay so history messages render first.
            setTimeout(function() {
                addAssistantMsg(msg);
                setTimeout(function() {
                    UI.showSuggestions(chips, handleSuggestionClick);
                }, 150);
            }, 600);
        } catch (e) { /**/ }
    };

    /**
     * Handle the Review & Practice chip (legacy Quick Study flow).
     * Shows a time picker + topic selector (with objectives/modules sub-select),
     * recent sessions with Resume buttons, then sends a focused study prompt.
     */
    const handleQuickStudy = function() {
        const root = document.getElementById('local-ai-course-assistant');
        const drawer = root ? root.querySelector('.local-ai-course-assistant__drawer') : null;
        if (!drawer) {
            return;
        }

        // Toggle: if already open, close it.
        const existing = drawer.querySelector('.aica-study-setup');
        if (existing) {
            existing.remove();
            showStartersWithChips();
            return;
        }

        // Hide messages/starters while panel is showing.
        drawer.classList.add('local-ai-course-assistant__drawer--quiz-setup');

        const panel = document.createElement('div');
        panel.className = 'aica-study-setup aica-quiz-setup';

        // Title.
        const title = document.createElement('h3');
        title.className = 'aica-quiz-setup__title';
        title.textContent = 'Review & Practice';
        panel.appendChild(title);

        // --- Recent sessions ---
        try {
            const sessions = JSON.parse(localStorage.getItem('aica_study_sessions_' + courseId) || '[]');
            const recent = sessions.slice(-3).reverse();
            if (recent.length > 0) {
                const recentLabel = document.createElement('p');
                recentLabel.className = 'aica-quiz-setup__label';
                recentLabel.textContent = 'Recent review sessions';
                panel.appendChild(recentLabel);

                const recentList = document.createElement('div');
                recentList.className = 'aica-study-setup__recent-list';
                recent.forEach(function(sess) {
                    const item = document.createElement('div');
                    item.className = 'aica-study-setup__recent-item';

                    const info = document.createElement('span');
                    info.className = 'aica-study-setup__recent-info';
                    const dateStr = new Date(sess.ts).toLocaleDateString(undefined, {month: 'short', day: 'numeric'});
                    info.textContent = sess.topic + ' \u00b7 ' + sess.minutes + ' min \u00b7 ' + dateStr;
                    item.appendChild(info);

                    const resumeBtn = document.createElement('button');
                    resumeBtn.type = 'button';
                    resumeBtn.className = 'aica-study-setup__resume-btn';
                    resumeBtn.textContent = 'Continue';
                    resumeBtn.addEventListener('click', function() {
                        panel.remove();
                        drawer.classList.remove('local-ai-course-assistant__drawer--quiz-setup');
                        const prompt = 'Let\'s continue reviewing and practicing "' + sess.topic +
                            '" from where I left off. Briefly remind me what we covered, then help ' +
                            'me practice the next most important thing.';
                        UI.getElements().input.value = prompt;
                        UI.autoResizeInput();
                        UI.updateSendButton();
                        handleSend();
                    });
                    item.appendChild(resumeBtn);
                    recentList.appendChild(item);
                });
                panel.appendChild(recentList);
            }
        } catch (e) { /**/ }

        // --- Time picker ---
        const timeLabel = document.createElement('p');
        timeLabel.className = 'aica-quiz-setup__label';
        timeLabel.textContent = 'How much time do you have to review?';
        panel.appendChild(timeLabel);

        const timeRow = document.createElement('div');
        timeRow.className = 'aica-quiz-setup__count-row';
        const times = [5, 10, 15, 30];
        let selectedMinutes = 10;
        times.forEach(function(n) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'aica-quiz-setup__count-btn' +
                (n === selectedMinutes ? ' aica-quiz-setup__count-btn--selected' : '');
            btn.textContent = n + ' min';
            btn.dataset.mins = n;
            btn.addEventListener('click', function() {
                selectedMinutes = n;
                timeRow.querySelectorAll('.aica-quiz-setup__count-btn').forEach(function(b) {
                    b.classList.toggle('aica-quiz-setup__count-btn--selected',
                        parseInt(b.dataset.mins) === selectedMinutes);
                });
            });
            timeRow.appendChild(btn);
        });
        panel.appendChild(timeRow);

        // --- Topic selector ---
        const topicLabel = document.createElement('p');
        topicLabel.className = 'aica-quiz-setup__label';
        topicLabel.textContent = 'What would you like to review?';
        panel.appendChild(topicLabel);

        const select = document.createElement('select');
        select.className = 'aica-quiz-setup__topic-select';

        const addOption = function(value, text) {
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = text;
            select.appendChild(opt);
        };

        addOption('__guided__', 'AI-guided (based on your progress)');
        if (currentPageTitle) {
            addOption('', currentPageTitle + ' (current page)');
        }

        const hasObjectives = Array.isArray(learningObjectives) && learningObjectives.length > 0;
        const hasModules = Array.isArray(moduleTitles) && moduleTitles.length > 0;
        if (hasObjectives) {
            addOption('__objectives__', 'Learning objectives\u2026');
        }
        if (hasModules) {
            addOption('__modules__', 'Module topics\u2026');
        }
        if (Array.isArray(quizTopics) && quizTopics.length > 0) {
            quizTopics.forEach(function(t) { addOption(t.name, t.name); });
        }
        addOption('__custom__', 'Custom topic\u2026');
        panel.appendChild(select);

        // Sub-selector for objectives/modules (hidden until parent chosen).
        const subSelect = document.createElement('select');
        subSelect.className = 'aica-quiz-setup__topic-select aica-quiz-setup__sub-select';
        subSelect.style.display = 'none';
        panel.appendChild(subSelect);

        // Custom input.
        const customInput = document.createElement('input');
        customInput.type = 'text';
        customInput.className = 'aica-quiz-setup__custom-input';
        customInput.placeholder = 'Enter a topic...';
        customInput.style.display = 'none';
        panel.appendChild(customInput);

        select.addEventListener('change', function() {
            customInput.style.display = select.value === '__custom__' ? '' : 'none';
            if (select.value === '__custom__') { customInput.focus(); }

            const isObj = select.value === '__objectives__';
            const isMod = select.value === '__modules__';
            subSelect.style.display = (isObj || isMod) ? '' : 'none';
            if (isObj || isMod) {
                subSelect.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = '\u2014 select a sub-topic \u2014';
                subSelect.appendChild(placeholder);
                const items = isObj ? learningObjectives : moduleTitles;
                items.forEach(function(item) {
                    const opt = document.createElement('option');
                    opt.value = item.name;
                    opt.textContent = item.name;
                    subSelect.appendChild(opt);
                });
            }
        });

        // Start button.
        const startBtn = document.createElement('button');
        startBtn.type = 'button';
        startBtn.className = 'aica-quiz-setup__start';
        startBtn.textContent = 'Start review';
        startBtn.addEventListener('click', function() {
            let topic;
            if (select.value === '__custom__') {
                topic = customInput.value.trim() || 'this topic';
            } else if (select.value === '__objectives__' || select.value === '__modules__') {
                topic = subSelect.value || null;
                if (!topic) { subSelect.focus(); return; }
            } else if (select.value === '__guided__') {
                topic = null;
            } else {
                topic = select.value || currentPageTitle;
            }

            panel.remove();
            drawer.classList.remove('local-ai-course-assistant__drawer--quiz-setup');

            let prompt;
            if (topic) {
                prompt = 'I have ' + selectedMinutes + ' minutes. Please help me review and ' +
                    'practice "' + topic + '" in a focused ' + selectedMinutes +
                    '-minute session. Start with the most important concept, keep responses ' +
                    'concise, and quiz me or coach me step by step.';
            } else {
                prompt = 'I have ' + selectedMinutes + ' minutes to review and practice. Based ' +
                    'on my recent activity and this course, what should I focus on? Give me a ' +
                    'focused ' + selectedMinutes + '-minute review session \u2014 start immediately ' +
                    'with the most important topic, keep responses concise, and include practice.';
            }

            // Track study session.
            try {
                const sessionKey = 'aica_study_sessions_' + courseId;
                const sessions = JSON.parse(localStorage.getItem(sessionKey) || '[]');
                sessions.push({topic: topic || 'AI-guided', minutes: selectedMinutes, ts: Date.now()});
                if (sessions.length > 20) { sessions.splice(0, sessions.length - 20); }
                localStorage.setItem(sessionKey, JSON.stringify(sessions));
            } catch (e) { /**/ }

            const els = UI.getElements();
            els.input.value = prompt;
            UI.autoResizeInput();
            UI.updateSendButton();
            handleSend();
        });
        panel.appendChild(startBtn);

        // Cancel button.
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'aica-quiz-setup__cancel';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.addEventListener('click', function() {
            panel.remove();
            drawer.classList.remove('local-ai-course-assistant__drawer--quiz-setup');
            showStartersWithChips();
        });
        panel.appendChild(cancelBtn);

        // Same mount rule as every other runtime panel: above the input area,
        // not appended past the footer and the bottom nav.
        UI.mountPanel(drawer, panel);
    };

    /**
     * Show a dedicated progress panel in the drawer listing study sessions and quiz history.
     */
    const handleShowProgress = function() {
        const root = document.getElementById('local-ai-course-assistant');
        const drawer = root ? root.querySelector('.local-ai-course-assistant__drawer') : null;
        if (!drawer) { return; }

        // Toggle.
        const existing = drawer.querySelector('.aica-progress-panel');
        if (existing) { existing.remove(); return; }

        const panel = document.createElement('div');
        panel.className = 'aica-progress-panel aica-settings-panel';

        // Header.
        const header = document.createElement('div');
        header.className = 'aica-settings-panel__header';
        const titleEl = document.createElement('span');
        titleEl.className = 'aica-settings-panel__title';
        titleEl.textContent = 'My Progress';
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'aica-settings-panel__close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML =
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18"' +
            ' fill="currentColor" aria-hidden="true"><path d="M19 6.41L17.59 5 12 10.59 6.41 5' +
            ' 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>';
        closeBtn.addEventListener('click', function() { panel.remove(); });
        header.appendChild(titleEl);
        header.appendChild(closeBtn);
        panel.appendChild(header);

        const content = document.createElement('div');
        content.className = 'aica-settings-panel__content';

        // Study sessions section.
        const sessSection = document.createElement('div');
        sessSection.className = 'aica-settings-panel__section';
        const sessHead = document.createElement('h3');
        sessHead.className = 'aica-settings-panel__section-title';
        let sessions = [];
        try { sessions = JSON.parse(localStorage.getItem('aica_study_sessions_' + courseId) || '[]'); } catch (e) { /**/ }
        sessHead.textContent = 'Review & Practice sessions (' + sessions.length + ')';
        sessSection.appendChild(sessHead);
        if (sessions.length === 0) {
            const p = document.createElement('p');
            p.className = 'aica-settings-panel__empty-note';
            p.textContent = 'No review sessions yet. Start a Review & Practice session!';
            sessSection.appendChild(p);
        } else {
            const totalMins = sessions.reduce(function(s, x) { return s + (x.minutes || 0); }, 0);
            const totalPara = document.createElement('p');
            totalPara.className = 'aica-settings-panel__empty-note';
            totalPara.style.marginBottom = '6px';
            totalPara.textContent = sessions.length + ' sessions \u00b7 ' + totalMins + ' minutes total';
            sessSection.appendChild(totalPara);
            sessions.slice().reverse().slice(0, 10).forEach(function(sess) {
                const item = document.createElement('div');
                item.className = 'aica-settings-panel__bookmark-item';
                const txt = document.createElement('p');
                txt.className = 'aica-settings-panel__bookmark-text';
                const dateStr = new Date(sess.ts).toLocaleDateString(undefined, {month: 'short', day: 'numeric'});
                txt.textContent = sess.topic + ' \u00b7 ' + sess.minutes + ' min \u00b7 ' + dateStr;
                item.appendChild(txt);
                sessSection.appendChild(item);
            });
        }
        content.appendChild(sessSection);

        // Quiz history section.
        const quizSection = document.createElement('div');
        quizSection.className = 'aica-settings-panel__section';
        const quizHead = document.createElement('h3');
        quizHead.className = 'aica-settings-panel__section-title';
        let quizHist = [];
        try { quizHist = JSON.parse(localStorage.getItem('aica_quiz_history_' + courseId) || '[]'); } catch (e) { /**/ }
        quizHead.textContent = 'Quiz history (' + quizHist.length + ')';
        quizSection.appendChild(quizHead);
        if (quizHist.length === 0) {
            const p = document.createElement('p');
            p.className = 'aica-settings-panel__empty-note';
            p.textContent = 'No quizzes taken yet.';
            quizSection.appendChild(p);
        } else {
            quizHist.slice().reverse().slice(0, 10).forEach(function(q) {
                const item = document.createElement('div');
                item.className = 'aica-settings-panel__bookmark-item';
                const txt = document.createElement('p');
                txt.className = 'aica-settings-panel__bookmark-text';
                const pct = q.total > 0 ? Math.round((q.score / q.total) * 100) : 0;
                const dateStr = q.date ? new Date(q.date).toLocaleDateString(undefined, {month: 'short', day: 'numeric'}) : '';
                txt.textContent = q.topic + ' \u00b7 ' + pct + '% \u00b7 ' + dateStr;
                item.appendChild(txt);
                quizSection.appendChild(item);
            });
        }
        content.appendChild(quizSection);

        // Clear progress button.
        const clearSection = document.createElement('div');
        clearSection.className = 'aica-settings-panel__section';
        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'aica-quiz-setup__cancel';
        clearBtn.style.cssText = 'display:block;width:100%;padding:10px;font-size:0.85em;';
        clearBtn.textContent = 'Clear all progress data';
        clearBtn.addEventListener('click', function() {
            if (!window.confirm('Clear all study sessions and quiz history for this course?')) { return; }
            try {
                localStorage.removeItem('aica_study_sessions_' + courseId);
                localStorage.removeItem('aica_quiz_history_' + courseId);
                localStorage.removeItem('aica_last_session_' + courseId);
            } catch (e) { /**/ }
            panel.remove();
        });
        clearSection.appendChild(clearBtn);
        content.appendChild(clearSection);

        panel.appendChild(content);
        UI.mountPanel(drawer, panel);
    };

    /**
     * Handle toggle button click.
     * Suppressed if the toggle was just used to drag-reposition the widget.
     * If the drawer is already open, acts like the Home button (shows starters).
     */
    const handleToggle = function() {
        if (UI.wasToggleDragged()) {
            return;
        }
        // If drawer is already open, act like the Home/Reset button.
        if (UI.isOpen()) {
            handleReset();
            return;
        }
        // Remove first-visit pulse on first click and mark course as visited.
        var toggleEl = document.getElementById('local-ai-course-assistant-toggle');
        var isFirstVisit = toggleEl && toggleEl.classList.contains('aica-first-visit');
        if (isFirstVisit) {
            toggleEl.classList.remove('aica-first-visit');
        }
        // Pre-apply welcome class before opening so the drawer doesn't flash
        // empty content on mobile before the welcome panel is injected.
        if (isFirstVisit) {
            UI.preWelcome();
        }
        // setBottomMode BEFORE toggleDrawer, not after. The drawer keeps its
        // --mode-history or --mode-voice class between opens, and both hide
        // .local-ai-course-assistant__input-area with display:none. Opening
        // first meant toggleDrawer chose its focus target while the input was
        // still hidden, so a learner who used History, closed the drawer and
        // reopened it got the drawer container rather than the message box.
        // Putting the drawer back in chat mode first makes the input real
        // before anything looks for it.
        //
        // The guard is belt and braces rather than load-bearing: handleToggle
        // has already returned through handleReset() above if the drawer was
        // open, so this is only ever reached on the way in. Kept so the call
        // cannot fire on a close if that early return is ever removed.
        if (!UI.isOpen()) {
            setBottomMode('chat', {force: true});
        }
        const opened = UI.toggleDrawer();
        if (opened) {
            syncVoicePanel();
            hydrateMasteryChip();
        }
        if (opened && attemptLocked && !historyLoaded) {
            // The learner has a quiz open in THIS course. Say so in the server's
            // own words, which name the remedy: submit or close the attempt.
            //
            // The flag is a page-render snapshot. Submitting the attempt in a
            // second tab leaves this one disabled until the page is reloaded, so
            // the notice says to reload rather than leaving the learner to
            // wonder why doing what it asked changed nothing.
            historyLoaded = true;
            UI.clearMessages();
            setConversationHistory([]);
            addAssistantMsg(attemptLockedNotice, null, {skipHistory: true});
            UI.setInputEnabled(false);
            UI.setModeButtonsEnabled(false);
            UI.setQuizButtonEnabled(false);
            return;
        }
        if (opened && quizLocked && !historyLoaded) {
            // Show quiz-locked notice instead of normal history/starters flow.
            // Explicitly clear any messages to prevent previous chat from being visible (cheating risk).
            historyLoaded = true;
            UI.clearMessages();
            setConversationHistory([]);
            Str.get_string('chat:quiz_locked', 'local_ai_course_assistant').then(function(msg) {
                addAssistantMsg(msg, null, {skipHistory: true});
                return;
            }).catch(function() {
                addAssistantMsg(brandShortName(document.getElementById('local-ai-course-assistant'))
                    + ' is paused during quizzes to support academic integrity. Good luck!', null, {skipHistory: true});
            });
            UI.setInputEnabled(false);
            return;
        }
        if (opened) {
            if (!historyLoaded) {
                loadHistory();
                updateStreak();
                checkWelcomeBack();
                checkSpacedRepetition();
            }
            checkAndShowIntro();
        }
    };

    /**
     * Check if user needs to see intro, show if needed.
     */
    const checkAndShowIntro = function() {
        const root = UI.getElements().root || document.getElementById('local-ai-course-assistant');
        if (!root || isIntroDismissed(root)) {
            return;
        }
        UI.showIntroModal(function() {
            markIntroDismissed(root);
        });
    };

    /**
     * Update the daily learning streak and show a notification if milestone reached.
     * Streak is per-course, stored in localStorage as {streak, lastDate} (date = YYYY-MM-DD).
     */
    const updateStreak = function() {
        try {
            const key = 'aica_streak_' + courseId;
            const today = new Date().toISOString().slice(0, 10); // YYYY-MM-DD
            const stored = JSON.parse(localStorage.getItem(key) || '{}');
            let streak = stored.streak || 0;
            const lastDate = stored.lastDate || '';

            if (lastDate === today) {
                // Already opened today -- no change, no notification.
                return;
            }

            const yesterday = new Date(Date.now() - 86400000).toISOString().slice(0, 10);
            if (lastDate === yesterday) {
                streak += 1; // Consecutive day.
            } else {
                streak = 1; // Gap or first time -- start fresh.
            }

            localStorage.setItem(key, JSON.stringify({streak: streak, lastDate: today}));

            // Show milestone notification (2+ day streaks).
            if (streak >= 2) {
                const label = streak + '-day learning streak!';
                UI.showNotification('\uD83D\uDD25 ' + label);
            }
        } catch (e) {
            // localStorage disabled -- skip silently.
        }
    };

    /**
     * Check for topics due for spaced repetition review (studied 3-7 days ago).
     * Shows a "Want a refresher?" chip if a topic qualifies. Runs once per session.
     */
    const checkSpacedRepetition = function() {
        try {
            var now = Date.now();
            var minAge = 3 * 86400000; // 3 days
            var maxAge = 14 * 86400000; // 14 days
            var shown = {};

            // Gather topics from study sessions and quiz history.
            var candidates = [];
            var sessions = JSON.parse(localStorage.getItem('aica_study_sessions_' + courseId) || '[]');
            sessions.forEach(function(s) {
                if (s.topic && !shown[s.topic]) {
                    var age = now - s.ts;
                    if (age >= minAge && age <= maxAge) {
                        candidates.push({topic: s.topic, age: age, type: 'study'});
                        shown[s.topic] = true;
                    }
                }
            });
            var quizHist = JSON.parse(localStorage.getItem('aica_quiz_history_' + courseId) || '[]');
            quizHist.forEach(function(q) {
                if (q.topic && !shown[q.topic]) {
                    var age = now - q.date;
                    if (age >= minAge && age <= maxAge) {
                        var pct = q.total > 0 ? Math.round((q.score / q.total) * 100) : 0;
                        candidates.push({topic: q.topic, age: age, type: 'quiz', pct: pct});
                        shown[q.topic] = true;
                    }
                }
            });

            if (candidates.length === 0) { return; }

            // Pick the best candidate: prioritise low quiz scores, then oldest.
            candidates.sort(function(a, b) {
                if (a.type === 'quiz' && b.type !== 'quiz') { return -1; }
                if (b.type === 'quiz' && a.type !== 'quiz') { return 1; }
                if (a.type === 'quiz' && b.type === 'quiz') { return a.pct - b.pct; }
                return b.age - a.age;
            });
            var best = candidates[0];
            var daysAgo = Math.round(best.age / 86400000);

            // Check if we've already shown a spaced rep nudge for this topic recently.
            var nudgeKey = 'aica_sr_nudge_' + courseId;
            var lastNudge = JSON.parse(localStorage.getItem(nudgeKey) || 'null');
            if (lastNudge && lastNudge.topic === best.topic && (now - lastNudge.ts) < 86400000) {
                return; // Already nudged about this topic today.
            }
            localStorage.setItem(nudgeKey, JSON.stringify({topic: best.topic, ts: now}));

            var label = best.type === 'quiz' && best.pct !== undefined
                ? best.topic + ' (scored ' + best.pct + '%, ' + daysAgo + 'd ago)'
                : best.topic + ' (' + daysAgo + 'd ago)';

            setTimeout(function() {
                var msg = 'Research shows that reviewing material a few days later strengthens memory. ' +
                    'You studied **' + best.topic + '** ' + daysAgo + ' days ago. Want a quick refresher?';
                addAssistantMsg(msg);
                setTimeout(function() {
                    UI.showSuggestions([
                        'Quick refresher on ' + best.topic,
                        'Quiz me on ' + best.topic,
                        'No thanks'
                    ], handleSuggestionClick);
                }, 150);
            }, 2000);
        } catch (e) { /**/ }
    };

    /**
     * Handle input keydown.
     *
     * @param {KeyboardEvent} e
     */
    const handleInputKeydown = function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            handleSend();
        }
    };

    /**
     * Show the chat greeting message (custom from admin settings, or default).
     */
    const showGreeting = function() {
        if (customGreeting) {
            var msg = customGreeting
                .replace(/\{\{firstname\}\}/gi, firstName || 'there')
                .replace(/\{\{coursename\}\}/gi, courseName);
            addAssistantMsg(msg, null, {skipHistory: true});
            return;
        }
        var rootEl = document.getElementById('local-ai-course-assistant');
        var shortName = (rootEl && rootEl.dataset.shortname) || 'SOLA';
        // The server always sends the configured (or this site's neutral) names; these are last-resort fallbacks.
        var displayName = (rootEl && rootEl.dataset.displayname) || shortName;
        var institutionName = (rootEl && rootEl.dataset.institution) || '';
        // Build identity string: "SOLA (Online Learning Assistant)" or just the short name if they match.
        var identity = shortName;
        if (displayName && displayName !== shortName) {
            identity = shortName + ' (' + displayName + ')';
        }
        Str.get_string('chat:greeting', 'local_ai_course_assistant').then(function(greeting) {
            // Resolve brand tokens from the configured names. [[tutorshort]] keeps
            // the old identity expansion ("Short (Full Name)"); the other three map
            // to their configured values via the brand-token map on the widget root.
            var brand = {};
            try { brand = JSON.parse((rootEl && rootEl.dataset.brandtokens) || '{}'); } catch (e) { brand = {}; }
            var msg = greeting
                .replace(/\[\[tutorshort\]\]/g, identity)
                .replace(/\[\[tutorname\]\]/g, brand.tutorname || displayName)
                .replace(/\[\[uniname\]\]/g, brand.uniname || institutionName)
                .replace(/\[\[unishort\]\]/g, brand.unishort || institutionName);
            // Replace the remaining placeholders with configured values.
            msg = msg.replace('{$a}', firstName || 'there');
            msg = msg.replace('{INSTITUTION}', institutionName);
            addAssistantMsg(msg, null, {skipHistory: true});
            return;
        }).catch(function() {
            addAssistantMsg('Hi, ' + (firstName || 'there') + '! I\'m ' + identity +
                ', your ' + institutionName + ' online learning assistant.', null, {skipHistory: true});
        });
    };

    /**
     * Load conversation history.
     */
    const loadHistory = function() {
        historyLoaded = true;
        Repo.getHistory(courseId).then(function(result) {
            setConversationHistory(result && result.messages ? result.messages : []);
            if (result.messages && result.messages.length > 0) {
                let lastSuggestions = [];
                let pendingLangAsk = '';
                let lastUserText = '';
                let prevDateKey = null;
                const today = new Date();
                const yesterday = new Date(today);
                yesterday.setDate(today.getDate() - 1);

                result.messages.forEach(function(msg) {
                    // Insert date separator when conversation day changes.
                    if (msg.timecreated) {
                        const d = new Date(msg.timecreated * 1000);
                        const dateKey = d.toDateString();
                        if (dateKey !== prevDateKey) {
                            prevDateKey = dateKey;
                            let label;
                            if (dateKey === today.toDateString()) {
                                label = 'Today';
                            } else if (dateKey === yesterday.toDateString()) {
                                label = 'Yesterday';
                            } else {
                                label = d.toLocaleDateString(undefined, {
                                    month: 'long', day: 'numeric', year: 'numeric'
                                });
                            }
                            UI.addDateSeparator(label);
                        }
                    }

                    let text = msg.message;
                    if (msg.role === 'assistant') {
                        const parsed = parseAssistantDecorators(text);
                        text = parsed.text;
                        lastSuggestions = parsed.suggestions;
                        lastChatChips = parsed.suggestions.slice();
                        pendingLangAsk = msg.lang_ask ? msg.lang_ask : '';
                        addAssistantMsg(text, msg.timecreated ? msg.timecreated * 1000 : null, {
                            skipHistory: true,
                            // The stored copy has its markers stripped, so the pill comes from
                            // what the server saved with the message (v7.8.4, #310).
                            sourceType: msg.source_type || parsed.sourceType,
                            sourceCmid: msg.source_cmid ? String(msg.source_cmid) : parsed.sourceCmid,
                            sourceUrl: msg.source_url || '',
                            sourceTitle: msg.source_title || '',
                            alreadyClean: true,
                        });
                    } else {
                        lastUserText = text;
                        addUserMsg(text, msg.timecreated ? msg.timecreated * 1000 : null, {
                            skipHistory: true,
                        });
                    }
                });
                UI.scrollToBottom(true);

                // If returning after a break (last message > 2 hours ago), show re-engagement chips.
                const lastMsg = result.messages[result.messages.length - 1];
                const lastTs = lastMsg && lastMsg.timecreated ? lastMsg.timecreated * 1000 : 0;
                const twoHours = 2 * 60 * 60 * 1000;
                if (lastTs && (Date.now() - lastTs) > twoHours) {
                    UI.showSuggestions(
                        ['Continue our conversation', 'Quiz me on what we covered', 'What should I focus on next?'],
                        handleSuggestionClick
                    );
                } else if (pendingLangAsk && lastMsg.role === 'assistant' && lastUserText) {
                    // The last thing SOLA did was ask about switching language: put the buttons back.
                    showLangSwitchChoice(pendingLangAsk, lastUserText, true);
                } else if (lastSuggestions.length) {
                    // Re-show chips from the last assistant message that had them.
                    UI.showSuggestions(lastSuggestions, handleSuggestionClick);
                }
            } else {
                showGreeting();
            }
        }).catch(function() {
            setConversationHistory([]);
            showGreeting();
        });
    };

    /**
     * Whether the practice quiz is available on this surface.
     *
     * False in support mode. Suppressing the starter chip is not enough on its
     * own: quiz is also reachable by TYPING ("quiz me on the introduction"),
     * which detectQuizIntent intercepts, and through the SOLA_NEXT fallback
     * chips, which offer "Quiz me on this" independently of the starter list.
     * generate_quiz is still gated on the per-course capability, so every one of
     * those routes ends in an error for a support learner.
     *
     * @returns {boolean}
     */
    const isQuizEnabled = function() {
        // Resolve the widget root here rather than closing over one. There is no
        // module-level `root` in this file -- every sibling helper takes it as a
        // parameter -- so a bare reference is a ReferenceError at call time, not
        // a quiet undefined. The first version of this function had exactly that
        // bug, and because the throw happened inside the send handler it killed
        // the whole turn: three Behat chat scenarios failed with the assistant
        // reply never rendering. Same resolution as getDefaultVoice().
        const el = (UI.getElements && UI.getElements().root)
            || document.getElementById('local-ai-course-assistant');
        return !!(el && el.dataset.quizEnabled === '1');
    };

    /**
     * Detect whether the user's message is requesting a practice quiz.
     * Used to intercept natural-language quiz requests (e.g. from STT)
     * and route them to the interactive quiz UI instead of plain chat.
     *
     * @param {string} text
     * @returns {boolean}
     */
    const detectQuizIntent = function(text) {
        return /quiz\s+me|test\s+me|give\s+(?:me\s+)?a\s+quiz|practice\s+quiz|take\s+a\s+quiz|let'?s\s+(?:do\s+a\s+)?quiz|quiz\s+(?:me\s+)?on|quiz\s+(?:me\s+)?about|test\s+my\s+knowledge/i.test(text);
    };

    /**
     * Fetch and render the Learning Mastery Chip. No-ops on the server if
     * mastery isn't enabled for the course, so we can call unconditionally.
     * The chip element itself only exists when the template was rendered
     * with masterychipenabled = true, so ui.js no-ops quietly when the
     * per-course toggle is off.
     */
    const hydrateMasteryChip = function() {
        var els = UI.getElements();
        if (!els.masteryChip) {
            return;
        }
        Promise.all([
            Repo.getMasterySummary(courseId),
            Str.get_strings([
                {key: 'mastery:chip_label', component: 'local_ai_course_assistant'},
                {key: 'mastery:status_mastered', component: 'local_ai_course_assistant'},
                {key: 'mastery:status_learning', component: 'local_ai_course_assistant'},
                {key: 'mastery:status_not_started', component: 'local_ai_course_assistant'},
                {key: 'mastery:popover_empty', component: 'local_ai_course_assistant'},
            ]),
        ]).then(function(results) {
            var summary = results[0];
            var strings = results[1];
            UI.renderMasteryChip(summary, strings[0], {
                mastered: strings[1],
                learning: strings[2],
                not_started: strings[3],
                empty: strings[4],
            });
            return;
        }).catch(function() {
            UI.hideMasteryChip();
        });
    };

    /**
     * Hydrate the Progress dashboard tab. Fetches the mastery summary and
     * the per-objective list, then hands them to UI.renderMasteryDashboard
     * along with an Ask-about callback that prefills the composer with a
     * templated study prompt and switches back to Chat mode.
     *
     * Safe to call repeatedly; UI side is idempotent.
     */
    const hydrateMasteryDashboard = function() {
        var root = document.getElementById('local-ai-course-assistant');
        if (!root) { return; }
        if (!root.querySelector('.local-ai-course-assistant__progress-panel')) { return; }
        Promise.all([
            Repo.getMasterySummary(courseId),
            Str.get_strings([
                {key: 'mastery:ask_about', component: 'local_ai_course_assistant'},
                {key: 'mastery:ask_template', component: 'local_ai_course_assistant'},
            ]),
        ]).then(function(results) {
            var summary = results[0];
            var askLabel = results[1][0];
            var askTemplate = results[1][1];
            UI.renderMasteryDashboard(summary, function(obj) {
                // Switch to chat, prefill composer, focus.
                UI.setMode('chat');
                var prompt = (askTemplate || 'Help me practice {$a}.').replace('{$a}', obj.title);
                UI.setInputValue(prompt);
                UI.focusInput();
            }, function() {
                hydrateMasteryDashboard();
            }, askLabel);
            return;
        }).catch(function() {
            // Fail quiet: dashboard tab simply renders empty.
        });
    };

    /** @type {string} sessionStorage key for languages the learner declined to switch to. */
    const LANG_HOLD_KEY = 'aica_lang_hold';

    /**
     * Languages the learner said "keep my language" to during this browser session.
     *
     * @returns {Array<string>}
     */
    const getLangHold = function() {
        try {
            return (sessionStorage.getItem(LANG_HOLD_KEY) || '').split(',').filter(function(c) {
                return c && Speech.getLangInfo(c);
            });
        } catch (e) {
            return [];
        }
    };

    /**
     * Remember that the learner does not want SOLA to ask again about a language.
     *
     * @param {string} code
     */
    const addLangHold = function(code) {
        const held = getLangHold();
        if (held.indexOf(code) === -1) {
            held.push(code);
        }
        try {
            sessionStorage.setItem(LANG_HOLD_KEY, held.join(','));
        } catch (e) { /**/ }
    };

    /**
     * Change SOLA's saved language and everything that shows it.
     *
     * @param {string} code ISO 639-1 code.
     */
    const applyLanguageChoice = function(code) {
        const info = Speech.getLangInfo(code);
        if (!info) {
            return;
        }
        Speech.setLang(code);
        UI.setLangLabel(info.name);
        updateStarterTexts(code);
        updateUiTextsForLang(code);
    };

    /**
     * Offer the two answers to "switch SOLA to the language you wrote in?".
     *
     * The buttons carry each language's own name, so they read correctly
     * whatever language the learner can read and need no translations. Yes
     * saves the new language and asks the question again in it; No keeps the
     * saved language, remembers the refusal so SOLA does not ask again this
     * session, and asks the question again in the saved language.
     *
     * @param {string} code Language the learner wrote in.
     * @param {string} originalText The question that prompted the ask.
     * @param {boolean} [quiet] True when redrawing the buttons from saved history: offer them if they still
     *                          make sense, and never send anything on the learner's behalf.
     */
    const showLangSwitchChoice = function(code, originalText, quiet) {
        const wrote = Speech.getLangInfo(code);
        const savedCode = Speech.getSavedLang() || Speech.getLang();
        const saved = savedCode ? Speech.getLangInfo(savedCode) : null;
        if (!wrote || !saved || savedCode === code || getLangHold().indexOf(code) !== -1) {
            // Nothing sensible to offer, or the learner already said no to this
            // language: answer the question in the saved language. Deferred
            // because the stream that asked has not released the send lock yet.
            if (!quiet) {
                askAgainPinned(originalText);
            }
            return;
        }
        UI.showSuggestions([wrote.native, saved.native], function(label) {
            if (sending) {
                // A reply is already streaming (the learner typed something
                // else). Changing the language now would save it and then lose
                // the question, so leave the choice for the next ask.
                return;
            }
            UI.clearSuggestions();
            if (label === wrote.native) {
                applyLanguageChoice(code);
                handleSend({text: originalText, lang: code});
            } else {
                addLangHold(code);
                handleSend({text: originalText, pinned: true});
            }
        });
    };

    /**
     * Send a question again, this time answered in the saved language without
     * another ask.
     *
     * @param {string} text The learner's original question.
     */
    const askAgainPinned = function(text) {
        setTimeout(function() {
            handleSend({text: text, pinned: true});
        }, 0);
    };

    /**
     * Handle sending a message.
     */
    const handleSend = function(opts) {
        if (quizLocked || attemptLocked) {
            return;
        }
        // A click handler passes its Event here; only our own resend carries text.
        const resend = (opts && typeof opts.text === 'string') ? opts : null;
        const text = resend ? resend.text : UI.getInputValue();
        if (!text || sending) {
            return;
        }

        // Route typed text through the active voice session (Practice Speaking or Pronunciation).
        if (Live.isConnected()) {
            UI.clearInput();
            UI.autoResizeInput();
            UI.updateSendButton();
            Live.sendText(text);
            return;
        }
        if (Voice.isConnected()) {
            UI.clearInput();
            UI.autoResizeInput();
            UI.updateSendButton();
            Voice.sendText(text);
            return;
        }

        // Intercept quiz intent (e.g. from STT: "quiz me on the introduction")
        // and route to the interactive quiz UI instead of plain chat.
        if (isQuizEnabled() && detectQuizIntent(text)) {
            UI.clearInput();
            UI.autoResizeInput();
            UI.updateSendButton();
            UI.hideStarters();
            handleQuiz();
            return;
        }

        setBottomMode('chat', {force: true});
        // A pending language question is answered by sending something else.
        UI.clearSuggestions();
        sending = true;
        sessionMessageCount++;
        UI.hideStarters();
        UI.setInputEnabled(false);
        UI.clearInput();
        var inputEl = UI.getElements().input;
        if (inputEl) { inputEl.removeAttribute('aria-invalid'); }

        // Track last session topic for personalized welcome-back.
        updateLastSession();

        // 8.7.0 (#384): the attached image goes with this message only, then leaves the composer. The resend after the
        // language question carries the same image again (the model has not answered about it yet); any other send
        // drops that held image.
        const sentImage = resend ? resendImage : (imageCtl ? imageCtl.take() : null);
        resendImage = null;
        if (sentImage && !resend) {
            imageCtl.clear(false);
        }

        // Add user message. A resend after the language question is the same
        // question again, so it does not get a second bubble.
        if (!resend) {
            addUserMsg(sentImage ? text + '\n\n[image attached]' : text, null);
        }
        UI.showTyping(true);

        // Accumulated response text.
        let fullText = '';

        // Start SSE stream, including language preference and page context if available.
        const postData = {
            sesskey: sessKey,
            courseid: courseId,
            message: text,
        };
        // Reply language: the question's own language outranks the saved SOLA
        // language, which outranks the browser's. The server decides per
        // message; it is told the language to fall back on, whether the learner
        // saved it, and any language they already said no to this session.
        const currentLang = resend && resend.lang ? resend.lang : Speech.getLang();
        if (currentLang) {
            postData.lang = currentLang;
            postData.langsource = (resend && resend.lang) ? 'saved' : Speech.getLangSource();
            if (resend && resend.pinned && postData.langsource === 'saved') {
                postData.langsource = 'pinned';
            }
        }
        if (resend) {
            postData.resend = 1;
        }
        if (sentImage) {
            postData.image = sentImage.base64;
        }
        const heldLangs = getLangHold();
        if (heldLangs.length) {
            postData.langhold = heldLangs.join(',');
        }
        if (currentPageId) {
            postData.pageid = currentPageId;
        }
        if (currentPageTitle) {
            postData.pagetitle = currentPageTitle;
        }
        try {
            var coachStyle = localStorage.getItem('aica_coaching_style');
            if (coachStyle) { postData.coachingstyle = coachStyle; }
        } catch (e) { /**/ }

        // Detect time constraint in user message (e.g. "I only have 10 minutes").
        var timeMatch = text.match(/(?:i\s+(?:only\s+)?have|got)\s+(\d+)\s*min/i);
        if (timeMatch) {
            postData.timelimit = parseInt(timeMatch[1], 10);
        }

        // First-generation student support.
        try {
            if (localStorage.getItem('aica_firstgen') === '1') { postData.firstgen = 1; }
        } catch (e) { /**/ }

        // Accessibility: reading-level adjustment (v3.9.21). Flows from the
        // settings panel a11y row → SSE → context_builder injects the
        // appropriate plain-language directive into the system prompt.
        try {
            var rl = localStorage.getItem('aica_a11y_reading_level');
            if (rl === 'simple' || rl === 'standard') {
                postData.readinglevel = rl;
            }
        } catch (e) { /**/ }

        // Course completion percentage.
        var rootEl = document.getElementById('local-ai-course-assistant');
        var completionPct = rootEl ? (parseInt(rootEl.dataset.completionpct, 10) || 0) : 0;
        if (completionPct > 0) {
            postData.completion = completionPct;
        }
        // Interaction type for analytics tracking.
        if (quizModeActive) {
            postData.interaction_type = 'quiz';
        } else if (practiceSessionType === 'conversation') {
            postData.interaction_type = 'practice_conversation';
        } else if (practiceSessionType === 'pronunciation') {
            postData.interaction_type = 'practice_pronunciation';
        } else if (typeof activeBottomMode !== 'undefined' && activeBottomMode === 'voice') {
            postData.interaction_type = 'voice';
        } else {
            postData.interaction_type = 'chat';
        }
        var llmSelection = getResolvedLlmSelection(rootEl);
        if (llmSelection.enabled && llmSelection.provider && llmSelection.model) {
            postData.provider = llmSelection.provider;
            postData.model = llmSelection.model;
        }
        if (contextDebugEnabled) {
            postData.clienturl = window.location.href;
            postData.clienttitle = document.title || '';
            postData.pageheading = getContextDebugHeading();
            postData.bodyclasses = document.body ? document.body.className : '';
            if (rootEl && rootEl.dataset.pagetype) {
                postData.clientpagetype = rootEl.dataset.pagetype;
            }
            if (rootEl && rootEl.dataset.modname) {
                postData.clientmodname = rootEl.dataset.modname;
            }
            if (rootEl && rootEl.dataset.contextLevel) {
                postData.clientcontextlevel = rootEl.dataset.contextLevel;
            }
            updateContextDebugRequest(postData);
        }

        // Show the stop button immediately so the user can cancel before any tokens arrive.
        var stopStreamHandler = function() {
            if (streamController) {
                streamController.abort();
                streamController = null;
            }
            UI.showTyping(false);
            if (fullText) {
                const parsed = parseAssistantDecorators(fullText);
                UI.finishStreaming(parsed.text, (getTtsUrl() || Speech.isTTSSupported()) ? handleSpeak : null);
                recordConversationMessage('assistant', parsed.text, Date.now());
            } else {
                UI.removeStopButton();
            }
            sending = false;
            UI.setInputEnabled(true);
        };
        UI.showStopButton(stopStreamHandler);

        streamMeta = null;
        streamController = SSE.startStream(sseUrl, postData, {
            onMeta: function(meta) {
                streamMeta = meta;
                UI.setStreamCitations(meta && meta.citations ? meta.citations : []);
            },
            onDebug: function(payload) {
                updateContextDebugServer(payload);
            },
            onToken: function(token) {
                if (!fullText) {
                    // First token — create the streaming message element (stop button already visible).
                    UI.startStreaming(null);
                }
                fullText += token;
                // Strip SOLA_NEXT / SOURCE / SOLA_SCORE tags, complete or partial,
                // so they never appear in the typewriter.
                UI.updateStreamContent(stripStreamingDecorators(fullText));
            },
            onReplace: function(data) {
                // 8.4.0: a guidance rule changed the answer already streamed (blocked, or a check line added). The
                // server saved the new text; show it in place of what streamed, and let onDone finish as usual.
                if (!data || typeof data.replace !== 'string') {
                    return;
                }
                if (!fullText) {
                    UI.startStreaming(null);
                }
                // Shown like every streamed frame, without [SOLA_NEXT] or [SOURCE:] markers; the raw text is kept so
                // onDone still reads the chips and the source from it.
                if (UI.replaceStreamContent(stripStreamingDecorators(data.replace), data.messageid)) {
                    fullText = data.replace;
                }
            },
            onDone: function(doneData) {
                UI.showTyping(false);
                if (fullText) {
                    const parsed = parseAssistantDecorators(fullText);
                    UI.finishStreaming(parsed.text, (getTtsUrl() || Speech.isTTSSupported()) ? handleSpeak : null);
                    // Set message ID on the element for thumbs up/down rating.
                    if (doneData && doneData.messageid) {
                        var msgEl = getLastAssistantMessageEl();
                        if (msgEl) {
                            msgEl.dataset.messageid = doneData.messageid;
                        }
                    }
                    // The answer ran out of output tokens: say so rather than
                    // presenting the cut-off text as a finished answer.
                    if (doneData && doneData.truncated) {
                        UI.markMessageTruncated(getLastAssistantMessageEl(), doneData.truncatednote || '');
                    }
                    // 8.5.0 (#383): which saved information this reply used, if any.
                    applyPersonalizationDone(doneData ? doneData.personalization : null);
                    // Append clickable source pill using SSE metadata (page/course URLs + modules map).
                    // parsed.* comes from the model's [SOURCE:] marker; the
                    // fallback reads the passages it cited with [[c:N]].
                    var derived = parsed.sourceType ? null : deriveSourceFromCitations(fullText, streamMeta);
                    var pillType = parsed.sourceType || (derived ? derived.type : null);
                    var pillCmid = parsed.sourceType ? parsed.sourceCmid : (derived ? derived.cmid : null);
                    if (pillType) {
                        var lastMsgEl = getLastAssistantMessageEl();
                        if (lastMsgEl) {
                            var slot = lastMsgEl.querySelector('.local-ai-course-assistant__msg-source-slot');
                            if (slot) {
                                slot.appendChild(createSourcePill(pillType, streamMeta, pillCmid));
                            } else {
                                lastMsgEl.appendChild(createSourcePill(pillType, streamMeta, pillCmid));
                            }
                        }
                    }
                    recordConversationMessage('assistant', parsed.text, Date.now());
                    // Handle inline score data if present.
                    if (parsed.scoreData && practiceSessionType) {
                        handleScoreData(parsed.scoreData, practiceSessionType);
                    }
                    if (parsed.langAnswer) {
                        // The learner typed yes or no to the language question.
                        if (parsed.langAnswer.verdict === 'set') {
                            applyLanguageChoice(parsed.langAnswer.code);
                        } else {
                            addLangHold(parsed.langAnswer.code);
                        }
                    }
                    if (parsed.langAsked) {
                        // 8.7.0 (#384): held for the resend the language buttons make.
                        resendImage = sentImage;
                        // The model asked whether to switch language instead of
                        // answering; the buttons are the answer. With no usable
                        // language to offer, the question is simply answered.
                        showLangSwitchChoice(parsed.langSwitch || '', text);
                    } else if (parsed.suggestions.length) {
                        lastChatChips = parsed.suggestions.slice();
                        UI.showSuggestions(parsed.suggestions, handleSuggestionClick);
                    } else if (parsed.text.trim().length > 0) {
                        // Smart fallback chips: comprehension-focused for long responses.
                        const wordCount = parsed.text.trim().split(/\s+/).length;
                        const chips = (wordCount > 120
                            ? ['Quiz me on this', 'Summarize this', 'Give me an example']
                            : ['Tell me more', 'Give me an example', 'Quiz me on this'])
                            .filter(function(c) {
                                return isQuizEnabled() || c !== 'Quiz me on this';
                            });
                        lastChatChips = chips.slice();
                        UI.showSuggestions(chips, handleSuggestionClick);
                    }
                } else if (doneData && doneData.truncated && doneData.truncatednote) {
                    // The whole budget went before any answer text arrived, so
                    // there is no bubble to annotate. Without this the learner
                    // saw nothing at all.
                    addAssistantMsg(doneData.truncatednote);
                }
                // Study break nudge after ~30 messages in one session.
                if (!breakNudgeShown && sessionMessageCount >= 30) {
                    breakNudgeShown = true;
                    setTimeout(function() {
                        addAssistantMsg(
                            "You've been studying for a while, nice dedication! " +
                            "Research shows short breaks improve retention. " +
                            "Consider stepping away for 5\u201310 minutes, then come back refreshed. \ud83d\udcaa"
                        );
                    }, 1500);
                }
                // Check if survey should be triggered after enough messages.
                checkSurveyTrigger();
                sending = false;
                streamController = null;
                UI.setInputEnabled(true);
            },
            onError: function(errorMsg, errorData) {
                UI.showTyping(false);
                if (fullText) {
                    const parsed = parseAssistantDecorators(fullText);
                    UI.finishStreaming(parsed.text);
                    if (parsed.sourceType) {
                        var errLastMsgEl = getLastAssistantMessageEl();
                        if (errLastMsgEl) {
                            errLastMsgEl.appendChild(createSourcePill(parsed.sourceType, streamMeta, parsed.sourceCmid));
                        }
                    }
                    recordConversationMessage('assistant', parsed.text, Date.now());
                }
                window.console && console.error('[SOLA]', errorMsg); // eslint-disable-line no-console
                var inputEl = UI.getElements().input;
                if (inputEl) { inputEl.setAttribute('aria-invalid', 'true'); }
                // Show error as assistant message.
                // Detect specific HTTP error patterns for categorised responses.
                // sse_client.js reports its own transport failures in English; never show those raw.
                const transportKeys = {
                    'Unknown error': 'chat:error',
                    'Stream payload exceeded safety cap': 'chat:error_stream_cap',
                    'Stream payload line exceeded safety cap': 'chat:error_stream_cap',
                    'Stream connection failed': 'chat:error_stream_connection',
                };
                if (errorData && errorData.imagerefused && typeof errorMsg === 'string') {
                    // 8.7.0 (#384): the server refused the image and said why, and how to carry on in text.
                    addAssistantMsg(errorMsg);
                } else if (typeof errorMsg === 'string' && transportKeys[errorMsg.trim()]) {
                    uiText(transportKeys[errorMsg.trim()]).then(addAssistantMsg).catch(function() { /**/ });
                } else if (errorMsg.includes('401') || errorMsg.includes('auth')) {
                    Str.get_string('chat:error_auth', 'local_ai_course_assistant').then(function(msg) {
                        addAssistantMsg(msg);
                        return;
                    }).catch(function() {
                        addAssistantMsg('Authentication error. Please contact your administrator.');
                    });
                } else if (errorMsg.includes('429') || errorMsg.includes('rate')) {
                    Str.get_string('chat:error_ratelimit', 'local_ai_course_assistant').then(function(msg) {
                        addAssistantMsg(msg);
                        return;
                    }).catch(function() {
                        addAssistantMsg('Too many requests. Please wait a moment.');
                    });
                } else if (errorMsg.includes('503') || errorMsg.includes('502') || errorMsg.includes('500')) {
                    Str.get_string('chat:error_unavailable', 'local_ai_course_assistant').then(function(msg) {
                        addAssistantMsg(msg);
                        return;
                    }).catch(function() {
                        addAssistantMsg('Service temporarily unavailable.');
                    });
                } else {
                    // If the server sent a plain user-friendly message, show it directly.
                    // Otherwise fall back to the generic error string.
                    const isPlain = errorMsg && typeof errorMsg === 'string'
                        && !errorMsg.trim().startsWith('<')
                        && errorMsg.length < 400;
                    if (isPlain) {
                        addAssistantMsg(errorMsg);
                    } else {
                        Str.get_string('chat:error', 'local_ai_course_assistant').then(function(msg) {
                            addAssistantMsg(msg);
                            return;
                        }).catch(function() {
                            addAssistantMsg('Sorry, something went wrong. Please try again.');
                        });
                    }
                }
                sending = false;
                streamController = null;
                UI.setInputEnabled(true);
                if (sentImage) {
                    // 8.7.0 (#384): the question is never lost with the image. Put it back in the box so it can be
                    // sent as text, and say how (the server's refusal already says so; any other failure gets it here).
                    if (!(errorData && errorData.imagerefused) && imageCtl && imageCtl.failedText()) {
                        addAssistantMsg(imageCtl.failedText());
                    }
                    if (!UI.getInputValue()) {
                        UI.setInputValue(text);
                    }
                    UI.updateSendButton();
                }
            },
        });
    };

    /**
     * 8.5.0 (#383): the per-chat "Pause personalization for this chat" toggle. Present only when the server rendered
     * it (site setting on and goals, memory notes or the learning profile on). The server enforces the pause on every
     * turn; this sends the learner's choice and then shows whatever state the server reports back.
     *
     * @param {HTMLElement} root The widget root.
     */
    const bindPersonalizationControl = function(root) {
        const wrap = root ? root.querySelector('.local-ai-course-assistant__pers') : null;
        const btn = wrap ? wrap.querySelector('.local-ai-course-assistant__pers-toggle') : null;
        if (!btn) {
            return;
        }
        let busy = false;
        btn.addEventListener('click', function() {
            if (busy) {
                return;
            }
            busy = true;
            const want = btn.getAttribute('aria-pressed') !== 'true';
            btn.setAttribute('aria-busy', 'true');
            const settle = function() {
                busy = false;
                btn.removeAttribute('aria-busy');
            };
            Repo.setPersonalizationPause(courseId, want).then(function(result) {
                UI.setPersonalizationPaused(wrap, !!(result && result.paused));
                settle();
                return result;
            }).catch(function() {
                UI.setPersonalizationPaused(wrap, !want);
                if (wrap.dataset.togglefailed) {
                    UI.showNotification(wrap.dataset.togglefailed, 'error');
                }
                settle();
            });
        });
    };

    /**
     * 8.5.0 (#383): mirror the server's personalization state after a reply, and add the "this reply used your saved
     * ..." note under it when the reply used any.
     *
     * @param {Object|null} info The done event's personalization object, absent when the control is off.
     */
    const applyPersonalizationDone = function(info) {
        if (!info) {
            return;
        }
        const root = UI.getElements().root || document.getElementById('local-ai-course-assistant');
        UI.setPersonalizationPaused(root ? root.querySelector('.local-ai-course-assistant__pers') : null, !!info.paused);
        if (info.note) {
            UI.markMessagePersonalized(getLastAssistantMessageEl(), info);
        }
    };

    /**
     * Handle clear history.
     */
    const handleClear = function() {
        // v5.0.0 patch (Tomi UT round 2): Clear now wipes server-side history
        // too. Previously this only cleared the visible drawer + local JS
        // array, but the conversation_manager kept the prior turns in the DB
        // and re-included them on the next chat call — so a customised
        // persona or accumulated context kept leaking into "fresh" chats.
        // Per the audit, the ownership-checked external function exists at
        // local_ai_course_assistant_clear_history; we just have to call it.
        const wipe = function() {
            UI.clearMessages();
            setConversationHistory([]);
            // Server-side clear; failure is non-fatal (visible drawer still
            // wipes), but log to console so we notice in dev.
            Repo.clearHistory(courseId).then(function() {
                // 8.5.0 (#383): clearing deletes the chat row, so the next chat starts with personalization on.
                const root = UI.getElements().root || document.getElementById('local-ai-course-assistant');
                UI.setPersonalizationPaused(root ? root.querySelector('.local-ai-course-assistant__pers') : null, false);
                return null;
            }).catch(function(err) {
                if (typeof console !== 'undefined' && console.warn) {
                    console.warn('SOLA clearHistory failed:', err);
                }
            });
            showGreeting();
        };
        Str.get_string('chat:clear_confirm', 'local_ai_course_assistant').then(function(confirmMsg) {
            if (!window.confirm(confirmMsg)) { // eslint-disable-line no-alert
                return;
            }
            wipe();
        }).catch(function() {
            if (!window.confirm('Clear the visible messages?')) { // eslint-disable-line no-alert
                return;
            }
            wipe();
        });
    };

    /**
     * Handle copy conversation to clipboard.
     */
    const handleCopy = function() {
        const messages = UI.getMessages();
        if (messages.length === 0) {
            return;
        }

        // Format as markdown.
        const markdown = messages.map(function(msg) {
            var rootEl = els.root || document.getElementById('local-ai-course-assistant');
            const role = msg.role === 'user' ? 'You' : ((rootEl && rootEl.dataset.shortname) || (rootEl && rootEl.dataset.displayname) || 'SOLA');
            const timestamp = new Date(msg.timestamp || Date.now()).toLocaleString();
            return '**' + role + '** (' + timestamp + ')\n' + msg.content + '\n';
        }).join('\n---\n\n');

        // Copy to clipboard.
        navigator.clipboard.writeText(markdown).then(function() {
            Str.get_string('chat:copied', 'local_ai_course_assistant').then(function(successMsg) {
                UI.showNotification(successMsg, 'success');
            }).catch(function() {
                window.console && console.warn('[SOLA copy] could not load the copied string');
            });
        }).catch(function() {
            Str.get_string('chat:copy_failed', 'local_ai_course_assistant').then(function(errorMsg) {
                UI.showNotification(errorMsg, 'error');
            }).catch(function() {
                window.console && console.warn('[SOLA copy] could not load the copy-failed string');
            });
        });
    };

    return {
        init: init
    };
});
