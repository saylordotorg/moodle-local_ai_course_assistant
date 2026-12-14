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
 * AJAX repository for AI tutor chat.
 *
 * @module     local_ai_course_assistant/repository
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/ajax'], function(Ajax) {

    /**
     * Send a message (non-streaming fallback).
     *
     * @param {number} courseid
     * @param {string} message
     * @param {number} [pageid] Current document course-module ID (0 if none); scopes RAG retrieval.
     * @returns {Promise}
     */
    const sendMessage = function(courseid, message, pageid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_send_message',
            args: {courseid: courseid, message: message, pageid: pageid || 0},
        }])[0];
    };

    /**
     * Get conversation history.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getHistory = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_history',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Clear conversation history.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const clearHistory = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_clear_history',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * 8.5.0 (#383): pause or resume saved personalization for the caller's own chat in a course.
     *
     * @param {number} courseid
     * @param {boolean} paused
     * @returns {Promise} Resolves to {paused: boolean}, the state the server now enforces.
     */
    const setPersonalizationPause = function(courseid, paused) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_set_personalization_pause',
            args: {courseid: courseid, paused: !!paused},
        }])[0];
    };

    /**
     * Suggested next steps for a finished practice quiz (8.6.0, #382).
     *
     * @param {number} courseid
     * @param {Array} results [{objectiveid, correct}] one per answered question
     * @returns {Promise}
     */
    const getQuizNextSteps = function(courseid, results) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_quiz_next_steps',
            args: {courseid: courseid, results: results || []},
        }])[0];
    };

    /**
     * Add a suggested next step to the learner's own study plan, or dismiss it (8.6.0, #382).
     *
     * @param {number} courseid
     * @param {Object} action {objectiveid, cmid, token}
     * @param {string} response 'add' or 'dismiss'
     * @returns {Promise}
     */
    const respondQuizNextStep = function(courseid, action, response) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_respond_quiz_next_step',
            args: {
                courseid: courseid,
                objectiveid: action.objectiveid,
                cmid: action.cmid,
                token: action.token,
                response: response,
            },
        }])[0];
    };

    /**
     * Get client-side config.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getConfig = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_config',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Update or create a study plan.
     *
     * @param {number} courseid
     * @param {number} hoursPerWeek
     * @param {string} preferredDays
     * @param {string} preferredTime
     * @param {string} planData JSON string
     * @returns {Promise}
     */
    const updateStudyPlan = function(courseid, hoursPerWeek, preferredDays, preferredTime, planData) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_update_study_plan',
            args: {
                courseid: courseid,
                hours_per_week: hoursPerWeek,
                preferred_days: preferredDays || '',
                preferred_time: preferredTime || '',
                plan_data: planData || '{}',
            },
        }])[0];
    };

    /**
     * Get the current study plan.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getStudyPlan = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_study_plan',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Update reminder preferences.
     *
     * @param {number} courseid
     * @param {string} channel
     * @param {string} destination
     * @param {string} countryCode
     * @param {string} frequency
     * @param {boolean} enabled
     * @returns {Promise}
     */
    const updateReminderPreferences = function(courseid, channel, destination, countryCode, frequency, enabled) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_update_reminder_preferences',
            args: {
                courseid: courseid,
                channel: channel,
                destination: destination,
                country_code: countryCode || '',
                frequency: frequency || 'daily',
                enabled: enabled !== false,
            },
        }])[0];
    };

    /**
     * Get reminder preferences.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getReminderPreferences = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_reminder_preferences',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Save the user's preferred avatar.
     *
     * @param {string} avatar Avatar identifier (e.g. 'avatar_03')
     * @returns {Promise}
     */
    const saveAvatarPreference = function(avatar) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_save_avatar_preference',
            args: {avatar: avatar},
        }])[0];
    };

    /**
     * Dismiss the intro modal.
     *
     * @returns {Promise}
     */
    const dismissIntro = function() {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_dismiss_intro',
            args: {},
        }])[0];
    };

    /**
     * v4.0 / M3 — Record learner opt-in / opt-out for the weekly mastery
     * digest email on a given course.
     *
     * @param {number} courseid
     * @param {number} optin 1 to opt in, 0 to decline
     * @returns {Promise}
     */
    const setDigestOptin = function(courseid, optin) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_set_digest_optin',
            args: {courseid: courseid, optin: optin ? 1 : 0},
        }])[0];
    };

    /**
     * v4.1 / F1 — Structured next-best-action recommendations for the
     * focus-next chat starter and any consumer that wants the same shape.
     *
     * @param {number} courseid
     * @param {number} count Max recommendations (default 3)
     * @returns {Promise}
     */
    const getNextBestAction = function(courseid, count) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_next_best_action',
            args: {courseid: courseid, count: count || 3},
        }])[0];
    };

    /**
     * v5.9.0 — The learner's program learning path for a course (program,
     * position, course nodes with objectives + mastery). Resolves to
     * {has_path:false, courses:[]} when no program applies.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getLearningPath = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_learning_path',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * v4.1 / F3 — Aggregate count of other learners active on this course in
     * the last 15 minutes. Caller suppresses display when count is 0 or 1.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getActiveLearners = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_active_learners',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Generate a practice quiz.
     *
     * @param {number} courseid
     * @param {number} count       Number of questions (3–10)
     * @param {string} topic       Topic string, '__guided__', or ''
     * @param {number} cmid        Current module/page ID (0 if not on a resource page)
     * @param {string} difficulty  easy | medium | hard | auto (default medium)
     * @returns {Promise}
     */
    const generateQuiz = function(courseid, count, topic, cmid, difficulty) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_generate_quiz',
            args: {
                courseid: courseid,
                count: count || 3,
                topic: topic !== undefined ? topic : '__guided__',
                cmid: cmid || 0,
                difficulty: difficulty || 'medium',
            },
        }])[0];
    };

    /**
     * Get an ephemeral token for OpenAI Realtime voice mode.
     *
     * v5.3.5: ctx is an optional {pageid, pagetitle, lang} so the realtime
     * session is grounded in the same page-content + course-content prompt
     * the chat endpoint uses. Older callers can omit ctx; the server treats
     * the missing fields as 0/'' (course-only context, no page).
     *
     * @param {number} courseid
     * @param {Object} [ctx]
     * @returns {Promise}
     */
    const getRealtimeToken = function(courseid, ctx) {
        ctx = ctx || {};
        // Accept either camelCase (chat.js getRealtimeVoiceRequestContext)
        // or lowercase keys.
        const args = {
            courseid: courseid,
            pageid: parseInt(ctx.pageId || ctx.pageid, 10) || 0,
            pagetitle: ctx.pageTitle || ctx.pagetitle || '',
            lang: ctx.lang || '',
            langsource: ctx.langsource || '',
            // v7.0.5: the server assembles the voice-mode augmentation now, so
            // it needs the mode and its inputs. Previously the browser built the
            // text and pushed it with session.update, which replaced the
            // server's grounded prompt outright.
            mode: ctx.mode || 'conversation',
            topic: ctx.topic || '',
            phrase: ctx.phrase || '',
        };
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_realtime_token',
            args: args,
        }])[0];
    };

    /**
     * Report a Gemini Live session's length and Google's token counts when it ends (8.2.0).
     *
     * @param {number} courseid
     * @param {Object} usage {sessionId, durationSec, promptTokens, responseTokens}
     * @returns {Promise}
     */
    const recordLiveUsage = function(courseid, usage) {
        usage = usage || {};
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_record_live_usage',
            args: {
                courseid: courseid,
                sessionid: parseInt(usage.sessionId, 10) || 0,
                durationsec: parseInt(usage.durationSec, 10) || 0,
                prompttokens: parseInt(usage.promptTokens, 10) || 0,
                responsetokens: parseInt(usage.responseTokens, 10) || 0,
            },
        }])[0];
    };

    /**
     * Post one finished live voice turn for the guidance rules to check (8.4.0). Only called while the course's
     * answer safety mode is Watch or Enforce (get_realtime_token then returns the ticket).
     *
     * @param {number} courseid
     * @param {Object} turn {ticket, turn, question, answer, pageid}
     * @returns {Promise} {recorded, action: none|warn|block, text, wellbeing, reason}
     */
    const checkVoiceTurn = function(courseid, turn) {
        turn = turn || {};
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_check_voice_turn',
            args: {
                courseid: courseid,
                ticket: String(turn.ticket || ''),
                turn: parseInt(turn.turn, 10) || 0,
                question: String(turn.question || ''),
                answer: String(turn.answer || ''),
                pageid: parseInt(turn.pageid, 10) || 0,
            },
        }])[0];
    };

    /**
     * Submit user feedback.
     *
     * @param {number} courseid
     * @param {number} rating      1-5
     * @param {string} comment     Free-text feedback
     * @param {Object} deviceInfo  {browser, os, device, screen_size, user_agent, page_url}
     * @returns {Promise}
     */
    const submitFeedback = function(courseid, rating, comment, deviceInfo) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_submit_feedback',
            args: {
                courseid: courseid,
                rating: rating,
                comment: comment || '',
                browser: (deviceInfo && deviceInfo.browser) || '',
                os: (deviceInfo && deviceInfo.os) || '',
                device: (deviceInfo && deviceInfo.device) || '',
                screen_size: (deviceInfo && deviceInfo.screen_size) || '',
                user_agent: (deviceInfo && deviceInfo.user_agent) || '',
                page_url: (deviceInfo && deviceInfo.page_url) || '',
            },
        }])[0];
    };

    
    /**
     * Get the active survey for a course.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getSurvey = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_survey',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Submit survey responses.
     *
     * @param {number} surveyid
     * @param {number} courseid
     * @param {string} answersJson JSON array of {question_index, answer}
     * @returns {Promise}
     */
    const submitSurveyResponse = function(surveyid, courseid, answersJson) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_submit_survey_response',
            args: {surveyid: surveyid, courseid: courseid, answers: answersJson},
        }])[0];
    };

    /**
     * Get the active user testing task set for a course.
     *
     * @param {number} courseid
     * @returns {Promise}
     */
    const getUserTesting = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_usertesting',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Submit a user testing task response.
     *
     * @param {number} tasksetid
     * @param {number} courseid
     * @param {number} taskIndex
     * @param {number} rating
     * @param {string} answer
     * @param {number} messageCount
     * @param {number} sessionMinutes
     * @returns {Promise}
     */
    const submitUserTestingResponse = function(tasksetid, courseid, taskIndex, rating, answer, messageCount, sessionMinutes) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_submit_usertesting_response',
            args: {
                tasksetid: tasksetid,
                courseid: courseid,
                task_index: taskIndex,
                rating: rating || 0,
                answer: answer || '',
                message_count: messageCount || 0,
                session_minutes: sessionMinutes || 0,
            },
        }])[0];
    };

    /**
     * Get the active scoring rubric for a practice session type.
     *
     * @param {number} courseid
     * @param {string} type 'conversation' or 'pronunciation'
     * @returns {Promise}
     */
    const getRubric = function(courseid, type) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_rubric',
            args: {courseid: courseid, type: type},
        }])[0];
    };

    /**
     * Fetch the current mastery summary for the caller in a course.
     *
     * @param {number} courseid
     * @returns {Promise<{enabled:boolean, total:number, mastered:number, learning:number, not_started:number, objectives:Array}>}
     */
    const getMasterySummary = function(courseid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_get_mastery_summary',
            args: {courseid: courseid},
        }])[0];
    };

    /**
     * Record a single mastery attempt from a quiz answer. No-op on the server
     * when mastery isn't enabled for the course, so the client can call
     * unconditionally.
     *
     * @param {number} courseid
     * @param {number} objectiveid
     * @param {boolean} iscorrect
     * @returns {Promise<{recorded:boolean, status:string, score:number}>}
     */
    /**
     * Generate spaced-repetition flashcards from a course module via the
     * configured AI provider, persisting them server-side. v3.9.22.
     *
     * @param {number} courseid
     * @param {number} cmid
     * @param {number} count
     * @returns {Promise<{success:boolean, message:string, cards:Array}>}
     */
    const generateFlashcards = function(courseid, cmid, count) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_generate_flashcards',
            args: {
                courseid: courseid,
                cmid: cmid || 0,
                count: count || 5,
            },
        }])[0];
    };

    /**
     * Record that the learner opened the practice-quiz panel.
     *
     * v7.1.1: the Quiz Me chip opens a panel rather than sending a message, so
     * without this a press that never reached generation left no trace at all.
     *
     * @param {number} courseid
     * @param {number} cmid Activity the learner is on, 0 if none.
     * @returns {Promise} Resolves when recorded; failures are non-fatal.
     */
    const recordQuizOpen = function(courseid, cmid) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_record_quiz_open',
            args: {
                courseid: courseid,
                cmid: cmid || 0,
            },
        }])[0];
    };

    const recordObjectiveAttempt = function(courseid, objectiveid, iscorrect) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_record_objective_attempt',
            args: {
                courseid: courseid,
                objectiveid: objectiveid,
                iscorrect: iscorrect ? 1 : 0,
            },
        }])[0];
    };

    /**
     * Save a practice session score.
     *
     * @param {number} courseid
     * @param {number} rubricid
     * @param {string} sessionType
     * @param {string} scoresJson
     * @param {number} overallScore
     * @param {string} aiFeedback
     * @param {number} sessionDuration
     * @returns {Promise}
     */
    const savePracticeScore = function(courseid, rubricid, sessionType, scoresJson, overallScore, aiFeedback, sessionDuration) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_save_practice_score',
            args: {
                courseid: courseid,
                rubricid: rubricid,
                session_type: sessionType,
                scores: scoresJson,
                overall_score: overallScore,
                ai_feedback: aiFeedback || '',
                session_duration: sessionDuration || 0,
            },
        }])[0];
    };

    /**
     * Open a real-time talking-avatar session.
     *
     * Resolves with {ok, reason, error, session_rowid, embed_url, ...}: a
     * refusal (feature off, rate limited, a session already open, provider
     * unconfigured, upstream failure) resolves with ok:false and a message to
     * show, it does not reject. Only a capability or transport failure rejects.
     *
     * @param {number} courseid
     * @param {string} lang Two-letter ISO 639-1 hint, '' to let the provider decide.
     * @param {string} [greeting] Optional opening line.
     * @returns {Promise}
     */
    const startAvatarSession = function(courseid, lang, greeting) {
        return Ajax.call([{
            methodname: 'local_ai_course_assistant_start_avatar_session',
            args: {courseid: courseid, lang: lang || '', greeting: greeting || ''},
        }])[0];
    };

    return {
        sendMessage: sendMessage,
        startAvatarSession: startAvatarSession,
        getHistory: getHistory,
        clearHistory: clearHistory,
        setPersonalizationPause: setPersonalizationPause,
        getQuizNextSteps: getQuizNextSteps,
        respondQuizNextStep: respondQuizNextStep,
        getConfig: getConfig,
        updateStudyPlan: updateStudyPlan,
        getStudyPlan: getStudyPlan,
        updateReminderPreferences: updateReminderPreferences,
        getReminderPreferences: getReminderPreferences,
        dismissIntro: dismissIntro,
        setDigestOptin: setDigestOptin,
        getNextBestAction: getNextBestAction,
        getActiveLearners: getActiveLearners,
        generateQuiz: generateQuiz,
        saveAvatarPreference: saveAvatarPreference,
        getRealtimeToken: getRealtimeToken,
        recordLiveUsage: recordLiveUsage,
        checkVoiceTurn: checkVoiceTurn,
        submitFeedback: submitFeedback,
        getSurvey: getSurvey,
        submitSurveyResponse: submitSurveyResponse,
        getUserTesting: getUserTesting,
        submitUserTestingResponse: submitUserTestingResponse,
        getRubric: getRubric,
        savePracticeScore: savePracticeScore,
        recordQuizOpen: recordQuizOpen,
        recordObjectiveAttempt: recordObjectiveAttempt,
        getMasterySummary: getMasterySummary,
        generateFlashcards: generateFlashcards,
        getLearningPath: getLearningPath,
    };
});
