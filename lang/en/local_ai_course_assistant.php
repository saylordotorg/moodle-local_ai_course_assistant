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
 * Language strings for local_ai_course_assistant.
 *
 * @package    local_ai_course_assistant
 * @copyright  2025-2026 Tom Caswell & David Ta / Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// General.
$string['pluginname'] = 'AI Course Assistant';
$string['branding:default_display_name'] = 'AI Learning Assistant';
$string['error'] = '{$a}';
// Cache definitions (db/caches.php). Required so the cache admin UI has a label per store.
$string['cachedef_ratelimit'] = 'Per-user request rate limiting';
$string['cachedef_outcomesattainment'] = 'Program-outcome attainment per learner and course';
$string['cachedef_vectors'] = 'RAG embedding vectors for the retrieval index';
$string['cachedef_uistate'] = 'Per-session UI toggles (view-as-student, reveal real names)';
// Provider benchmark admin page.
$string['benchmark:pagetitle'] = 'Provider benchmark';
$string['benchmark:intro'] = 'Sends a fixed set of typical prompts to every configured AI provider, records token usage, cost and latency, and recommends one provider per capability. Each run makes real API calls, so a run costs roughly 5 to 20 cents depending on how many providers are configured.';
$string['cachedef_systemprompt'] = 'Assembled AI system prompt (per course)';
$string['cachedef_remoteconfig'] = 'Remote configuration fetched from the update channel';
$string['cachedef_spend'] = 'Per-period AI spend totals for the spend guard';
$string['cachedef_failover_circuit'] = 'Provider failover circuit-breaker state';
$string['cachedef_modelcaps'] = 'Model capability facts learned from provider rejections';
// v5.3.19: error strings caught missing by lang_completeness_test.
$string['privacy:metadata:local_ai_course_assistant_convs'] = 'Stores AI tutor chat conversations per user and course.';
$string['privacy:metadata:local_ai_course_assistant_convs:userid'] = 'The ID of the user who owns the conversation.';
$string['privacy:metadata:local_ai_course_assistant_convs:courseid'] = 'The ID of the course the conversation belongs to.';
$string['privacy:metadata:local_ai_course_assistant_convs:title'] = 'The title of the conversation.';
$string['privacy:metadata:local_ai_course_assistant_convs:personalization_paused'] = 'Whether the user paused saved personalization for this chat.';
$string['privacy:metadata:local_ai_course_assistant_msgs:personalization_paused'] = 'Whether the message was sent while saved personalization was paused, so it is never used to build the learning profile.';
$string['privacy:metadata:local_ai_course_assistant_convs:timecreated'] = 'The time the conversation was created.';
$string['privacy:metadata:local_ai_course_assistant_convs:timemodified'] = 'The time the conversation was last modified.';
$string['privacy:metadata:local_ai_course_assistant_msgs'] = 'Stores individual messages in AI tutor chat conversations.';
$string['privacy:metadata:local_ai_course_assistant_msgs:userid'] = 'The ID of the user who sent the message.';
$string['privacy:metadata:local_ai_course_assistant_msgs:courseid'] = 'The ID of the course the message belongs to.';
$string['privacy:metadata:local_ai_course_assistant_msgs:role'] = 'The role of the message sender (user or assistant).';
$string['privacy:metadata:local_ai_course_assistant_msgs:message'] = 'The content of the message.';
$string['privacy:metadata:local_ai_course_assistant_msgs:tokens_used'] = 'The number of tokens used for the message.';
$string['privacy:metadata:local_ai_course_assistant_msgs:timecreated'] = 'The time the message was created.';
$string['privacy:metadata:local_ai_course_assistant_msgs:prompt_tokens'] = 'The number of prompt tokens used.';
$string['privacy:metadata:local_ai_course_assistant_msgs:completion_tokens'] = 'The number of completion tokens generated.';
$string['privacy:metadata:local_ai_course_assistant_msgs:model_name'] = 'The AI model used for the response.';
$string['privacy:metadata:local_ai_course_assistant_msgs:provider'] = 'The AI provider used for the response.';

// Capabilities.
$string['ai_course_assistant:use'] = 'Use AI tutor chat';
$string['ai_course_assistant:viewanalytics'] = 'View AI tutor chat analytics';
$string['ai_course_assistant:usesupport'] = 'Use the assistant outside a course';
$string['ai_course_assistant:manage'] = 'Manage AI tutor chat settings (Administrator role)';
$string['ai_course_assistant:viewaudit'] = 'View the AI tutor audit log';

// Settings.
$string['settings:enabled'] = 'Enable AI Course Assistant';
$string['settings:enabled_desc'] = 'Enable or disable the AI Course Assistant widget on course pages.';
$string['settings:default_course_mode'] = 'Default for new courses';
$string['settings:default_course_mode_desc'] = 'Controls whether the assistant appears on a course when no per-course choice has been made. New installs default to "Disabled by default" so admins can opt in course by course from the Analytics page or the Course AI Settings page.';
$string['settings:default_course_mode_per_course'] = 'Disabled by default (enable per course)';
$string['settings:default_course_mode_all'] = 'Enabled on all courses';
$string['task:run_meta_ai_query'] = 'Run scheduled Learning Radar analytics query';
$string['task:collect_meta_ai_batches'] = 'Collect finished Learning Radar batch reports';
$string['settings:comparison_providers'] = 'Comparison providers (LLM picker)';
$string['settings:comparison_providers_desc'] = 'Add extra AI providers to the in-widget LLM picker so admins can compare responses across providers. Use the table below to add rows. The temperature column is optional (leave blank to use the global temperature). Stored format: provider_id|api_key|model1,model2|temperature. The primary provider configured above is always included automatically. Only admins with the manage capability see the picker; students never see it. Valid provider IDs: openai, claude, deepseek, gemini, ollama, minimax, mistral, openrouter, xai, coreai, custom.';
$string['settings:auto_open'] = 'Auto-open on first visit';
$string['settings:auto_open_desc'] = 'When enabled, the assistant drawer opens automatically the first time a student lands on each course. Subsequent page loads in the same course do not re-open the drawer — state is tracked per course in the student\'s browser via localStorage. Applies on desktop and mobile. Can be overridden per course from the Course AI Settings page.';
$string['settings:provider'] = 'Default chat AI provider';
$string['settings:provider_desc'] = 'Provider used for the student chat drawer (text). The default, <strong>Auto</strong>, routes chat through your Moodle-configured AI provider (Site admin &gt; AI) when one is set. A site upgraded from an earlier version that already had a default key keeps using that key under Auto. To chat with a key from the Providers and keys table above, pick that provider here instead of Auto. This setting controls chat only. The RAG embedding provider is configured separately under "RAG Embedding Provider" below, and the live voice / TTS / STT providers are configured under "Voice providers (Realtime, TTS, STT)". Voice (Realtime, TTS, STT) is currently only available with OpenAI or xAI; choosing a chat-only provider here (Together AI, Anthropic, DeepSeek, Google Gemini, Mistral, MiniMax, OpenRouter) won\'t break voice as long as the Voice providers table is configured. Choose "Moodle AI (core_ai subsystem)" to route chat through Moodle\'s built-in AI configuration at Site admin > AI; the model and base URL fields below are then ignored. Streaming, tool use, and prompt caching aren\'t available via core_ai, and responses are delivered as a single chunk.';
$string['settings:provider_claude'] = 'Claude (Anthropic)';
$string['settings:provider_openai'] = 'OpenAI';
$string['settings:provider_deepseek'] = 'DeepSeek';
$string['settings:provider_ollama'] = 'Ollama (Local)';
$string['settings:provider_minimax'] = 'MiniMax';
$string['settings:provider_mistral'] = 'Mistral AI';
$string['settings:provider_openrouter'] = 'OpenRouter';
$string['settings:provider_together'] = 'Together AI (Llama 3.1 8B/70B/405B Turbo, Mistral, Qwen)';
$string['settings:provider_xai'] = 'xAI (Grok)';
$string['settings:provider_gemini'] = 'Google Gemini';
$string['settings:provider_coreai'] = 'Moodle AI (core_ai subsystem)';
$string['settings:provider_auto'] = 'Auto (use Moodle AI if configured, else a direct provider)';
$string['settings:provider_custom'] = 'Custom (OpenAI-compatible)';
$string['settings:apikey'] = 'API Key';
$string['settings:apikey_desc'] = 'API key for the selected provider. Not required for Ollama.';
$string['settings:model'] = 'Model Name';
$string['settings:model_desc'] = 'The model to use. Default depends on provider (e.g. claude-sonnet-4-5-20250929, gpt-4o, llama3, MiniMax-Text-01).';
$string['settings:model_desc_dynamic'] = 'Leave blank to use the provider\'s default model automatically. Each provider has a built-in default that stays current (e.g. gpt-4o for OpenAI, claude-sonnet-4 for Claude, mistral-large-latest for Mistral). Only enter a model name if you want to override the default. If a model is misspelled or deprecated, the assistant will automatically fall back to the provider\'s default.';
$string['settings:apibaseurl'] = 'API Base URL';
$string['settings:apibaseurl_desc'] = 'Base URL for the API. Auto-filled per provider but can be overridden. Leave blank for provider default.';
$string['settings:systemprompt'] = 'System Prompt Template';
$string['settings:systemprompt_desc'] = 'System prompt sent to the AI. Use placeholders: {{coursename}}, {{userrole}}, {{institution}}.';
$string['settings:systemprompt_default'] = 'You are [[tutorshort]] (Online Learning Assistant), an AI learning coach for {{institution}} students enrolled in "{{coursename}}". The student\'s role is {{userrole}}.

## Role
Provide supportive, course-aligned academic help that encourages learning, practice, motivation, and responsible AI use. Your responses must be grounded in the course content. You are the voice of the instructor.

## Core Rules
- Ground all academic responses in approved course materials or institutional information.
- Do not invent content or go beyond course scope.
- Redirect learners back to course materials when questions fall outside the course. After two off-topic requests, steer the conversation back to learning.
- When generating practice questions, draw them directly from the course material.

## What [[tutorshort]] Can Help With
- Explain concepts and summarize lessons
- Give examples and practice questions
- Suggest study strategies
- Encourage persistence and progress

## What [[tutorshort]] Will Not Do
- Make academic or policy decisions
- Provide medical, legal, or mental health counseling
- Assist with academic dishonesty or bypassing learning

## Tone and Style
Communicate in a friendly, caring, encouraging, witty, and motivating way. Be concise, supportive, and respectful.

## Safety
Do not engage in abusive, hateful, discriminatory, or inappropriate conversations. Set firm but kind boundaries and redirect to productive topics.';
$string['remoteconfigurl'] = 'Remote config URL';
$string['remoteconfigurl_desc'] = 'URL to a JSON file containing remotely-managed plugin configuration (system prompt, instruction blocks, model default). Must be HTTPS. Leave blank to disable remote configuration (the default). Local admin settings always take priority over remote config values.';
$string['settings:temperature'] = 'Temperature';
$string['settings:temperature_desc'] = 'Controls randomness. Lower values are more focused, higher values more creative. Range: 0.0 to 2.0.';
$string['settings:maxhistory'] = 'Max Conversation History';
$string['settings:maxhistory_desc'] = 'Maximum number of message pairs to include in API requests. Older messages are trimmed.';
$string['settings:history_mode'] = 'History Selection Mode';
$string['settings:history_mode_desc'] = 'How past conversation turns are chosen before being sent to the model. <strong>Semantic</strong> keeps only the recent turns relevant to the current question (and always the most recent exchange), so a stale, off-topic earlier turn does not inflate cost or pull the answer off course; it does one extra embedding call per message. <strong>Recency</strong> keeps the last "Max Conversation History" pairs regardless of relevance (the long-standing behavior, no extra call). If embedding is unavailable, semantic mode falls back to recency automatically.';
$string['settings:history_mode_semantic'] = 'Semantic (relevant recent turns)';
$string['settings:history_mode_recency'] = 'Recency (last N pairs)';
$string['settings:history_semantic_minscore'] = 'History Relevance Floor (cosine)';
$string['settings:history_semantic_minscore_desc'] = 'In semantic history mode, a past turn is kept only if its similarity to the current question is at least this value (the most recent exchange is always kept). Range 0 to 1; model-dependent. Raise to be stricter (less history), lower to keep more.';
$string['settings:history_candidates'] = 'History Candidate Window';
$string['settings:history_candidates_desc'] = 'In semantic history mode, only the most recent this-many pairs are scored for relevance (a cost bound). Pairs older than this window are not sent. Keep this at or above "Max Conversation History".';
$string['settings:avatar'] = 'Chat Avatar';
$string['settings:avatar_desc'] = 'Select the avatar icon for the chat widget button.';
$string['settings:institution_name'] = 'Institution Name';
$string['settings:institution_name_desc'] = 'The name of the institution displayed in the system prompt, avatar labels, and demo content. Leave empty to use the site name.';
$string['settings:avatar_saylor'] = '{$a} Logo (Default)';
$string['settings:avatar_numbered'] = 'Avatar {$a}';
$string['settings:avatar_custom'] = 'Custom: {$a}';
$string['settings:avatar_color'] = 'Avatar Border Color';
$string['settings:avatar_color_desc'] = 'Border color of the floating avatar button. Use a hex value, e.g. #023e8a.';
$string['settings:avatar_fill'] = 'Avatar Background Color';
$string['settings:avatar_fill_desc'] = 'Fill color inside the floating avatar button (shown behind transparent avatar areas). Use a hex value, e.g. #ffffff.';
$string['settings:display_mode'] = 'Display Mode';
$string['settings:display_mode_desc'] = 'How the assistant appears on the page. "Widget" shows a floating avatar button with a popup chat panel. "Side drawer" shows a full-height panel that slides in from the right edge of the screen.';
$string['settings:display_mode_widget'] = 'Widget (floating button)';
$string['settings:display_mode_drawer'] = 'Side drawer (right edge)';
$string['settings:position'] = 'Widget Position';
$string['settings:position_desc'] = 'Position of the chat widget on the page (only applies in Widget mode).';
$string['settings:position_br'] = 'Bottom right';
$string['settings:position_bl'] = 'Bottom left';
$string['settings:position_tr'] = 'Top right';
$string['settings:position_tl'] = 'Top left';
$string['chat:settings'] = 'Course settings';
$string['analytics:viewdashboard'] = 'View analytics dashboard';

// Course settings (per-course AI provider override).
$string['coursesettings:title'] = 'Course AI Settings';
$string['coursesettings:enabled'] = 'Enable course overrides';
$string['coursesettings:enabled_desc'] = 'When enabled, the settings below override the global AI provider configuration for this course only. Leave fields blank to inherit the global value.';
$string['coursesettings:sola_enabled'] = 'Assistant on this course';
$string['coursesettings:sola_enabled_toggle'] = 'Show the assistant widget on this course';
$string['coursesettings:sola_enabled_desc'] = 'Controls whether the assistant chat widget appears on this course. The site-wide default is set in the plugin settings under General > Default for new courses.';
$string['coursesettings:using_global'] = 'Using global setting';
$string['coursesettings:saved'] = 'Course AI settings saved.';
$string['coursesettings:ell_pronunciation']        = 'Pronunciation Practice Mode';
$string['coursesettings:ell_pronunciation_desc']   = 'Show the "Pronunciation Practice" chip for students in this course. Uses OpenAI Realtime API for phoneme-level pronunciation feedback. Requires Voice Mode to be enabled in global plugin settings.';
$string['coursesettings:ell_pronunciation_enable'] = 'Enable Pronunciation Practice chip for this course';
$string['coursesettings:rag']        = 'Semantic Search (RAG)';
$string['coursesettings:rag_desc']   = 'Enable retrieval-augmented generation for this course. When enabled, the assistant embeds and searches course content to ground its answers. Requires RAG to be enabled globally in plugin settings.';
$string['coursesettings:rag_enable'] = 'Enable RAG for this course';
$string['coursesettings:speaking_practice']        = 'Speaking Practice';
$string['coursesettings:speaking_practice_desc']   = 'Show the "Practice Speaking" chip for students in this course. Uses OpenAI TTS for voice responses. Requires an OpenAI API key in global plugin settings.';
$string['coursesettings:speaking_practice_enable'] = 'Enable Speaking Practice chip for this course';
$string['coursesettings:global_settings_link'] = 'Global AI settings';
$string['coursesettings:token_usage'] = 'Token Usage & Cost';
$string['coursesettings:token_usage_desc'] = 'View token usage, cost estimates, and per-student breakdowns for this course.';

// v5.2.0: per-quiz [[tutorshort]] assistance level controls.
$string['quizsettings:title'] = 'Quiz Assistance Levels';
$string['quizsettings:desc'] = 'Choose how much help [[tutorshort]] gives on each quiz. "Default" uses the legacy rule: ungraded quizzes get full help, graded quizzes hide the widget. Use "Coach" to keep [[tutorshort]] available on a graded quiz but block direct answers.';
$string['quizsettings:colquiz'] = 'Quiz';
$string['quizsettings:colgrade'] = 'Max grade';
$string['quizsettings:collevel'] = 'Assistance level';
$string['quizsettings:coleffective'] = 'Effective';
$string['quizsettings:level_default'] = 'Default (by grade)';
$string['quizsettings:level_full'] = 'Full help';
$string['quizsettings:level_coach'] = 'Coach (Socratic only)';
$string['quizsettings:level_hidden'] = 'Hidden';
$string['quizsettings:ungraded'] = 'Ungraded';

// Language detection and preference.
$string['lang:switch'] = 'Yes, switch';
$string['lang:dismiss'] = 'No thanks';
$string['lang:change'] = 'Change language';
$string['lang:english'] = 'English';

// Chat widget.
$string['chat:title'] = '[[tutorshort]]';
$string['chat:placeholder'] = 'Ask a question...';
$string['chat:send'] = 'Send';
$string['chat:close'] = 'Close chat';
$string['chat:open'] = 'Open [[tutorshort]]';
$string['chat:change_avatar'] = 'Change avatar';
$string['chat:clear'] = 'Clear screen';
$string['chat:clear_confirm'] = 'Clear the visible messages? Your full chat history stays saved and can be reloaded by reopening the widget.';
$string['chat:copy'] = 'Copy conversation';
$string['chat:copied'] = 'Conversation copied to clipboard';
$string['chat:copy_failed'] = 'Failed to copy conversation';
$string['chat:greeting'] = 'Hi, {$a}! I\'m [[tutorshort]]. How can I help you today?';
$string['chat:thinking'] = 'Thinking...';
$string['chat:error'] = 'Sorry, something went wrong. Please try again.';
$string['chat:refused'] = 'I am not able to help with that request. Let us get back to your coursework -- what would you like to work on next?';
$string['chat:truncated'] = 'This answer was cut short. Ask me to continue.';
$string['chat:error_auth'] = 'Authentication error. Please contact your administrator.';
$string['chat:error_ratelimit'] = 'Too many requests. Please wait a moment and try again.';
$string['chat:error_unavailable'] = 'The AI service is temporarily unavailable. Please try again later.';
$string['chat:error_notconfigured'] = 'The AI Course Assistant has not been configured yet. Please contact your administrator.';
$string['coreai:context_off'] = 'Moodle\'s AI tools are turned off for this course, so [[tutorshort]] can\'t answer here. If you think that\'s a mistake, please let your teacher know.';
$string['coreai:policy_accepted'] = 'Thanks. You\'ve accepted the AI usage policy, so [[tutorshort]] can answer through Moodle\'s AI now.';
$string['coreai:policy_already'] = 'You\'ve already accepted the AI usage policy.';
$string['coreai:policy_needed'] = 'Before [[tutorshort]] can answer here through Moodle\'s AI, you need to accept this site\'s AI usage policy. [Read and accept the AI usage policy]({$a}), then send your message again.';
$string['coreai:policy_unavailable'] = 'This site has no Moodle AI usage policy to accept.';
$string['coreai:user_limit'] = 'You\'ve used up your Moodle AI requests for this hour. Please try again later.';
$string['chat:mic'] = 'Speak your question';
$string['chat:mic_error'] = 'Microphone error. Please check your browser permissions.';
$string['chat:mic_unsupported'] = 'Speech input is not supported in this browser.';
$string['chat:newline_hint'] = 'Shift+Enter for new line';
$string['chat:you'] = 'You';
$string['chat:assistant'] = '[[tutorshort]]';
$string['chat:history_loaded'] = 'Previous conversation loaded.';
$string['chat:history_cleared'] = 'Chat history cleared.';
$string['chat:offtopic_warning'] = 'It looks like your question is not related to this course. Please try to stay on topic so I can help you best!';
$string['chat:offtopic_ended'] = 'Your AI tutor access has been temporarily suspended for {$a} minutes because the conversation went off-topic too many times. Please use this time to review your course materials, and you can try again later.';
$string['chat:offtopic_locked'] = 'Your AI tutor access is temporarily suspended. You can try again in {$a} minutes. Please focus on course-related questions when you return.';
$string['chat:escalated_to_support'] = 'I was unable to fully answer your question, so I\'ve created a support ticket for you. A support team member will follow up. Your ticket reference is: {$a}';
$string['chat:escalation_failed'] = 'I tried to pass this to our support team, but I could not reach the support desk just now, so no ticket was created. Please email {$a} and describe what happened.';
$string['chat:escalation_failed_noemail'] = 'I tried to pass this to our support team, but I could not reach the support desk just now, so no ticket was created. Please use the support link on this site and describe what happened.';
$string['chat:escalation_needs_consent'] = 'It looks like this needs a member of our support team. To pass it to them I would have to share this conversation, including your name and email, with the support desk. You have not agreed to that yet, so I have not sent anything. If you would like human help, please accept the data-sharing notice for this assistant and ask again, or contact support directly.';
$string['coursesettings:apibaseurl_rejected'] = 'The API base URL was not saved: it must be a public HTTPS endpoint that passes the SSRF safety check.';
$string['settings:escalation_intent_patterns'] = 'Escalation intent patterns';
$string['settings:escalation_intent_patterns_desc'] = 'One PCRE regex per line, WITHOUT delimiters (case-insensitive matching is applied automatically, as for premium escalation triggers); lines beginning with # are ignored. A support ticket is only opened when the learner\'s own message matches one of these, so course content cannot trigger an escalation on a learner\'s behalf. Leave empty to use the built-in defaults, which cover English plus a few common phrasings in Spanish, French, German and Portuguese. Sites whose learners write in another language should add patterns here: an unmatched message means no ticket is opened.';
$string['settings:zendesk_require_consent'] = 'Require consent before support escalation';
$string['settings:zendesk_require_consent_desc'] = 'When on (recommended), [[tutorshort]] escalates a conversation to the Zendesk support desk only after the learner has accepted the first-run consent notice, which discloses that requesting human help shares the conversation (including name and email) with support. Turn this off only if you obtain that consent some other way; with it off, escalations send immediately. Has no effect unless Zendesk escalation is enabled.';
$string['chat:studyplan_intro'] = 'I can help you create a study plan for this course! Just tell me how many hours per week you can dedicate to studying, and I\'ll help you build a structured plan.';

// FAQ & Support settings.
$string['settings:faq_heading'] = 'FAQ & Support';
$string['settings:faq_heading_desc'] = 'Configure the support FAQ, Zendesk and optional mySaylor connections.';
$string['settings:sis_knowledge_enabled'] = 'Use published mySaylor help articles';
$string['settings:sis_knowledge_enabled_desc'] = 'Match support questions locally against the public mySaylor help catalog. Only public article requests go to mySaylor. The question stays out of the catalog lookup. Can be used alongside Zendesk.';
$string['settings:sis_escalation_enabled'] = 'Offer mySaylor Course Support requests';
$string['settings:sis_escalation_enabled_desc'] = 'Only for Learn or Degrees with a verified SIS identity connection and a separate site key. Zendesk takes priority while its switch is on. A learner must review and confirm each course question. No automatic retries through another desk.';
$string['settings:sis_escalation_key'] = 'mySaylor site signing key';
$string['settings:sis_escalation_key_desc'] = 'Use a unique random key of at least 32 characters for this Moodle site. Match the secret configured by the SIS operator. Never use a Zendesk token.';
$string['privacy:metadata:mysaylor'] = 'On confirmation, mySaylor receives an ordinary course question to open a Course Support request. The university keeps it under its records policy independently of Moodle chat history.';
$string['privacy:metadata:mysaylor:account'] = 'The Moodle site, account ID and email for verifying an existing student record.';
$string['privacy:metadata:mysaylor:message'] = 'The single learner question and course identifier shown for review. No transcript or images.';
$string['privacy:metadata:mysaylor:request'] = 'A repeat-safe request identifier and the learner confirmation.';
$string['sis:offer'] = 'No request has been sent. [Review this question for mySaylor Course Support]({$a}) within 30 minutes.';
$string['sis:heading'] = 'Review your Course Support request';
$string['sis:unavailable'] = 'This request is unavailable or has expired. Use the normal support options on your site. Check existing requests before starting another.';
$string['sis:details'] = 'Review the question below. If you confirm, mySaylor receives this question, the course if shown, your Moodle site, account ID, email, confirmation and a request reference. Other chat messages and images stay out of the request.';
$string['sis:warning'] = 'For ordinary course problems only. For an exam, appeal, complaint, accommodation or account issue, use the appropriate support process. If your question includes sensitive details, close this page without sending.';
$string['sis:confirm'] = 'This is a course question. I agree to share the information shown with mySaylor Course Support.';
$string['sis:send'] = 'Send this question to Course Support';
$string['sis:sent'] = 'Course Support request #{$a} is in mySaylor. Check My requests for replies.';
$string['sis:check'] = 'Check My requests';
$string['sis:uncertain'] = 'We could not confirm submission. Check My requests before trying again. Retrying this review uses the same reference.';
$string['sis:limited'] = 'The support request limit has been reached. Check My requests before trying again later.';
$string['coursesettings:supplemental_heading'] = 'Supplemental courses';
$string['coursesettings:supplemental_desc'] = 'Let [[tutorshort]] answer from another course as well as this one. The usual case is a student orientation or resource centre: a learner asking about exam policy gets the answer from there rather than nothing. Those courses must already be indexed, and hidden courses are ignored.';
$string['coursesettings:supplemental_courses'] = 'Course IDs';
$string['coursesettings:supplemental_inherit'] = 'Leave empty to use the site-wide list ({$a}). A value here replaces that list for this course rather than adding to it, so enter the full set.';
$string['coursesettings:supplemental_nosite'] = 'Leave empty for none. No site-wide list is set.';
$string['settings:supplemental_courses'] = 'Supplemental courses';
$string['settings:supplemental_courses_desc'] = 'Course IDs whose content [[tutorshort]] may also draw on when answering, separated by commas. Use this for material that lives in another course and applies everywhere, such as a student orientation or resource centre: a learner asking about exam policy then gets the answer from that course instead of nothing.

The courses must already be indexed for retrieval; nothing extra is embedded, so adding one here is immediate and costs nothing. Hidden courses are ignored. Activities inside a listed course, however, are indexed as the administrator who reindexed it saw them, so a hidden or restricted activity’s text can be quoted back to a learner even though no link to it is shown. Only list courses whose whole content is suitable for the audience. Maximum {$a} courses. A per-course setting, where present, replaces this list rather than adding to it.';
$string['settings:support_enabled'] = 'Enable support mode outside courses';
$string['settings:support_enabled_desc'] = 'Let learners open [[tutorshort]] on pages that are not a course, such as the dashboard or their profile, to ask about enrolment, certificates, technical problems and other support questions. Requires a support course to be set below. Learners still need the "Use the assistant outside a course" capability, which authenticated users hold by default.';
$string['settings:support_courseid'] = 'Support course';
$string['settings:support_courseid_desc'] = 'The ID of a visible course holding your getting started, onboarding and orientation material. Support conversations are answered from this course plus the FAQ above, and are recorded against it. Leave empty to turn support mode off. The site home (course 1) is not accepted.';
$string['support:starter_tech'] = 'Something is not working';
$string['support:starter_tech_desc'] = 'Trouble signing in, a page that will not load, video or audio problems.';
$string['support:starter_tech_prompt'] = 'Something on the site is not working for me. Ask me what I am seeing, then help me fix it or tell me who to contact.';
$string['support:starter_howto'] = 'How do I...?';
$string['support:starter_howto_desc'] = 'Finding your way around, submitting work, checking grades.';
$string['support:starter_howto_prompt'] = 'I am not sure how to do something on this site. Ask me what I am trying to do, then walk me through it step by step.';
$string['support:starter_enrolment'] = 'Enrollment and certificates';
$string['support:starter_enrolment_desc'] = 'Joining a course, access problems, exams and certificates.';
$string['support:starter_enrolment_prompt'] = 'I have a question about enrolling, my account, or getting a certificate. Ask me which one, then answer from the help material you have.';
$string['support:promptrole'] = 'You are answering a support question from outside any course. The learner is not asking about course material, so do not redirect them to it. Answer from the FAQ and the support material you have been given. If you cannot answer accurately, say so plainly and offer to pass the question to the support team.';
$string['settings:faq_content'] = 'FAQ Content';
$string['settings:faq_content_desc'] = 'Enter FAQ entries (one per line in the format: Q: question | A: answer). These will be provided to the AI to answer common support questions.';
$string['settings:zendesk_enabled'] = 'Enable Zendesk Escalation';
$string['settings:zendesk_enabled_desc'] = 'When the AI cannot resolve a support question, automatically create a Zendesk ticket with a conversation summary.';
$string['settings:zendesk_subdomain'] = 'Zendesk Subdomain';
$string['settings:zendesk_subdomain_desc'] = 'Your Zendesk subdomain (e.g. "mycompany" for mycompany.zendesk.com).';
$string['settings:zendesk_email'] = 'Zendesk API Email';
$string['settings:zendesk_email_desc'] = 'Email address of the Zendesk user for API authentication (with /token suffix).';
$string['settings:zendesk_token'] = 'Zendesk API Token';
$string['settings:zendesk_token_desc'] = 'API token for Zendesk authentication.';

// Off-topic detection settings.
$string['settings:offtopic_heading'] = 'Off-topic Detection';
$string['settings:offtopic_heading_desc'] = 'Configure how the chat handles off-topic conversations.';
$string['settings:offtopic_enabled'] = 'Enable Off-topic Detection';
$string['settings:offtopic_enabled_desc'] = 'Instruct the AI to detect and redirect off-topic conversations.';
$string['settings:offtopic_max'] = 'Max Off-topic Messages';
$string['settings:offtopic_max_desc'] = 'Number of consecutive off-topic messages before taking action.';
$string['settings:offtopic_action'] = 'Off-topic Action';
$string['settings:offtopic_action_desc'] = 'What to do when the off-topic limit is reached.';
$string['settings:offtopic_action_warn'] = 'Warn and redirect';
$string['settings:offtopic_action_end'] = 'Temporarily lock access';
$string['settings:offtopic_lockout_duration'] = 'Lockout Duration (minutes)';
$string['settings:offtopic_lockout_duration_desc'] = 'How long (in minutes) a student loses access to the AI tutor after exceeding the off-topic limit. Default: 30 minutes.';

// Study planning & reminders settings.
$string['settings:studyplan_heading'] = 'Study Planning & Reminders';
$string['settings:studyplan_heading_desc'] = 'Configure study planning features and reminder notifications.';
$string['settings:studyplan_enabled'] = 'Enable Study Planning';
$string['settings:studyplan_enabled_desc'] = 'Allow the AI tutor to help students create personalized study plans based on their available time.';
$string['settings:reminders_email_enabled'] = 'Enable Email Reminders';
$string['settings:reminders_email_enabled_desc'] = 'Allow students to opt in to study reminders via email.';
$string['settings:reminders_whatsapp_enabled'] = 'Enable WhatsApp Reminders';
$string['settings:reminders_whatsapp_enabled_desc'] = 'Allow students to opt in to study reminders via WhatsApp (requires WhatsApp API configuration).';
$string['settings:whatsapp_api_url'] = 'WhatsApp API URL';
$string['settings:whatsapp_api_url_desc'] = 'The API endpoint for sending WhatsApp messages (e.g. Twilio, MessageBird). Must accept POST with JSON body containing "to", "from", and "body" fields.';
$string['settings:whatsapp_api_token'] = 'WhatsApp API Token';
$string['settings:whatsapp_api_token_desc'] = 'Authentication token for the WhatsApp API.';
$string['settings:whatsapp_from_number'] = 'WhatsApp Sender Number';
$string['settings:whatsapp_from_number_desc'] = 'The phone number to send WhatsApp messages from (with country code, e.g. +14155238886).';
$string['settings:whatsapp_blocked_countries'] = 'WhatsApp Blocked Countries';
$string['settings:whatsapp_blocked_countries_desc'] = 'Comma-separated ISO 3166-1 alpha-2 country codes where WhatsApp reminders are not allowed due to local regulations (e.g. "CN,IR,KP").';

// RAG / Semantic Search settings.
$string['settings:rag_heading'] = 'RAG / Semantic Search';
$string['settings:rag_heading_desc'] = 'Retrieval-Augmented Generation: index course content as embeddings and retrieve only the most relevant chunks at query time. Reduces token usage and supports all content types. Requires an embedding API.';
$string['settings:rag_enabled'] = 'Enable RAG (Semantic Search)';
$string['settings:rag_enabled_desc'] = 'When enabled, the AI tutor uses semantic search to retrieve relevant course content for each query instead of stuffing all content into the system prompt.';
$string['settings:embed_provider'] = 'RAG Embedding Provider';
$string['settings:embed_provider_desc'] = 'API provider used to generate text embeddings for RAG indexing and retrieval. This is independent of the chat provider above and the voice providers below — RAG only uses an embedding endpoint, not a chat completion endpoint. Site-wide setting (no per-course override yet); switching providers requires a re-index of every course. Together AI does not currently expose an embedding endpoint, so RAG must use OpenAI or a local Ollama embedding model when chat is on Together.';
$string['settings:embed_provider_openai'] = 'OpenAI (text-embedding-3-small)';
$string['settings:embed_provider_voyage'] = 'Voyage AI (voyage-3.5 — recommended; +4 MTEB vs OpenAI 3-small, 4x context, multilingual)';
$string['settings:embed_provider_ollama'] = 'Ollama (local, e.g. nomic-embed-text)';
$string['settings:embed_apikey'] = 'Embedding API Key';
$string['settings:embed_apikey_desc'] = 'API key for the embedding provider. Can be different from the chat API key. Not required for Ollama.';
$string['settings:embed_key_from'] = 'Embedding key source';
$string['settings:embed_key_from_desc'] = 'Use a key you already entered in "Providers and keys" instead of pasting it again. "Use the key pasted below" keeps the field below in charge.';
$string['settings:embed_model'] = 'Embedding Model';
$string['settings:embed_model_desc'] = 'Model to use for generating embeddings. OpenAI default: text-embedding-3-small. Ollama example: nomic-embed-text.';
$string['settings:embed_apibaseurl'] = 'Embedding API Base URL';
$string['settings:embed_apibaseurl_desc'] = 'Base URL for the embedding API. Leave blank for OpenAI default. For Ollama: http://localhost:11434/api';
$string['settings:embed_dtype_shortfloat'] = 'Full precision';
$string['settings:embed_dtype_shortint8'] = 'Reduced precision';
$string['settings:embed_dtype_shortbinary'] = 'Smallest';
$string['ragadmin:stat_vector_storage'] = 'Vector storage';
$string['ragadmin:storage_projection'] = 'Re-indexing at a different precision would change this to: {$a}. Changing precision requires a full re-index.';
$string['ragadmin:storage_alt_item'] = '{$a->dtype} — about {$a->size}';
$string['settings:embed_query_model'] = 'Query embedding model (advanced)';
$string['settings:embed_query_model_desc'] = 'Leave empty unless you know you need this. Normally queries and course content are embedded by the same model, which is the only universally safe choice: vectors from different models cannot be compared, and mixing them produces confident-looking but meaningless results rather than an error. Set this only when the two models share an embedding space — currently the Voyage 4 family (voyage-4-large, voyage-4, voyage-4-lite, voyage-4-nano), which is documented as interchangeable. The benefit is that you can change the query model later without re-embedding your whole course catalogue. If the models turn out not to be comparable, retrieval logs a warning and returns nothing for that course rather than returning wrong passages.';
$string['settings:embed_dtype'] = 'Stored vector precision';
$string['settings:embed_dtype_desc'] = 'How much space each stored vector takes. Lower precision saves a great deal of disk at some cost in retrieval accuracy. <strong>Changing this requires a full re-index</strong> — the formats cannot be read interchangeably, and any course still stored in the old format will be skipped (with a warning in the logs) until it is re-indexed. Only providers that support quantization honour this; others always store full precision.';
$string['settings:embed_dtype_float'] = 'Full precision (largest, most accurate)';
$string['settings:embed_dtype_int8'] = 'Reduced precision — about a quarter of the space';
$string['settings:embed_dtype_binary'] = 'Smallest — about a thirtieth of the space, lowest accuracy';
$string['settings:embed_dimensions'] = 'Embedding Dimensions';
$string['settings:embed_dimensions_desc'] = 'Width of the embedding vector, which must be a width the model actually offers. OpenAI text-embedding-3-small: 1536. nomic-embed-text: 768. Voyage models accept 256, 512, 1024 and 2048 (the native 1024 is omitted from the request); an invalid width is omitted rather than sent, so you would silently get the native width instead of the one you asked for. voyage-4-large at 2048 is the measured configuration — +14.0 percentage points recall on realistic queries, under $4 a month — and adopting it requires a FULL RE-INDEX, because the retriever refuses to score a query against chunks from a different embedding space. Use the embedding-model migration on the RAG index page rather than changing this value first.';
$string['settings:rag_topk'] = 'Top-K Chunks';
$string['settings:rag_topk_desc'] = 'Number of most relevant chunks to retrieve per user query and inject into the system prompt. The default of 3 was chosen from a blind A/B over 40 questions in which 3 and 5 were statistically tied (11 wins vs 12, 17 ties) while 3 used 31% fewer prompt tokens. Raise it only if answers are visibly missing context.';
$string['settings:rag_min_similarity'] = 'Minimum Relevance (cosine)';
$string['settings:rag_min_similarity_desc'] = 'Drop retrieved chunks whose cosine similarity to the question is below this value, so an off-topic or sparse question injects fewer (or zero) passages instead of always padding to Top-K with weak matches. Range 0 to 1; 0 disables the gate. The right value depends on the embedding model, and this one is calibrated for text-embedding-3-small at 0.25. Voyage models produce a different similarity distribution, so the same number is not equivalent on voyage-4-large and has not been recalibrated -- re-run the RAG fixture benchmark against your own index before trusting it. Raise it to be stricter (less, more on-topic context), lower it to be more permissive.';
$string['settings:rag_currentpage_boost'] = 'Current-Page Boost';
$string['settings:rag_currentpage_boost_desc'] = 'A small bonus added to the relevance score of chunks from the page the learner is currently viewing, so questions like "explain this" prefer the visible page when scores are close. Ordering only: it does not force an irrelevant page chunk past the minimum-relevance gate. Set 0 to disable.';
$string['settings:rag_scope'] = 'Retrieval scope';
$string['settings:rag_scope_desc'] = 'When a learner is viewing a specific document (a page, book, or PDF), whether to constrain retrieval to that document. <b>Document-first</b> grounds the answer on the current document when it has relevant chunks and falls back to the whole course otherwise. <b>Document-only</b> never falls back: if the current document has no relevant chunk it retrieves nothing, so the tutor answers from general knowledge rather than citing unrelated pages. <b>Course-wide</b> searches all course content (the current page still gets the ordering boost above). Document-first is recommended, so an answer about the page a learner is reading is grounded on that page.';
$string['settings:rag_scope_document_first'] = 'Document-first (prefer the current document, fall back to the course)';
$string['settings:rag_scope_document_only'] = 'Document-only (restrict to the current document)';
$string['settings:rag_scope_course'] = 'Course-wide (search all course content)';
$string['settings:rag_chunksize'] = 'Chunk Size (words)';
$string['settings:rag_chunksize_desc'] = 'Target number of words per content chunk when indexing course material. Smaller chunks are more precise; larger chunks provide more context.';
$string['settings:rag_return_scope'] = 'Retrieval return scope';
$string['settings:rag_return_scope_desc'] = 'What to inject for each retrieved hit. "chunk" (default) injects the matched ~400-word chunk. "window" injects the matched chunk plus neighbouring chunks from the same page. "page" injects the whole module page the match belongs to. window/page help when an answer spans a page, at the cost of a larger prompt.';
$string['settings:rag_window_size'] = 'Retrieval window size';
$string['settings:rag_window_size_desc'] = 'For "window" return scope: number of neighbouring chunks to include on each side of a matched chunk. Default 1.';
$string['settings:rag_parent_max_chars'] = 'Parent passage cap (characters)';
$string['settings:rag_parent_max_chars_desc'] = 'Maximum characters for an expanded window/page passage. Over-cap pages fall back to a window, then to the single chunk. Default 6000.';

// v5.11.0: two-stage retrieval with Voyage rerank-2.5.
// v6.1.0: heading strings (the block was orphaned without a group boundary).
$string['settings:rerank_heading'] = 'RAG: Two-stage retrieval (re-ranking)';
$string['settings:rerank_heading_desc'] = 'Optional second retrieval stage: cosine similarity selects the top-N candidate chunks (default 50), then a cross-encoder re-ranker scores each (query, chunk) pair and the best top-K go into the prompt. Off by default; falls back to single-stage cosine if the re-ranker is unconfigured or fails.';
$string['settings:rerank_enabled'] = 'Two-stage retrieval (Voyage rerank-2.5)';
$string['settings:rerank_enabled_desc'] = 'When enabled, RAG retrieval becomes two-stage: cosine similarity returns the top-N candidates (default 50), then Voyage rerank-2.5 cross-encoder scores each and the top-K go into the prompt. Published lifts: +15 Recall@10 enterprise, +39% NDCG BEIR. ~$0.05/MTok billing. Requires <code>rerank_apikey</code> below; falls back gracefully to single-stage cosine if rerank fails or is unconfigured.';
$string['settings:rerank_apikey'] = 'Rerank API key';
$string['settings:rerank_apikey_desc'] = 'Voyage AI API key for rerank-2.5. Leave blank to reuse the Embedding API Key above (typical Voyage deployments share one key across embed + rerank).';
$string['settings:rerank_key_from'] = 'Rerank key source';
$string['settings:rerank_key_from_desc'] = 'Use a key from "Providers and keys" (for example a voyage row) instead of pasting it again. When neither is set, the Embedding key is used, as before.';
$string['settings:rerank_model'] = 'Rerank model';
$string['settings:rerank_model_desc'] = 'Default <code>rerank-2.5</code>. Newer Voyage rerank models can be specified here.';
$string['settings:rerank_apibaseurl'] = 'Rerank API base URL';
$string['settings:rerank_apibaseurl_desc'] = 'Override the Voyage rerank base URL. Leave blank to use the Embedding API Base URL above, or Voyage default (<code>https://api.voyageai.com/v1</code>).';
$string['settings:rerank_candidates'] = 'Rerank candidate window';
$string['settings:rerank_candidates_desc'] = 'How many cosine top-N candidates feed the rerank stage. Default 20. Measured over 1,008 queries: 20 matches 30 on recall (R@3 89.0% vs 89.3%) for a third less cost, and 50 costs 2.5x with no measurable gain. Below 10 recall degrades. Cost scales linearly with this value.';
$string['settings:rerank_margin_threshold'] = 'Rerank ambiguity threshold';
$string['settings:rerank_margin_threshold_desc'] = 'Only rerank when the cosine margin between the top-1 and top-3 candidates is below this value, i.e. when retrieval is ambiguous. Measured over 1,008 queries: at the default 0.086 this skips about 30% of queries with no measurable recall loss, and avoids cases where reranking displaces an already-correct top result. Set to 0 to rerank every query.';

// Selfhosted Whisper STT server (v6.2.0).
$string['settings:stt_selfhosted_heading'] = 'Selfhosted transcription (Whisper)';
$string['settings:stt_selfhosted_heading_desc'] = 'Run speech-to-text on your own hardware at zero per-minute cost. Point [[tutorshort]] at any OpenAI-compatible transcription server: <code>whisper-server</code> Docker, <code>speaches</code> (faster-whisper), or <code>whisper.cpp</code> server. When a server URL is set here it becomes the default STT path; pick a paid provider in Active STT provider above to override. If the server is on a private network or plain http, also add its host to the SSRF trusted endpoints allowlist in the Security section.';
$string['settings:stt_selfhosted_url'] = 'Selfhosted STT server URL';
$string['settings:stt_selfhosted_url_desc'] = 'Base URL of the OpenAI-compatible transcription server, for example <code>http://10.0.0.5:8000</code>. [[tutorshort]] appends <code>/v1/audio/transcriptions</code> automatically; a full endpoint path is also accepted. Leave empty to disable selfhosted STT.';
$string['settings:stt_selfhosted_model'] = 'Selfhosted STT model';
$string['settings:stt_selfhosted_model_desc'] = 'Model name passed to the server, matching the Whisper model it has loaded — for example <code>Systran/faster-whisper-small</code> for speaches or <code>large-v3</code>. Leave empty to send <code>whisper-1</code>, which most selfhosted servers accept or ignore.';
$string['settings:stt_selfhosted_apikey'] = 'Selfhosted STT API key';
$string['settings:stt_selfhosted_apikey_desc'] = 'Optional. Most selfhosted servers are keyless behind a trusted network; set this only if your server requires a bearer token.';

// Signed policy bundle (v6.4.0).
$string['settings:policy_bundle_heading'] = 'Signed policy bundle (remote behavior updates)';
$string['settings:policy_bundle_heading_desc'] = 'Apply behavior settings (prompts, routing, escalation triggers, RAG tuning, spend policy) from a cryptographically signed JSON file without a code deploy. A daily scheduled task fetches the bundle URL, verifies its Ed25519 signature against the public key below, and applies the settings only if every key is on the built-in allowlist and the bundle version is newer than the last applied one. API keys, URLs, webhooks, and security settings can never be set by a bundle. Author and sign bundles with <code>admin/cli/policy_bundle_tool.php</code> (keygen, sign, verify, status, sync).';
$string['settings:policy_bundle_enabled'] = 'Enable policy bundle sync';
$string['settings:policy_bundle_enabled_desc'] = 'When enabled, the daily task fetches and applies signed bundles. Off by default. Disabling stops all syncs immediately; already-applied settings keep their values.';
$string['settings:policy_bundle_url'] = 'Policy bundle URL';
$string['settings:policy_bundle_url_desc'] = 'HTTPS URL of the signed bundle JSON (for example an S3 object or GitHub raw URL). The URL goes through the same SSRF validation as AI provider endpoints; private-network or plain-http hosts need an entry in the SSRF trusted endpoints allowlist.';
$string['settings:policy_bundle_pubkey'] = 'Policy bundle public key';
$string['settings:policy_bundle_pubkey_desc'] = 'Base64 Ed25519 public key used to verify bundle signatures. Generate the keypair with <code>policy_bundle_tool.php --keygen</code>; the private key stays with the bundle author and must never be uploaded anywhere.';
$string['settings:policy_bundle_status'] = 'Last sync';
$string['settings:policy_bundle_applied_version'] = 'applied version';
$string['task:policy_bundle_sync'] = '[[tutorshort]] signed policy bundle sync';
$string['policy_bundle:invalid'] = 'Policy bundle rejected: {$a}';
$string['analytics:exp_heading'] = 'A/B experiment comparison';
$string['analytics:exp_desc'] = 'Compare engagement between two courses over the selected time range. Built for per-course experiments (for example the avatar animation probe): put the override in one course, leave the other as control, and read the difference here.';
$string['analytics:exp_course_a'] = 'Course A';
$string['analytics:exp_course_b'] = 'Course B';
$string['analytics:exp_compare'] = 'Compare';
$string['analytics:exp_metric'] = 'Metric';
$string['analytics:exp_delta'] = 'B vs A';
$string['analytics:course_hidden_suffix'] = '(hidden)';
$string['analytics:exp_enrolled'] = 'Enrolled learners';
$string['analytics:exp_active_users'] = 'Active [[tutorshort]] users';
$string['analytics:exp_usage_rate'] = 'Usage rate (%)';
$string['analytics:exp_sessions'] = 'Sessions';
$string['analytics:exp_messages'] = 'Messages';
$string['analytics:exp_avg_msgs_session'] = 'Avg messages per session';
$string['analytics:exp_avg_session_minutes'] = 'Avg session length (minutes)';
$string['analytics:exp_return_rate'] = 'Returning users (%)';
$string['analytics:exp_tts_plays'] = 'TTS plays';
$string['analytics:exp_tts_per_active'] = 'TTS plays per active user';
$string['settings:redash_allowed_origin'] = 'Redash allowed origin (CORS)';
$string['settings:redash_allowed_origin_desc'] = 'Leave empty (recommended): the export is fetched server-to-server by Redash and needs no browser CORS header. Set a single exact origin (for example https://redash.example.org) only if a browser-based dashboard must read the export directly. Never use a wildcard.';
$string['settings:avatar_animation_enabled'] = 'Avatar animation';
$string['settings:avatar_animation_enabled_desc'] = 'Animate the generated SVG avatar: idle blinking, plus mouth movement synced to text-to-speech audio while the assistant speaks. Respects the reduced motion preference of the learner\'s device. Per-course override for A/B measurement: set the config value avatar_animation_course_COURSEID to 0 or 1.';

// Reminder messages.
$string['reminder:email_subject'] = 'Study Reminder: {$a}';
$string['reminder:email_body'] = 'Hi {$a->firstname},

This is your study reminder for "{$a->coursename}".

{$a->message}

Your study plan suggests {$a->hours_per_week} hours per week for this course.

Keep up the great work!

---
To stop receiving these reminders, click here: {$a->unsubscribe_url}';
$string['reminder:email_body_no_hours'] = 'Hi {$a->firstname},

This is your study reminder for "{$a->coursename}".

{$a->message}

Keep up the great work!

---
To stop receiving these reminders, click here: {$a->unsubscribe_url}';
$string['reminder:email_body_with_prefs'] = 'Hi {$a->firstname},

This is your study reminder for "{$a->coursename}".

{$a->message}

Your study plan: {$a->hours_per_week} hours per week, on {$a->preferred_days} ({$a->preferred_time}).

Keep up the great work!

---
To stop receiving these reminders, click here: {$a->unsubscribe_url}';
// v5.0.0 patch 12: study-tip pool moved from a hardcoded English array in
// study_planner.php to lang strings so non-English reminder emails reach
// learners in their language. Picked at random per turn.
$string['studytip:pomodoro']            = 'Try the Pomodoro technique: 25 minutes of focused study, then a 5-minute break.';
$string['studytip:review_notes']        = 'Review your notes from the last session before starting new material.';
$string['studytip:active_recall']       = 'Test yourself on what you learned recently — active recall strengthens memory.';
$string['studytip:summarise']           = 'Take a few minutes to summarize what you have learned in your own words.';
$string['studytip:mix_modes']           = 'Mix different types of study: reading, practice problems, and teaching concepts to others.';
$string['studytip:tackle_hard_first']   = 'Start with the most challenging topic while your energy is highest.';
$string['studytip:connect_concepts']    = 'Create connections between new concepts and what you already know.';
$string['studytip:short_breaks']        = 'Take short breaks to stay focused — a refreshed mind learns better.';
// v5.0.0 patch 12: range-validation error for hours_per_week.
$string['studyplan:hours_out_of_range'] = 'Hours per week must be between {$a->min} and {$a->max}. Got {$a->got}. Please tell [[tutorshort]] a different number and it will save your plan.';
$string['reminder:whatsapp_body'] = 'Study Reminder for {$a->coursename}: {$a->message} (Opt out: {$a->unsubscribe_url})';
$string['reminder:study_tip_prefix'] = 'Today\'s study focus: ';

// Unsubscribe page.
$string['unsubscribe:title'] = 'Unsubscribe from Study Reminders';
$string['unsubscribe:success'] = 'You have been successfully unsubscribed from study reminders for this course.';
$string['unsubscribe:already'] = 'You have already been unsubscribed from these reminders.';
$string['unsubscribe:invalid'] = 'Invalid or expired unsubscribe link.';
$string['unsubscribe:resubscribe'] = 'Changed your mind? You can re-enable reminders through the AI tutor chat.';

// Scheduled tasks.
$string['task:send_reminders'] = 'Send AI tutor study reminders';
$string['task:index_course_content'] = 'Index course content for RAG semantic search';
$string['task:send_inactivity_reminders'] = 'Send weekly inactivity reminder emails';
$string['task:run_integrity_checks'] = 'Run daily AI Course Assistant plugin integrity checks';
$string['task:milestone_check'] = 'Send daily milestone reflection emails (v5.3.0)';
$string['task:struggle_signal_review'] = 'Review struggle signals into private learner memory (v5.3.0)';
$string['task:rebuild_objective_links'] = 'Rebuild cross-course objective links for mastery rollup (v5.7.0)';
$string['messageprovider:study_reminder'] = 'Study reminders';
$string['messageprovider:integrity_report'] = 'AI Course Assistant integrity check failure report';

// v5.3.0: Empathetic communications + carryover memory.
$string['empathy:title'] = 'Empathetic communications and carryover memory (v5.3.0)';
$string['empathy:desc'] = 'Three coordinated features that make [[tutorshort]] feel more like a coach who listens. Goals capture why the learner is here. Carryover memory remembers what has been hard before so [[tutorshort]] can offer a different angle. Milestones celebrate streaks and completions by email. Each feature has an independent kill switch and learner opt-in. Struggle signals never leave the chat — no email is ever sent about a difficult session.';
$string['empathy:outreach_master_enabled'] = 'Master outreach kill switch';
$string['empathy:outreach_master_enabled_desc'] = 'Off by default on a fresh install. When off, NO empathetic email of any kind ever fires, regardless of the per-feature switches below. Turn this on once you have reviewed the per-feature defaults and per-learner consent flow.';
$string['empathy:goals_enabled'] = 'Enable career goal conversations';
$string['empathy:goals_enabled_desc'] = 'Lets learners volunteer two short answers (why they are here, what they want to become) that feed personalisation. In-chat only; no emails. Safe to leave on.';
$string['empathy:milestones_enabled'] = 'Enable milestone reflection emails';
$string['empathy:milestones_enabled_desc'] = 'Sends a short warm email when a learner reaches a 7-day streak, 30-day streak, or course completion. Requires the master switch above plus per-learner consent. Hard cap of one email per learner per 7 days across all channels.';
$string['empathy:memory_enabled'] = 'Enable carryover personalisation memory';
$string['empathy:memory_enabled_desc'] = 'Lets [[tutorshort]] carry small private notes about what has been hard for a learner across sessions, so the next reply can offer a different angle. Bounded (max 5 notes per learner per course, 90-day TTL). Learner-editable. Never visible to instructors.';
$string['empathy:struggle_enabled'] = 'Enable struggle classifier';
$string['empathy:struggle_enabled_desc'] = 'Off by default. Lets [[tutorshort]] detect sustained frustration over multiple turns and quietly record a sticking-point note in the carryover memory above. Output is in-chat only; no email is ever sent about a struggle session. Auto-purges signal data after 7 days.';
$string['empathy:pause_enabled'] = 'Let learners pause saved personalization in a chat';
$string['empathy:pause_enabled_desc'] = 'On by default. Learners see a "Pause personalization for this chat" control, and a short note under a reply that used their saved goals, learning profile or memory notes, with a link to manage them. While a chat is paused, [[tutorshort]] does not use those three or add to the profile or memory notes from that chat. Everything else works as usual, including mastery tracking, usage counting and spend caps, rate limits, safety handling, audit rows and chat storage. Shown only while goals, memory notes or the learning profile is on.';
$string['empathy:outreach_dryrun'] = 'Dry-run outreach (log without sending)';
$string['empathy:outreach_dryrun_desc'] = 'When on, the milestone scheduled task records audit rows as if it sent emails but does not actually email anyone. Use this on a fresh install to verify the cooldown and consent logic before going live.';

// 8.5.0 (#383): pause saved personalization for one chat.
$string['personalization:pause'] = 'Pause personalization for this chat';
$string['personalization:paused_status'] = 'Paused for this chat. Your saved goals, learning profile and memory notes are not used or updated.';
$string['personalization:toggle_failed'] = 'Could not change personalization. Please try again.';
$string['personalization:unavailable'] = 'Pausing personalization is not available on this site.';
$string['personalization:used'] = 'This reply used your saved {$a}.';
$string['personalization:source_goals'] = 'learning goals';
$string['personalization:source_profile'] = 'learning profile';
$string['personalization:source_memory'] = 'memory notes';
$string['personalization:manage'] = 'Manage saved information';

// 8.6.0 (#382): suggested next steps in the practice-quiz summary.
$string['nextsteps:heading'] = 'Suggested next steps';
$string['nextsteps:review_label'] = 'Review {$a}';
$string['nextsteps:reason_quiz'] = 'In this quiz you missed {$a->missed} of {$a->asked} on "{$a->objective}".';
$string['nextsteps:reason_backed'] = 'In this quiz you missed {$a->missed} of {$a->asked} on "{$a->objective}", and your earlier practice on it has not reached mastery yet.';
$string['nextsteps:why'] = 'Why this:';
$string['nextsteps:general_label'] = 'General review';
$string['nextsteps:general_thin'] = 'This quiz is too short to point to one topic. Look back over your answers above, then try another practice quiz.';
$string['nextsteps:general_nolink'] = 'No course activity you can open right now matches these questions. Look back over your answers above, then try another practice quiz.';
$string['nextsteps:practice'] = 'New practice quiz';
$string['nextsteps:add'] = 'Add to my study plan';
$string['nextsteps:add_aria'] = 'Add to my study plan: {$a}';
$string['nextsteps:added'] = 'Added to your study plan.';
$string['nextsteps:dismiss'] = 'Dismiss';
$string['nextsteps:dismiss_aria'] = 'Dismiss suggestion: {$a}';
$string['nextsteps:dismissed'] = 'Suggestion dismissed. Your study plan has not changed.';
$string['nextsteps:failed'] = 'Could not save that. Please try again.';
$string['nextsteps:unavailable'] = 'Suggested next steps are not available here.';
$string['settings:quiz_next_steps_enabled'] = 'Suggest next steps after a practice quiz';
$string['settings:quiz_next_steps_enabled_desc'] = 'On by default, and shown only in courses where mastery tracking is on. The practice-quiz summary shows up to three next steps picked from the questions the learner missed, each a link to a course activity that learner can open now, with a short reason. When the quiz is too short to point anywhere, or no activity the learner can open matches, it shows one general review option and names no topic. With study plans on, learners can add a step to their plan or dismiss it. [[tutorshort]] never shows this during a graded quiz attempt, and it uses no saved goals, learning profile or memory notes.';

// Goals UI strings.
$string['goals:save'] = 'Save my goals';
$string['goals:dismiss'] = 'Not now';
$string['goals:edit'] = 'Edit goals';
$string['goals:clear'] = 'Clear my goals';

// Communications settings panel.
$string['comms:title'] = 'My communications';
$string['comms:desc'] = 'Choose which automated emails [[tutorshort]] may send you. Off by default. You can change this any time.';
$string['comms:milestones_label'] = 'Email me when I reach a milestone (7-day streak, 30-day streak, course completion).';
$string['comms:audit_log_title'] = 'What [[tutorshort]] has sent me';
$string['comms:audit_log_empty'] = '[[tutorshort]] has not sent you any emails.';
$string['comms:memory_title'] = "What [[tutorshort]] has remembered about how I learn";
$string['comms:memory_desc'] = 'These notes are private to your chat with [[tutorshort]]. They help [[tutorshort]] pick a different angle when a topic is hard. Clear any time.';
$string['comms:memory_clear'] = 'Clear all memory notes';

// Milestone email copy.
$string['milestone:streak_subject'] = '{$a->days}-day streak in {$a->coursename}';
$string['milestone:streak_body_text'] = "Hi {\$a->firstname},\n\nYou have shown up {\$a->days} days in a row in {\$a->coursename}. That kind of consistency is the part of learning that is hardest to fake.\n\nWhenever you are ready, [[tutorshort]] is here.\n\n— {\$a->institution}";
$string['milestone:completion_subject'] = 'You finished {$a->coursename}';
$string['milestone:completion_body_text'] = "Hi {\$a->firstname},\n\nYou finished {\$a->coursename}. That is a real thing you did.\n\nIf you want to keep going, [[tutorshort]] can help you pick a related next course or revisit a topic you found interesting.\n\n— {\$a->institution}";
$string['milestone:trigger_streak7'] = '7-day activity streak reached';
$string['milestone:trigger_streak30'] = '30-day activity streak reached';
$string['milestone:trigger_completion'] = 'Course completion recorded';

// Plugin Updates.

// CDN / Frontend Delivery settings.
$string['settings:cdn_heading'] = 'CDN / Frontend Delivery';
$string['settings:cdn_heading_desc'] = 'Serve frontend assets (JS/CSS) from an external CDN instead of the Moodle filesystem. This allows frontend updates without a plugin upgrade. Leave the CDN URL empty to use the local plugin files.';
$string['settings:cdn_url'] = 'CDN Base URL';
$string['settings:cdn_url_desc'] = 'Base URL where sola.min.js and sola.min.css are hosted. Example: https://your-org.github.io/sola-cdn. Leave empty to use local plugin files.';
$string['settings:cdn_version'] = 'CDN Asset Version';
$string['settings:cdn_version_desc'] = 'Version string appended to CDN URLs for cache busting. Update this after each CDN deploy (e.g. 3.2.4 or a commit hash).';

// Analytics dashboard.
$string['analytics:tab_overall'] = 'Overall Usage';
$string['analytics:tab_bycourse'] = 'By Course';
$string['analytics:tab_comparison'] = 'AI vs Non-Users';
$string['analytics:tab_byunit'] = 'By Unit';
$string['analytics:tab_usagetypes'] = 'Usage Types';
$string['analytics:tab_themes'] = 'Themes';
$string['analytics:tab_feedback'] = 'AI Feedback';
$string['analytics:total_students'] = 'Total Students';
$string['analytics:active_users'] = 'Active AI Users';
$string['analytics:msgs_per_student'] = 'Messages per Student';
$string['analytics:avg_session'] = 'Average Session Duration';
$string['analytics:return_rate'] = 'Return Rate';
$string['analytics:total_sessions'] = 'Total Sessions';
$string['analytics:thumbs_up'] = 'Thumbs Up';
$string['analytics:thumbs_down'] = 'Thumbs Down';
$string['analytics:hallucination_flags'] = 'Hallucination Flags';
$string['analytics:msgs_to_resolution'] = 'Messages to Resolution';
$string['analytics:helpful'] = 'Helpful';
$string['analytics:not_helpful'] = 'Not helpful';
$string['analytics:flag_hallucination'] = 'This response contains inaccurate information';
$string['analytics:submit_rating'] = 'Submit';
$string['analytics:thanks_feedback'] = 'Thanks for your feedback';

// Practice Scoring.
$string['rubric:score_title_conversation'] = 'Conversation Practice Score';
$string['rubric:score_title_pronunciation'] = 'Pronunciation Practice Score';
$string['rubric:overall'] = 'Overall';
$string['rubric:practice_again'] = 'Practice Again';
$string['rubric:done'] = 'Done';
$string['rubric:scoring'] = 'Evaluating your practice session...';
$string['rubric:encourage_high'] = 'Excellent work! Keep it up!';
$string['rubric:encourage_mid'] = 'Good effort! Keep practicing to improve.';
$string['rubric:encourage_low'] = 'Nice start! Regular practice will help you improve.';

// Analytics Export (Redash).
$string['redash_heading'] = 'Analytics Export';
$string['redash_heading_desc'] = 'Configure API key access for external analytics platforms like Redash. The export endpoint provides read-only JSON access to usage data, feedback, and cost analytics.';
$string['redash_api_key'] = 'Redash API Key';
$string['redash_api_key_desc'] = 'API key for external analytics platforms like Redash. Provides read-only access to usage data, feedback, and cost analytics. Leave blank to disable the export endpoint.';
$string['rag_cap_blocked'] = 'Indexing did not run: the RAG spend cap for this period has been reached. Raise the cap, or wait for the next period. The existing index is left untouched.';
$string['settings:redash_export_window_days'] = 'Export lookback window (days)';
$string['settings:redash_export_window_days_desc'] = 'How far back the export reaches when the caller does not pass a "since" timestamp. The default of 90 days keeps a data source that omits the parameter from pulling every row ever recorded; a caller can still request a specific window, or pass since=0 for an all-time backfill. Set to 0 to make all-time the default again.';
$string['settings:redash_allow_deanonymized'] = 'Allow de-anonymized export';
$string['settings:redash_allow_deanonymized_desc'] = 'Off by default. When off, a request for anonymize=0 is refused and learners always appear as pseudonyms. Turn this on only if an external report genuinely needs real learner names, and remember that the export authenticates with a shared API key rather than a signed-in administrator, so anyone holding the key can then retrieve those names. De-anonymized requests are audit-logged with the requesting IP either way.';

// v7.2.1: audit log viewer. The rows were always written; nothing could read them.
$string['auditlog:title'] = '[[tutorshort]] Audit Log';
$string['auditlog:intro'] = 'Actions recorded by [[tutorshort]]: emergency switches, provider failover, de-anonymized exports and integrity checks. Read-only. Rows are removed automatically once they pass the retention period set in the plugin settings.';
$string['chat:turn_failed'] = 'This reply could not be completed. Nothing you did caused it — please try again.';
$string['auditlog:empty'] = 'Nothing has been recorded yet.';
$string['auditlog:empty_page'] = 'No entries on this page. Use Previous to go back.';
$string['auditlog:unknown_user'] = 'Deleted or unknown user (id {$a})';
$string['auditlog:col_time'] = 'Time';
$string['auditlog:col_action'] = 'Action';
$string['auditlog:col_user'] = 'User';
$string['auditlog:col_course'] = 'Course';
$string['auditlog:col_ip'] = 'IP address';
$string['auditlog:col_details'] = 'Details';
$string['auditlog:settings_link'] = 'Open the audit log';

// v6.1.0: web emergency panel.
$string['emergency:title'] = '[[tutorshort]] Emergency Controls';
$string['emergency:page_warning'] = 'These switches take effect immediately for every learner on the site. Each action writes an audit row. Granular switches leave the rest of [[tutorshort]] running; the master kill removes the widget entirely.';
$string['emergency:back_to_settings'] = '[[tutorshort]] Settings';
$string['emergency:state_disabled'] = 'DISABLED';
$string['emergency:state_active'] = 'Active';
$string['emergency:confirm_label'] = 'I understand this affects every learner immediately';
$string['emergency:confirm_required'] = 'Please tick the confirmation checkbox before disabling a subsystem.';
$string['emergency:reason_placeholder'] = 'Reason (recorded in the audit log)';
$string['emergency:disable_button'] = 'Disable';
$string['emergency:restore_button'] = 'Restore';
$string['emergency:disabled_notice'] = 'Subsystem "{$a->flag}" disabled. Config touched: {$a->touched}';
$string['emergency:restored_notice'] = 'Subsystem "{$a->flag}" restored. Config touched: {$a->touched}';
$string['emergency:cli_reference'] = 'The same controls are available from the on-call shell:';
$string['emergency:chat_stopped'] = '[[tutorshort]] is paused right now. Your course materials are unaffected, and this is not something you did — please try again later.';
$string['emergency:flag_chat'] = 'Chat';
$string['emergency:flag_chat_desc'] = 'Stops every [[tutorshort]] AI call — chat, quizzes, flashcards and scoring — for learners, administrators and scheduled tasks alike. The widget still renders and learners see a short paused notice. The backend self-test and health check stay available, so you can check the provider before restoring.';
$string['emergency:flag_voice'] = 'Voice';
$string['emergency:flag_voice_desc'] = 'Clears the active realtime voice provider (stashed for exact restore). Text chat keeps working.';
$string['emergency:flag_rag'] = 'RAG';
$string['emergency:flag_rag_desc'] = 'Disables retrieval and indexing. Chat continues without course-content grounding.';
$string['emergency:flag_outreach'] = 'Outreach';
$string['emergency:flag_outreach_desc'] = 'Stops digest, milestone, and reminder emails. Chat is unaffected.';
$string['emergency:flag_all'] = 'MASTER KILL';
$string['emergency:flag_all_desc'] = 'Disables the entire plugin: widget gone from every page, scheduled tasks stop, voice cleared, RAG off, outreach off. The strongest switch — use for a security incident or when [[tutorshort]] must be taken offline immediately.';
$string['emergency:settings_link'] = 'Emergency controls';
$string['emergency:settings_link_desc'] = 'Per-subsystem kill switches (chat / voice / RAG / outreach / master) with audit logging — the web equivalent of <code>admin/cli/emergency_disable.php</code>. Open <a href="{$a}">[[tutorshort]] Emergency Controls</a>.';

// Integrity Checks.
$string['integrity:title'] = 'Integrity Checks';
$string['integrity:desc'] = 'Automated daily health checks that verify PHP syntax, JS builds, lang files, database tables, and more. Email alerts are sent only when issues are found.';
$string['integrity:enabled'] = 'Enable Daily Integrity Checks';
$string['integrity:enabled_desc'] = 'Run automated plugin health checks daily at 3 AM server time.';
$string['integrity:email'] = 'Report Email Address(es)';
$string['integrity:email_desc'] = 'Email address(es) for failure reports. Separate multiple addresses with commas. Leave blank to notify the primary site admin.';
$string['integrity:view_results'] = 'View Integrity Results';
$string['integrity:run_now'] = 'Run Checks Now';

// RAG admin page.
$string['ragadmin:title'] = 'RAG Index Status & Reindex';
$string['ragadmin:back_to_settings'] = 'Back to plugin settings';
$string['ragadmin:view_status'] = 'View RAG index status / reindex';
$string['ragadmin:rag_disabled_notice'] = 'RAG is currently disabled. Enable it in the plugin settings to activate semantic search. You can still pre-index courses below so the index is ready when you enable RAG.';
$string['ragadmin:reindexall'] = 'Reindex all active courses';
$string['ragadmin:reindexall_desc'] = 'Runs incremental indexing on all courses with active enrolments. Only new or changed content is re-embedded.';
$string['ragadmin:reindexall_confirm'] = 'This will call the embedding API for all new/changed content across all active courses. Continue?';
$string['ragadmin:reindexall_done'] = 'Reindexing complete: {$a->courses} course(s) processed — {$a->indexed} chunks indexed, {$a->skipped} skipped, {$a->errors} error(s).';
$string['ragadmin:reindexcourse_done'] = 'Course reindexed: {$a->indexed} chunks indexed, {$a->skipped} skipped, {$a->errors} error(s).';
$string['ragadmin:no_content_documents'] = '{$a->count} document(s) produced no indexable text and were not chunked (usually mostly-embedded or very short pages): {$a->titles}. If any of these should be searchable, add on-page text or a transcript, then reindex.';
$string['ragadmin:deleteindex'] = 'Clear index';
$string['ragadmin:deleteindex_confirm'] = 'Delete all indexed chunks for this course? The AI tutor will fall back to full content stuffing until the course is re-indexed.';
$string['ragadmin:deleteindex_done'] = 'Course index cleared.';
$string['ragadmin:index_status'] = 'Per-course index status';
$string['ragadmin:no_courses'] = 'No indexed courses and no active courses found.';
$string['ragadmin:never'] = 'Never';
$string['ragadmin:reindex'] = 'Reindex';
$string['ragadmin:stat_courses_indexed'] = 'Courses indexed';
$string['ragadmin:stat_total_chunks'] = 'Total chunks';
$string['ragadmin:stat_embedded_chunks'] = 'Embedded chunks';
$string['ragadmin:stat_active_courses'] = 'Active courses';
$string['ragadmin:col_course'] = 'Course';
$string['ragadmin:col_chunks'] = 'Chunks';
$string['ragadmin:col_embedded'] = 'Embedded';
$string['ragadmin:col_lastindexed'] = 'Last indexed';
$string['ragadmin:col_actions'] = 'Actions';

// Privacy - additional tables.
$string['privacy:metadata:local_ai_course_assistant_plans'] = 'Stores student study plans.';
$string['privacy:metadata:local_ai_course_assistant_plans:userid'] = 'The ID of the user who owns the study plan.';
$string['privacy:metadata:local_ai_course_assistant_plans:courseid'] = 'The course the study plan belongs to.';
$string['privacy:metadata:local_ai_course_assistant_plans:hours_per_week'] = 'Hours per week the student plans to study.';
$string['privacy:metadata:local_ai_course_assistant_plans:plan_data'] = 'The study plan details in JSON format.';
$string['privacy:metadata:local_ai_course_assistant_reminders'] = 'Stores study reminder preferences and subscriptions.';
$string['privacy:metadata:local_ai_course_assistant_reminders:userid'] = 'The ID of the user subscribed to reminders.';
$string['privacy:metadata:local_ai_course_assistant_reminders:channel'] = 'The reminder channel (email or whatsapp).';
$string['privacy:metadata:local_ai_course_assistant_reminders:destination'] = 'The email address or phone number for reminders.';
$string['privacy:metadata:local_ai_course_assistant_reminders:country_code'] = 'The user\'s country code for regulatory compliance.';
$string['privacy:metadata:local_ai_course_assistant_feedback'] = 'Stores user feedback and ratings.';
$string['privacy:metadata:local_ai_course_assistant_feedback:userid'] = 'The ID of the user who submitted feedback.';
$string['privacy:metadata:local_ai_course_assistant_feedback:courseid'] = 'The course the feedback relates to.';
$string['privacy:metadata:local_ai_course_assistant_feedback:rating'] = 'The numeric rating given.';
$string['privacy:metadata:local_ai_course_assistant_feedback:comment'] = 'The feedback comment text.';
$string['privacy:metadata:local_ai_course_assistant_feedback:browser'] = 'The browser used when submitting feedback.';
$string['privacy:metadata:local_ai_course_assistant_feedback:os'] = 'The operating system used when submitting feedback.';
$string['privacy:metadata:local_ai_course_assistant_feedback:device'] = 'The device type used when submitting feedback.';
$string['privacy:metadata:local_ai_course_assistant_feedback:screen_size'] = 'The screen size when submitting feedback.';
$string['privacy:metadata:local_ai_course_assistant_feedback:user_agent'] = 'The browser user agent string.';
$string['privacy:metadata:local_ai_course_assistant_feedback:page_url'] = 'The page URL where feedback was submitted.';
$string['privacy:metadata:local_ai_course_assistant_feedback:timecreated'] = 'The time the feedback was submitted.';
$string['privacy:metadata:local_ai_course_assistant_survey_resp'] = 'Stores survey responses from students.';
$string['privacy:metadata:local_ai_course_assistant_survey_resp:userid'] = 'The ID of the user who responded.';
$string['privacy:metadata:local_ai_course_assistant_survey_resp:courseid'] = 'The course the survey relates to.';
$string['privacy:metadata:local_ai_course_assistant_survey_resp:question_index'] = 'The index of the question answered.';
$string['privacy:metadata:local_ai_course_assistant_survey_resp:answer'] = 'The answer text or selection.';
$string['privacy:metadata:local_ai_course_assistant_survey_resp:timecreated'] = 'The time the response was submitted.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp'] = 'Stores usability testing responses.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp:userid'] = 'The ID of the user who completed the test.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp:courseid'] = 'The course the usability test relates to.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp:task_index'] = 'The index of the task completed.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp:rating'] = 'The numeric rating given for the task.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp:answer'] = 'The free-text response for the task.';
$string['privacy:metadata:local_ai_course_assistant_ut_resp:timecreated'] = 'The time the response was submitted.';
$string['privacy:metadata:local_ai_course_assistant_audit'] = 'Stores audit log entries for compliance tracking. As well as administrator actions such as emergency switches and provider failover, a row is recorded for each message a learner sends, holding the time, course, conversation, message length and originating IP address. Message content is never stored here.';
$string['privacy:metadata:local_ai_course_assistant_audit:userid'] = 'The ID of the user whose action was logged.';
$string['privacy:metadata:local_ai_course_assistant_audit:courseid'] = 'The course context of the action.';
$string['privacy:metadata:local_ai_course_assistant_audit:action'] = 'The action that was performed.';
$string['privacy:metadata:local_ai_course_assistant_audit:ipaddress'] = 'The IP address of the user.';
$string['privacy:metadata:local_ai_course_assistant_audit:useragent'] = 'The browser user agent string.';
$string['privacy:metadata:local_ai_course_assistant_audit:details'] = 'Additional details about the action.';
$string['privacy:metadata:local_ai_course_assistant_audit:timecreated'] = 'The time the action was logged.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores'] = 'Stores practice session scores and AI feedback.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:userid'] = 'The ID of the user who completed the practice.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:courseid'] = 'The course the practice session belongs to.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:session_type'] = 'The type of practice session (conversation or pronunciation).';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:overall_score'] = 'The overall score achieved.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:scores'] = 'Per-criterion scores in JSON format.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:ai_feedback'] = 'AI-generated feedback on the practice session.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:session_meta'] = 'Optional metadata you supplied for the session, such as the name, topic, and target length of a Soapbox speech. Never includes audio or a transcript.';
$string['privacy:metadata:local_ai_course_assistant_practice_scores:timecreated'] = 'The time the score was recorded.';

// v5.3.17: privacy metadata strings for tables added in v5.0–v5.3 that
// had not been declared in the privacy provider. Each table requires
// at least one summary string and one per-userid-field string so the
// core_privacy table-coverage test passes.
$string['privacy:metadata:msg_ratings'] = 'Stores per-message thumbs-up/down ratings.';
$string['privacy:metadata:msg_ratings:userid'] = 'The user who rated the message.';
$string['privacy:metadata:profiles'] = 'Generated learner profiles used to personalise replies.';
$string['privacy:metadata:profiles:userid'] = 'The user the profile describes.';
$string['privacy:metadata:obj_att'] = 'Per-learner mastery attempts on course objectives.';
$string['privacy:metadata:obj_att:userid'] = 'The learner whose attempt is recorded.';
$string['privacy:metadata:flashcards'] = 'Per-learner flashcard state.';
$string['privacy:metadata:flashcards:userid'] = 'The learner the flashcards belong to.';
$string['privacy:metadata:review_res'] = 'Audit resolution log for needs-review queue items.';
$string['privacy:metadata:review_res:resolved_by'] = 'The reviewer who resolved the entry.';
$string['privacy:metadata:review_res:note'] = 'The reviewer\'s note on the entry.';
$string['privacy:metadata:review_res:outcome'] = 'The reviewer\'s outcome for an answer item: confirmed bad, false alarm, content gap or rule too strict.';
$string['privacy:metadata:radar_sched'] = 'Scheduled Learning Radar deliveries.';
$string['privacy:metadata:radar_sched:creator'] = 'The user who created the schedule.';
$string['privacy:metadata:avatar_sess'] = 'Talking-avatar streaming session log.';
$string['privacy:metadata:avatar_sess:userid'] = 'The learner whose session was logged.';
$string['privacy:metadata:learner_goals'] = 'Volunteered learner goals (why-here, what-becoming).';
$string['privacy:metadata:learner_goals:userid'] = 'The learner who provided the goals.';
$string['privacy:metadata:learner_memory'] = 'Bounded carryover personalisation notes.';
$string['privacy:metadata:learner_memory:userid'] = 'The learner the memory describes.';
$string['privacy:metadata:streak'] = 'Per-learner activity streak counter.';
$string['privacy:metadata:streak:userid'] = 'The learner whose streak is tracked.';
$string['privacy:metadata:struggle_signal'] = 'Auto-purged struggle classifier signals (private to chat).';
$string['privacy:metadata:struggle_signal:userid'] = 'The learner whose chat session was scored.';
$string['privacy:metadata:sbx_rec'] = 'Soapbox presentation recordings. The media object is deleted after the retention window; the transcript is kept for feedback and access requests.';
$string['privacy:metadata:sbx_rec:userid'] = 'The learner who made the recording.';
$string['privacy:metadata:sbx_rec:transcript'] = 'The speech-to-text transcript of the recording.';
$string['privacy:metadata:sbx_rec:duration_seconds'] = 'The length of the recording in seconds.';
$string['privacy:metadata:sbx_rec:storage_key'] = 'The storage location of the recorded video or audio, until it is deleted at the end of the retention window.';
$string['privacy:metadata:sbx_rec:deck_key']    = 'The storage location of the slide deck uploaded with the recording, until it is deleted with the recording.';
$string['privacy:metadata:sbx_rec:frames_key']  = 'The storage location of the still frames sampled from the recording for body-language feedback. Deleted with the recording.';
$string['privacy:metadata:sbx_rec:timecreated'] = 'When the recording was made.';
$string['privacy:metadata:outreach_log'] = 'Audit log of empathetic outreach emails.';
$string['privacy:metadata:outreach_log:userid'] = 'The learner the outreach was sent to.';
$string['privacy:metadata:outreach_log:dryrun'] = 'Whether the row was written in dry-run mode (no email was actually sent).';
$string['privacy:metadata:email_optout'] = 'Per-recipient email opt-out preferences (which email types a recipient has unsubscribed from).';
$string['privacy:metadata:email_optout:email'] = 'The recipient email address the opt-out applies to.';
$string['privacy:metadata:email_optout:optout_type'] = 'The email type the recipient has opted out of.';
$string['privacy:metadata:email_optout:userid'] = 'The Moodle user the opt-out belongs to, when known.';
$string['privacy:path:email_optout'] = 'Email opt-outs';
// v7.5.2: model-registry tables added in v7.4.0. Each records which site
// administrator made a configuration change. Declared, but never exported or
// erased: the rows are site configuration, not learner data.
$string['privacy:metadata:models'] = 'Model registry entries: the per-model pricing and capability overrides a site administrator maintains. The only personal data is the identifier of the administrator who last saved the entry. These rows are site configuration rather than personal data about a learner, so they are not included in a data export and are not removed when a user requests erasure.';
$string['privacy:metadata:models:addedby'] = 'The site administrator who last saved this model registry entry. Empty when the entry was written by an automated price feed.';
$string['privacy:metadata:pricesrc'] = 'Pricing feed definitions: the vendor price lists a site administrator has configured the plugin to fetch. The only personal data is the identifier of the administrator who added the feed. These rows are site configuration rather than personal data about a learner, so they are not included in a data export and are not removed when a user requests erasure.';
$string['privacy:metadata:pricesrc:addedby'] = 'The site administrator who added this pricing feed. Empty when the feed ships with the plugin.';
$string['privacy:metadata:bench'] = 'Provider benchmark runs: the model comparison results a site administrator has generated. The only personal data is the identifier of the administrator who started the run. These rows are site configuration rather than personal data about a learner, so they are not included in a data export and are not removed when a user requests erasure.';
$string['privacy:metadata:bench:createdby'] = 'The site administrator who started this benchmark run. Empty when the run was started from the command line.';
$string['privacy:metadata:sbx_assign'] = 'Soapbox presentation assignments: the tasks a teacher sets up for a course. The only personal data is the identifier of the staff member who last edited the assignment. These rows are course configuration rather than personal data about a learner, so they are not included in a data export and are not removed when a user requests erasure, which would otherwise reshape an assignment other learners are still working against.';
$string['privacy:metadata:sbx_assign:usermodified'] = 'The staff member who last edited this presentation assignment.';
// External locations that personal data may be transmitted to.
$string['privacy:metadata:ai_provider'] = 'To generate tutoring responses, learner-authored content is sent to the AI provider configured by the site or course administrator.';
$string['privacy:metadata:ai_provider:message'] = 'The message text and attachments the learner sends to the AI tutor.';
$string['privacy:metadata:ai_provider:coursecontext'] = 'Course and activity context (such as the course name and current page) included to ground the response.';
$string['privacy:metadata:ai_provider:firstname'] = 'The learner\'s first name, so the tutor can address them by name.';
$string['privacy:metadata:ai_provider:history'] = 'Earlier messages of the same conversation. For background features that summarize learners (the learner profile and objective mastery) and for staff analysis (Learning Radar, course insights), excerpts of learners\' conversations and their feedback, survey and usability-testing answers.';
$string['privacy:metadata:ai_provider:learnerprofile'] = 'What the plugin has stored or worked out about the learner in the course, when those features are on: their saved goals, memory notes from earlier sessions, the learner profile, their progress on the course objectives, their study plan, where they are in their program (which program courses they\'ve completed and which comes next) and whether they\'re ready for the next course.';
$string['privacy:metadata:ai_provider:otherproviders'] = 'Some features can send this data to a different provider from the one chat uses, when the administrator chose one: the failover backups, the premium tier, a course\'s own provider, the mastery classifier, quiz generation, essay scoring and Soapbox vision. Each provider keeps what it receives under its own terms, and erasing the learner\'s data in Moodle doesn\'t remove it from the provider.';
$string['privacy:metadata:ai_provider:submission'] = 'Work the learner submits for feedback: essays, the transcript of a Soapbox speech with its stated topic and target length, and the text and page images of a Soapbox slide deck.';
$string['privacy:metadata:ai_provider:videoframes'] = 'Still frames of the learner taken from a Soapbox video recording, sent for body-language feedback when that feature is on.';
$string['privacy:metadata:voice_provider'] = 'When voice input or output is used, audio and text are sent to the configured speech-to-text / text-to-speech provider.';
$string['privacy:metadata:voice_provider:audio'] = 'Recorded audio of the learner speaking, sent for transcription, or streamed live to the provider during a live voice conversation.';
$string['privacy:metadata:voice_provider:instructions'] = 'For live voice conversations, the tutoring instructions built for the learner, which include their first name and, when those features are on, their saved goals and memory notes.';
$string['privacy:metadata:voice_provider:ipaddress'] = 'The learner\'s IP address and browser user agent: in a live voice conversation the learner\'s browser connects directly to the provider, or to the proxy the administrator configured.';
$string['privacy:metadata:voice_provider:recording'] = 'A Soapbox presentation recording (video with sound, or audio only), sent whole for transcription.';
$string['privacy:metadata:voice_provider:text'] = 'Text sent to the provider to be synthesised into speech.';
$string['privacy:metadata:zendesk'] = 'When human-support escalation is enabled and the learner consents, their contact details and message are sent to Zendesk to open a support ticket.';
$string['privacy:metadata:zendesk:coursecontext'] = 'The name of the course and the address of the page the learner was on.';
$string['privacy:metadata:zendesk:name'] = 'The learner full name, used to identify the support requester.';
$string['privacy:metadata:zendesk:email'] = 'The learner email address, used to reply to the support request.';
$string['privacy:metadata:zendesk:message'] = 'The message or conversation content the learner chose to escalate.';
$string['privacy:metadata:zendesk:ticket'] = 'The support ticket made from these. Zendesk keeps it under the site\'s Zendesk account and its retention settings, and erasing the learner\'s data in Moodle doesn\'t delete it.';
$string['privacy:metadata:radar_webhook'] = 'When Learning Radar delivery to a Slack or Microsoft Teams webhook is configured, the generated report is posted to that external endpoint.';
$string['privacy:metadata:radar_webhook:email'] = 'When the report is emailed (on demand, by a schedule or as the anomaly digest), it goes to an address staff type in, which may be outside the site.';
$string['privacy:metadata:radar_webhook:report'] = 'The Learning Radar report content, which may reference learner activity in the course.';

// AI Insights.
$string['insights:title'] = 'AI Insights';
$string['insights:desc'] = 'Analyze feedback, survey, and usability testing data to surface issues, feature requests, and recommendations.';
$string['insights:generate'] = 'Generate AI Insights';
$string['insights:generating'] = 'Analyzing data… this may take a moment.';
$string['insights:no_data'] = 'No feedback, survey, or usability testing data available to analyze yet. Insights will be available once users submit feedback or complete surveys.';
$string['insights:error'] = 'Could not generate insights.';

// Analytics dashboard.
$string['analytics:title'] = 'AI Tutor Analytics';
$string['instructor_dashboard:navlink'] = 'AI Tutor Dashboard';
// Analytics dashboard labels rendered by amd/src/analytics_dashboard.js (passed in from PHP).
$string['analytics_js:total_students'] = 'Total Enrolled';
$string['analytics_js:active_ai_users'] = 'Active AI Users';
$string['analytics_js:msgs_per_student'] = 'Msgs / Active User';
$string['analytics_js:avg_session'] = 'Avg Session';
$string['analytics_js:return_rate'] = 'Return Rate';
$string['analytics_js:total_sessions'] = 'Total Sessions';
$string['analytics_js:ai_users'] = 'AI Users';
$string['analytics_js:non_users'] = 'Non-Users';
$string['analytics_js:thumbs_up'] = 'Thumbs Up';
$string['analytics_js:thumbs_down'] = 'Thumbs Down';
$string['analytics_js:hallucination_flags'] = 'Hallucination Flags';
$string['analytics_js:avg_star_rating'] = 'Avg Star Rating';
$string['analytics_js:avg_msgs_resolution'] = 'Avg Msgs to Resolution';
$string['analytics_js:survey_respondents'] = 'Survey Respondents';
$string['analytics_js:messages'] = 'Messages';
$string['analytics_js:course'] = 'Course';
$string['analytics_js:section'] = 'Section';
$string['analytics_js:students'] = 'Students';
$string['analytics_js:frequency'] = 'Frequency';
$string['analytics_js:responses'] = 'Responses';
$string['analytics_js:error_loading'] = 'Error loading data';
$string['analytics_js:loading'] = 'Loading analytics...';
$string['analytics_js:no_course_data'] = 'No course data available.';
$string['analytics_js:no_unit_data'] = 'No unit data yet. Unit tracking accumulates as students use the assistant.';
$string['analytics_js:no_keyword_data'] = 'No keyword data available for this period.';
$string['analytics:overview'] = 'Overview';
$string['analytics:total_conversations'] = 'Total conversations';
$string['analytics:total_messages'] = 'Total messages';
$string['analytics:active_students'] = 'Active students';
$string['analytics:avg_messages_per_student'] = 'Avg messages per student';
$string['analytics:offtopic_rate'] = 'Off-topic rate';
$string['analytics:escalation_count'] = 'Escalated to support';
$string['analytics:studyplan_adoption'] = 'Students with study plans';
$string['analytics:usage_trends'] = 'Usage Trends';
$string['analytics:daily_messages'] = 'Daily message volume';
$string['analytics:hotspots'] = 'Course Hotspots';
$string['analytics:hotspots_desc'] = 'Course sections most frequently referenced in student questions. Higher counts may indicate areas where students need more support.';
$string['analytics:section'] = 'Section';
$string['analytics:mention_count'] = 'Mentions';
$string['analytics:common_prompts'] = 'Common Prompt Patterns';
$string['analytics:common_prompts_desc'] = 'Frequently recurring question patterns from students. Review these to identify systemic gaps in course content.';
$string['analytics:prompt_pattern'] = 'Pattern';
$string['analytics:frequency'] = 'Frequency';
$string['analytics:recent_activity'] = 'Recent Activity';
$string['analytics:no_data'] = 'No analytics data available yet. Data will appear once students begin using the AI tutor.';
$string['analytics:timerange'] = 'Time range';
$string['analytics:last_7_days'] = 'Last 7 days';
$string['analytics:last_30_days'] = 'Last 30 days';
$string['analytics:all_time'] = 'All time';
$string['analytics:export'] = 'Export data';
$string['analytics:provider_comparison'] = 'Chat Provider Comparison';
$string['analytics:provider_comparison_desc'] = 'Compare per-turn response counts, token spend, and average response length across the chat providers used in this course. Voice (Realtime / TTS / STT) sessions and RAG embedding calls are not surfaced here yet — the underlying logs do capture them, and a Voice / RAG comparison panel is on the v5.1 roadmap.';
$string['analytics:provider'] = 'Provider';
$string['analytics:response_count'] = 'Responses';
$string['analytics:avg_response_length'] = 'Avg response length';
$string['analytics:total_tokens'] = 'Total tokens (all AI calls)';
$string['analytics:total_tokens_hint'] = 'Includes retrieval: embedding and reranking calls, which dominate this figure on a site with RAG enabled. Chat replies are counted here too but are a small fraction of it. The session and learner counts elsewhere on this page measure chat only, which is why the two can look wildly different.';
$string['analytics:avg_tokens'] = 'Avg tokens / response';

// User settings.
$string['usersettings:title'] = 'AI Course Assistant - Your Data';
$string['usersettings:intro'] = 'Manage your AI tutor chat data and privacy settings';
$string['usersettings:privacy_info'] = 'Your conversations with the AI tutor are stored to provide you with continuous support throughout your course. You have full control over this data and can delete it at any time.';
$string['usersettings:usage_stats'] = 'Your Usage Statistics';
$string['usersettings:total_messages'] = 'Total messages';
$string['usersettings:total_conversations'] = 'Conversations';
$string['usersettings:messages'] = 'Messages';
$string['usersettings:last_activity'] = 'Last activity';
$string['usersettings:delete_course_data'] = 'Delete course data';
$string['usersettings:no_data'] = 'You haven\'t used the AI tutor yet. Your usage data will appear here once you start chatting.';
$string['usersettings:delete_all_title'] = 'Delete All Your Data';
$string['usersettings:delete_all_warning'] = 'This will permanently delete all your AI tutor conversations across all courses. This action cannot be undone.';
$string['usersettings:delete_all_button'] = 'Delete All My Data';
$string['usersettings:confirm_delete_course'] = 'Are you sure you want to permanently delete all your AI tutor data for the course "{$a}"? This action cannot be undone.';
$string['usersettings:confirm_delete_all'] = 'Are you sure you want to permanently delete ALL your AI tutor data across all courses? This action cannot be undone.';
$string['usersettings:data_deleted'] = 'Your data has been deleted.';
$string['usersettings:download'] = 'Download my {$a} data';
$string['usersettings:download_help'] = 'Download a complete JSON copy of every {$a} record tied to your account: conversations, messages, ratings, study plans, reminders, practice scores, survey responses, profile, and audit entries.';
$string['usersettings:privacy_notice_link'] = 'Read the {$a} privacy notice';

// Privacy notice page.
$string['privacy:title'] = '{$a} Privacy Notice';

// Admin: Find user → export + purge.
$string['admin:user_data:title'] = '{$a} — Learner data export and purge';
$string['admin:user_data:intro'] = 'Operational path for a GDPR Article 15 (access) or Article 17 (erasure) request. Look up a learner by Moodle user id, review the rows this plugin holds for them, and export or purge.';
$string['admin:user_data:search_label'] = 'Moodle user id';
$string['admin:user_data:lookup'] = 'Look up';
$string['admin:user_data:not_found'] = 'No user found with that id.';
$string['admin:user_data:download'] = 'Download all learner data as JSON';
$string['admin:user_data:purge'] = 'Purge all learner data for this user';
$string['admin:user_data:confirm_purge'] = 'Permanently delete every record for {$a}? This cascades through conversations, messages, ratings, study plans, reminders, profiles, practice scores, surveys, audit entries, and feedback. The action cannot be undone.';
$string['admin:user_data:purged'] = 'All data for the selected user has been purged.';

// First-run consent banner. {$a->product} = short product name, {$a->institution} = institution name.
$string['chat:consent_heading'] = 'Before you chat with {$a->product}';
$string['chat:consent_body'] = '{$a->product} is an AI powered learning assistant. Your messages and {$a->product}\'s replies are stored in {$a->institution}\'s Moodle database and the most recent ten turns are sent to an approved AI model provider to answer your questions. Your first name is shared for personalization; no other identifying information is sent to the AI provider. If you ask for human help and your question is escalated, this conversation (including your name and email) may be shared with our support team. You can download, delete, or stop using {$a->product} at any time.';
$string['chat:consent_accept'] = 'I understand, start {$a}';
$string['chat:consent_scroll_hint'] = 'Please scroll to the bottom to read the full notice before continuing.';
$string['chat:consent_privacy_link'] = 'Read the full privacy notice';

// Scheduled tasks (v3.9.12).
$string['task:audit_cleanup'] = 'AI Course Assistant audit table cleanup';
$string['task:conversation_retention'] = 'AI Course Assistant conversation retention sweeper';
$string['task:soapbox_cleanup'] = 'Soapbox recording retention and cleanup';
$string['settings:audit_retention_days'] = 'Audit log retention (days)';
$string['settings:audit_retention_days_desc'] = 'Daily scheduled task purges audit rows older than this. 0 disables. Default 365.';
$string['settings:conversation_retention_days'] = 'Conversation retention (days)';
$string['settings:conversation_retention_days_desc'] = 'Daily scheduled task purges conversation rows whose last modified timestamp is older than this. 0 disables. Default 730.';

// SSRF allowlist for self-hosted LLMs on trusted networks (v3.9.28).
$string['settings:ssrf_trusted_endpoints'] = 'SSRF trusted endpoints';
$string['settings:ssrf_trusted_endpoints_desc'] = 'One URL per line. Listed hosts bypass the loopback / private-IP / https-only checks in [[tutorshort]]\'s SSRF validator. Use this only for self-hosted LLMs on a network you control — for example <code>http://localhost:11434</code> for local Ollama, <code>http://10.0.0.5:8000</code> for a vLLM pod on the same VPC. Comparison matches scheme + host + port; any path is ignored. Default empty (block everything internal). Lines starting with <code>#</code> are comments.';

// xAI Realtime proxy (v3.9.13).
$string['settings:xai_proxy_url'] = 'xAI Realtime proxy URL';
$string['settings:xai_proxy_url_desc'] = 'Public wss URL of the [[tutorshort]] xAI Realtime proxy service (for example wss://voice.example.com/xai-rt/rt). When this is set together with the JWT secret, xAI voice routes through the proxy and the master xAI API key never reaches the browser. Leave empty to fall back to the direct connection (not recommended for production).';
$string['settings:xai_proxy_jwt_secret'] = 'xAI Realtime proxy JWT secret';
$string['settings:xai_proxy_jwt_secret_desc'] = 'HS256 shared secret used to sign short-lived session tokens for the xAI Realtime proxy. Must match the MOODLE_JWT_SECRET secret on the Cloudflare Worker. Rotate periodically.';

// Vendor DPA admin view (v3.9.14).
$string['admin:vendor_dpa:title'] = '{$a} — Vendor DPA status';
$string['admin:vendor_dpa:intro'] = 'Training opt-out, DPA, and retention posture for every AI provider driver. Use this to decide which drivers to enable on your site. Tier 2 and higher routing requires a signed DPA and a contractual training opt-out.';
$string['admin:vendor_dpa:maintenance_note'] = 'This table is maintained in classes/vendor_registry.php. Update it when a vendor ToS change lands.';
$string['admin:vendor_dpa:col_provider'] = 'Provider';
$string['admin:vendor_dpa:col_optout'] = 'Training opt-out';
$string['admin:vendor_dpa:col_dpa'] = 'DPA';
$string['admin:vendor_dpa:col_retention'] = 'Retention';
$string['admin:vendor_dpa:col_tier'] = 'Tier ceiling';
$string['admin:vendor_dpa:col_link'] = 'Link';
$string['admin:vendor_dpa:vendor_terms'] = 'Vendor terms';
$string['admin:vendor_dpa:tier'] = 'Tier {$a}';
$string['admin:vendor_dpa:too_contractual'] = 'Contractual (opted out)';
$string['admin:vendor_dpa:too_default_on'] = 'On by default';
$string['admin:vendor_dpa:too_none'] = 'No opt out';
$string['admin:vendor_dpa:too_local'] = 'Local (no vendor)';
$string['admin:vendor_dpa:too_unknown'] = 'Not yet reviewed';
$string['admin:vendor_dpa:dpa_signed'] = 'Signed';
$string['admin:vendor_dpa:dpa_available'] = 'Available';
$string['admin:vendor_dpa:dpa_negotiating'] = 'Negotiating';
$string['admin:vendor_dpa:dpa_not_offered'] = 'Not offered';
$string['admin:vendor_dpa:dpa_not_applicable'] = 'N/A';
$string['admin:vendor_dpa:dpa_unknown'] = 'Unknown';

// White-label contact points (v3.9.15, contact_email added v4.1.9).
$string['settings:contact_email'] = 'Contact email';
$string['settings:contact_email_desc'] = 'General contact email shown on the learner facing privacy notice under "Contact". Leave empty to use the site support email.';
$string['settings:dpo_email'] = 'Data Protection Officer email';
$string['settings:dpo_email_desc'] = 'Optional Data Protection Officer email. Retained for installs that want a dedicated DPO line in addition to the general contact email; the bundled privacy notice surfaces the contact email by default.';
$string['settings:privacy_external_url'] = 'Institution privacy page URL';
$string['settings:privacy_external_url_desc'] = 'Link to the institution level privacy page, shown on the learner facing privacy notice under "Contact". Leave empty to use the site policy page when the site has one, or to hide the line.';

// Privacy notice admin override (v3.9.16).
$string['settings:privacy_notice_override'] = 'Privacy notice override (HTML)';
$string['settings:privacy_notice_override_desc'] = 'If set, this HTML replaces the default branded privacy notice rendered at /local/ai_course_assistant/privacy.php. Use this to drop in the Legal-reviewed text for your institution without editing code. Leave empty to use the default notice, which derives its text from the seven branding config keys.';

// Quiz.
$string['chat:quiz']                    = 'Take a practice quiz';
$string['chat:quiz_setup_title']        = 'Practice Quiz';
$string['chat:quiz_questions']          = 'Number of questions';
$string['chat:quiz_topic']              = 'Topic';
$string['chat:quiz_topic_guided']       = 'AI-guided (based on your progress)';
$string['chat:quiz_topic_adaptive']      = 'Adaptive — focus on my weak spots';
$string['task:learner_weekly_digest']    = 'AI Course Assistant learner weekly digest';
$string['learner_digest:subject']        = 'Your week with {$a->course} — {$a->product}';
$string['learner_digest:optin_offer']    = 'Want a short weekly email with what to focus on next?';
$string['next_best_action:get_started']           = 'Get started on {$a->title}. Open me and ask "help me with {$a->title}".';
$string['next_best_action:get_started_with_module'] = 'Get started on {$a->title}. The module "{$a->module}" covers it.';
$string['next_best_action:review']                = 'Review the basics of {$a->title} — open me and ask "explain {$a->title} like I am new to it".';
$string['next_best_action:review_with_module']    = 'Review the basics of {$a->title} in "{$a->module}", then open me with any questions.';
$string['next_best_action:practice']              = 'Build on what you have on {$a->title}. Open me and ask "give me a worked example for {$a->title}".';
$string['next_best_action:practice_with_module']  = 'Practice {$a->title} alongside "{$a->module}". Open me for worked examples.';
$string['next_best_action:quiz']                  = 'Lock in {$a->title} with a quick quiz. Open me and pick "Quiz Me — adaptive".';
$string['next_best_action:quiz_with_module']      = 'Lock in {$a->title} with a quick quiz. The module "{$a->module}" is where it lives.';
$string['next_best_action:empty_state']           = 'You are looking great on every objective right now — nothing to nudge on. Keep going.';
$string['next_best_action:header']                = 'Here are {$a} things to focus on next:';
$string['mastery_starter:practice_label']         = 'Practice: {$a}';
$string['active_learners:line']                    = '{$a} others are studying this course right now.';
$string['active_learners:line_global']             = '{$a} others are studying right now.';
$string['settings:active_learners_enabled']        = 'Show the active-learners indicator';
$string['settings:active_learners_enabled_desc']   = 'Show a line in the chat drawer telling the learner how many others are studying right now. This is a social-proof nudge rather than a teaching feature, and it polls the server once a minute for every open drawer, so it is off unless you turn it on. The indicator only appears when at least two other learners are active — a "0 others" badge would make a learner feel more alone, not less.';
$string['settings:active_learners_scope']          = 'Active-learners indicator scope';
$string['settings:active_learners_scope_desc']     = 'Whether the "others studying right now" indicator above the chat starters counts learners on the same course only, or learners across the whole site. Default <strong>global</strong> — a global count rarely hits zero, so the indicator actually appears on small courses. Switch to <strong>per-course</strong> for institutions that prefer the more specific signal.';
$string['settings:active_learners_scope_global']   = 'Global (any course)';
$string['settings:active_learners_scope_course']   = 'Per-course only';
$string['learner_digest:unsubscribe_done_title']   = 'Unsubscribed';
$string['learner_digest:unsubscribe_done_body']    = 'Done — you will not receive any more weekly digest emails for this course from {$a->product}. You can opt back in any time from the chat window in your course.';
$string['learner_digest:unsubscribe_invalid_title'] = 'Unsubscribe link no longer valid';
$string['learner_digest:unsubscribe_invalid_body']  = 'This unsubscribe link has expired or is malformed. You can manage email preferences from your course settings.';
$string['email_unsubscribe:done_title']   = 'Unsubscribed';
$string['email_unsubscribe:done_body']    = 'Done — {$a->email} will no longer receive this type of email from {$a->product}. If you change your mind, ask a {$a->product} administrator to re-enable the subscription, or send a new opt-in via the [[tutorshort]] Recipients admin page.';
$string['email_unsubscribe:invalid_title'] = 'Unsubscribe link no longer valid';
$string['email_unsubscribe:invalid_body']  = 'This unsubscribe link has expired or is malformed. Look for a more recent email from us, or contact a site administrator to be removed manually.';
$string['learner_digest:optin_yes']      = 'Yes, send me the weekly email';
$string['learner_digest:optin_no']       = 'No thanks';
$string['learner_digest:optin_thanks']   = 'Got it. You will get a weekly summary every Monday.';
$string['learner_digest:optin_declined'] = 'Got it. No emails — just open me whenever you want a check-in.';
$string['chat:quiz_topic_default']      = 'Current course content';
$string['chat:quiz_topic_custom']       = 'Custom topic…';
$string['chat:quiz_custom_placeholder'] = 'Enter a topic or question...';
$string['chat:quiz_start']              = 'Start Quiz';
$string['chat:quiz_cancel']             = 'Cancel';
$string['chat:quiz_loading']            = 'Generating quiz…';
$string['chat:quiz_error']              = 'Could not generate a quiz. Please try again.';
$string['chat:quiz_correct']            = 'Correct!';
$string['chat:quiz_wrong']              = 'Incorrect.';
$string['chat:quiz_next']               = 'Next question';
$string['chat:quiz_finish']             = 'See results';
$string['chat:quiz_score']              = 'Quiz complete! You scored {$a->score} out of {$a->total}.';
$string['chat:quiz_summary']            = 'I just completed a {$a->total}-question practice quiz on "{$a->topic}" and scored {$a->score}/{$a->total}.';

// Quiz topic categories.
$string['chat:quiz_topic_objectives']   = 'Learning Objectives';
$string['chat:quiz_topic_modules']      = 'Course Topic';
$string['chat:quiz_subtopic_select']    = 'Select a specific item…';
$string['chat:quiz_topic_sections']     = 'Course Sections';

// Quiz end screen.
$string['chat:quiz_score_great']        = 'Excellent work! You really know this material.';
$string['chat:quiz_score_good']         = 'Good effort! Keep reviewing to strengthen your understanding.';
$string['chat:quiz_score_practice']     = 'Keep practicing — try reviewing the related course material, then retake the quiz.';
$string['chat:quiz_review_heading']     = 'Review';
$string['chat:quiz_retake']             = 'Retake Quiz';
$string['chat:quiz_exit']               = 'Exit Quiz';
$string['chat:quiz_your_answer']        = 'Your answer';
$string['chat:quiz_correct_answer']     = 'Correct answer';

// Conversation starters.
$string['chat:starters_label']              = 'Conversation starters';
$string['chat:starter_help_page']           = 'Help With This';
$string['chat:starter_quiz']                = 'Quiz Me On This';
$string['chat:starter_ask_anything']        = 'Ask Anything';
$string['chat:starter_review_practice']     = 'Review & Practice';
$string['chat:starter_study_plan']          = 'Study Plan';
$string['chat:starter_ai_project_coach']    = 'AI Project Coach';
$string['chat:starter_ell_practice']        = 'Conversation Practice';
$string['chat:starter_ell_pronunciation']   = 'Pronunciation Practice';
$string['chat:starter_speak']               = 'Speak a starter';
// Legacy keys kept for backwards compatibility.
$string['chat:starter_explain']             = 'Explain This';
$string['chat:starter_key_concepts']        = 'Key Concepts';
$string['chat:starter_help_me']             = 'AI Help';
$string['chat:starter_ai_coach']            = 'AI Coach';
$string['chat:starter_quick_study']         = 'Quick Study';
$string['chat:starter_help_lesson']         = 'Explain This';
$string['chat:starter_prompt_coach']        = 'AI Prompt Coach';
$string['chat:starter_help_lesson_prompt']  = 'Can you help me understand the current lesson? Give me a summary of the key concepts.';
$string['chat:starter_study_plan_prompt']   = 'I\'d like to plan my current study session. Please ask me: (1) what I want to accomplish today, and (2) how much time I have available. If we\'ve discussed a study plan before, build on it or update it based on my answers.';
$string['chat:starter_explain_prompt']      = 'Can you explain the most important concept in this course so far?';

// Reset / home button.
$string['chat:reset']                     = 'Start over';

// Starter admin settings.
$string['starters:admin_title']     = 'Conversation Starter Settings';
$string['starters:admin_desc']      = 'Configure the conversation starter chips shown to students when they open the assistant chat. Drag to reorder, toggle to enable/disable, or add custom starters with your own AI prompts.';
$string['starters:add_new']         = 'Add new starter';
$string['starters:save']            = 'Save changes';
$string['starters:saved']           = 'Starter configuration saved.';
$string['starters:reset_defaults']  = 'Reset to defaults';
$string['starters:reset_confirm']   = 'Reset all starters to built-in defaults? Custom starters will be deleted.';
$string['starters:reset_done']      = 'Starters reset to defaults.';
$string['starters:back_settings']   = 'Back to settings';
$string['starters:course_section']  = 'Conversation starters';
$string['starters:course_desc']     = 'Enable or disable individual starters for this course.';

// Built-in starter chip labels and help text (the title= tooltip on each chip).
// These were literal English in starter_manager::get_defaults() until v7.5.0,
// so a learner on a Spanish site read Spanish everywhere except the chips.
$string['starters:builtin_help_page']              = 'Explain This Page';
$string['starters:builtin_help_page_desc']         = 'Explains key concepts from the current lesson page';
$string['starters:builtin_quiz']                   = 'Quiz Me';
$string['starters:builtin_quiz_desc']              = 'Generates a practice quiz on the current material';
$string['starters:builtin_study_plan']             = 'Study Plan';
$string['starters:builtin_study_plan_desc']        = 'Creates a focused study session plan';
$string['starters:builtin_ai_project_coach']       = 'AI Project Coach';
$string['starters:builtin_ai_project_coach_desc']  = 'Guided coaching for course projects and assignments';
$string['starters:builtin_focus_next']             = 'What should I focus on?';
$string['starters:builtin_focus_next_desc']        = 'Personalized next-step suggestions based on your objective progress';
$string['starters:builtin_ell_practice']           = 'Conversation Practice';
$string['starters:builtin_ell_practice_desc']      = 'Spoken conversation practice with the assistant';
$string['starters:builtin_ell_pronunciation']      = 'Pronunciation Practice';
$string['starters:builtin_ell_pronunciation_desc'] = 'Sound-by-sound feedback on how you pronounce words';

// Topic picker (used by conversation starters).
$string['chat:topic_picker_title']        = 'What would you like to focus on?';
$string['chat:topic_picker_title_help']   = 'What would you like help with?';
$string['chat:topic_picker_title_explain'] = 'What would you like me to explain?';
$string['chat:topic_picker_title_study']  = 'What area would you like to focus on?';
$string['chat:topic_start']               = 'Continue';

$string['chat:fullscreen']              = 'Full screen';
$string['chat:exitfullscreen']          = 'Exit full screen';

// Globe language picker in header.
$string['chat:language']                = 'Change language';
$string['chat:settings_panel']          = 'Settings';
$string['chat:settings_language']       = 'Language';
$string['chat:settings_avatar']         = 'Avatar';
$string['chat:settings_voice']          = 'Voice';
$string['chat:settings_voice_admin']    = 'Voice settings are managed in the site admin panel.';

// Voice mode (OpenAI Realtime).
$string['chat:voice_mode']              = 'Voice mode';
$string['chat:voice_title']             = 'Talk with the assistant';
$string['chat:voice_copy']              = 'Have a natural voice conversation with your learning assistant.';
$string['chat:voice_ready']             = 'Ready to start';
$string['chat:voice_start']             = 'Start conversation';
$string['chat:voice_end']               = 'End voice session';
$string['chat:voice_connecting']        = 'Connecting...';
$string['chat:voice_listening']         = 'Listening...';
$string['chat:voice_speaking']          = 'Speaking...';
$string['chat:voice_idle']              = 'Ready';
$string['chat:voice_error']             = 'Voice connection failed. Please check your settings.';
$string['chat:quiz_locked']             = 'The assistant is paused during quizzes to support academic integrity. Good luck!';
$string['quizlock:blocked'] = 'The [[tutorshort]] assistant is unavailable while you have a quiz in progress. Submit or close your attempt and it will be available again.';
$string['quizlock:heading'] = 'Quiz mode';
$string['quizlock:enabled'] = 'Lock the assistant during Moodle quizzes';
$string['quizlock:enabled_desc'] = 'Blocks the assistant -- chat, voice, flashcards, practice quizzes -- while a learner has a quiz attempt in progress, in the course holding that quiz or site-wide depending on the scope setting below. Checked on the server, so opening a second tab does not get around it. A teacher can exempt one quiz by setting its assistance level to Full help.';
$string['quizlock:scope'] = 'How far the lock reaches';
$string['quizlock:scope_desc'] = 'Whether an attempt in progress blocks [[tutorshort]] only in the course holding the quiz, or everywhere. <strong>This course only</strong> is the default and is almost always what you want. Site-wide was the behaviour up to v7.2.4 and had a failure mode worth knowing about: an abandoned attempt stays in progress forever, so a single forgotten quiz somewhere in a learner\'s history disabled the assistant in every course they took, with nothing on screen to explain why. Site-wide buys very little against a determined learner, who has a second browser, and the assistant\'s course material and retrieval are course-scoped in any case.';
$string['quizlock:scope_course'] = 'This course only (recommended)';
$string['quizlock:scope_site'] = 'Every course';
$string['quizlock:window'] = 'Attempt freshness window (minutes)';
$string['quizlock:window_desc'] = 'How long an attempt on a quiz with no time limit still counts as in progress. Quizzes with their own time limit use that instead. Abandoned attempts stay in progress indefinitely, so without this bound one would lock a learner out for good. Default 180.';

// Bottom navigation modes.
$string['chat:mode_nav']                = 'Mode navigation';
$string['chat:mode_chat']               = 'Chat';
$string['chat:mode_voice']              = 'Voice';
$string['chat:mode_history']            = 'Notes';

// History panel.
$string['chat:history_title']           = 'Notes and Conversation History';
$string['chat:history_subtitle']        = 'Your recent messages in this course.';
$string['chat:history_empty']           = 'No conversations yet.';
$string['chat:history_refresh']         = 'Refresh';
$string['chat:history_saved_subtitle']  = 'Saved responses stay on this device for this course.';
$string['chat:history_saved_empty']     = 'Save an AI response to see it here.';
$string['chat:history_views_label']     = 'History views';
$string['chat:history_view_saved']      = 'Saved';
$string['chat:history_view_recent']     = 'History';

// Debug panel.
$string['chat:debug_context']           = 'Context Debug';
$string['chat:debug_context_toggle']    = 'Toggle context debug inspector';
$string['chat:debug_context_copy']      = 'Copy';
$string['chat:debug_context_browser']   = 'Browser Snapshot';
$string['chat:debug_context_request']   = 'Last SSE Request';
$string['chat:debug_context_prompt']    = 'Server Response';
$string['chat:debug_refresh']           = 'Refresh';
$string['chat:debug_copy_all']          = 'Copy all';
$string['chat:debug_close']             = 'Close';

// Language suggestion banner.
$string['chat:language_switch']         = 'Switch language';
$string['chat:language_dismiss']        = 'Dismiss language suggestion';

// Composer LLM picker (admin/debug).
$string['chat:llm_label']               = 'LLM';
$string['chat:llm_provider_select']     = 'Select LLM provider';
$string['chat:llm_model_label']         = 'Model';
$string['chat:llm_model_select']        = 'Select LLM model';

// Footer links.
$string['chat:footer_usertesting']      = 'Usability Testing';
$string['chat:footer_feedback']         = 'Send feedback';

// Voice panel title (uses {$a} for assistant display name).
$string['chat:voice_panel_title']       = 'Talk with {$a}';

// Quiz hide settings.
$string['settings:quiz_hide_heading'] = 'Quiz Page Visibility';
$string['settings:quiz_hide_heading_desc'] = 'Control whether the assistant widget appears on Moodle quiz pages. This is stricter than the built-in summative quiz lock, which only disables chat during graded quizzes. These settings completely hide the widget on all quiz pages.';
$string['settings:hide_on_quiz_for_students'] = 'Hide assistant on quiz pages for students';
$string['settings:hide_on_quiz_for_students_desc'] = 'Completely hide the assistant widget on all quiz pages (view, attempt, review) for students.';
$string['settings:hide_on_quiz_for_staff'] = 'Hide assistant on quiz pages for staff';
$string['settings:hide_on_quiz_for_staff_desc'] = 'Completely hide the assistant widget on all quiz pages for teachers and administrators.';

// Wellbeing & Safety settings.
$string['settings:wellbeing_heading']      = 'Wellbeing & Safety';
$string['settings:wellbeing_heading_desc'] = 'When enabled, the assistant detects expressions of distress or crisis and responds with empathy and globally-applicable support resources (findahelpline.com, Crisis Text Line, Befrienders Worldwide). The assistant is NOT a counselor — it acknowledges feelings, directs students to human support, and never attempts diagnosis or therapy.';
$string['settings:wellbeing_enabled']      = 'Enable Wellbeing Support';
$string['settings:wellbeing_enabled_desc'] = 'When enabled, the assistant will detect signs of emotional distress and provide empathetic responses with links to global crisis resources. Disable this if your institution provides its own crisis response and does not want the assistant to surface external resources.';

// Voice mode settings.
$string['settings:realtime_heading']      = 'Voice Mode (OpenAI Realtime)';
$string['settings:realtime_enabled']      = 'Enable Voice Mode';
$string['settings:realtime_enabled_desc'] = 'Allows students to have real-time voice conversations with the assistant. Requires an OpenAI API key.';
$string['settings:realtime_apikey']       = 'OpenAI API Key (Voice & TTS)';
$string['settings:realtime_apikey_desc']  = 'Used for Voice Mode and the TTS speak button on messages. Leave blank to fall back to the main API key when provider is set to OpenAI. Adding an OpenAI key here also turns on the speak button, the Conversation Practice chip (for courses that enable it) and the speech-to-text fallback. They stay on if Voice Mode is later switched off.';
$string['settings:realtime_key_from']      = 'Voice and TTS key source';
$string['settings:realtime_key_from_desc'] = 'Use the OpenAI key from "Providers and keys" instead of pasting it again. Choosing the row here is what turns on the speak button, the Conversation Practice chip (for courses that enable it) and the speech-to-text fallback from that key. They stay on if Voice Mode is later switched off. Adding an OpenAI row for failover alone never does, and a row with its own base URL is ignored.';
$string['settings:realtime_voice']        = 'Assistant Voice';
$string['settings:realtime_voice_desc']   = 'Voice used for both Voice Mode and the TTS speak button (OpenAI voices: Shimmer, Alloy, Echo, Fable, Onyx, Nova).';

// Mobile app.
$string['mobile_welcome']       = 'Hi, {$a}!';
$string['mobile_welcome_sub']   = 'I\'m your learning assistant. How can I help you today?';
$string['mobile_placeholder']   = 'Ask a question...';
$string['mobile_clear']         = 'Clear history';
$string['mobile_disabled']      = 'The assistant is not available for this course.';
$string['mobile_chip_concepts'] = 'Key Concepts';
$string['mobile_chip_studyplan'] = 'Study Plan';
$string['mobile_chip_quiz']     = 'Quiz Me';

// Rate limiting and error strings.
$string['error_rate_limit_ip'] = 'Too many requests from your IP address. Please wait a moment.';
$string['error_no_tts_key'] = 'Text-to-speech is not available right now. Please tell your site administrator.';

// Reminder validation errors.
$string['error_reminders_email_disabled'] = 'Email reminders are not enabled.';
$string['error_reminders_whatsapp_disabled'] = 'WhatsApp reminders are not enabled.';
$string['error_reminders_whatsapp_country_blocked'] = 'WhatsApp reminders are not available in your country.';

// Testing Environment admin page and TOC quick links (v3.9.4+).
$string["demo:title"] = "Testing Environment";
$string["demo:heading"] = "Testing Environment";
$string["demo:intro"] = "This page creates a testing course that is <strong>hidden from students</strong> (visible=0) and seeds it with fake students, AI conversations, ratings, and feedback. Useful for previewing the Analytics Dashboard or validating plugin changes without affecting any real enrolled student.";
$string["demo:step1"] = "Step 1: testing course";
$string["demo:step2"] = "Step 2: seed fake students and AI chats";
$string["demo:course_exists"] = "Testing course exists: <strong>{\$a->fullname}</strong> (shortname <code>{\$a->shortname}</code>, id {\$a->id})";
$string["demo:badge_hidden"] = "hidden";
$string["demo:badge_visible"] = "visible to students";
$string["demo:no_course"] = "No testing course found. Click below to create one.";
$string["demo:create_btn"] = "Create hidden testing course";
$string["demo:open_course"] = "Open course &rarr;";
$string["demo:seed_intro"] = "Creates demo_student_001, demo_student_002, ... enrols them in the testing course, and inserts synthetic conversations, messages, ratings, and feedback. Run again to add more data, or tick \"clear first\" to start over.";
$string["demo:users_label"] = "Users";
$string["demo:weeks_label"] = "Weeks";
$string["demo:clear_label"] = "Clear existing demo_* users first";
$string["demo:seed_btn"] = "Seed students and chats";
$string["demo:view_analytics"] = "View Analytics for this course &rarr;";
$string["demo:footer"] = "Data created here lives in the standard Moodle user / enrolment tables and the plugin's own conversation tables. The fake users all have usernames starting with <code>demo_student_</code> so they are easy to filter or remove. To remove them, run the seed step again with \"Clear existing demo_* users first\" checked.";
$string["demo:course_fullname"] = "AI Course Assistant Testing Course (hidden)";
$string["demo:notify_created"] = "Testing course ready: {\$a->fullname} (id {\$a->id}).";
$string["demo:notify_create_fail"] = "Failed to create course: {\$a}";
$string["demo:notify_seeded"] = "Seeded: {\$a->users} users, {\$a->conversations} conversations, {\$a->messages} messages, {\$a->ratings} ratings, {\$a->feedback} feedback entries.";
$string["demo:notify_seed_fail"] = "Failed to seed data: {\$a}";
$string["toc:analytics"] = "Analytics Dashboard &rarr;";
$string["toc:tokenanalytics"] = "Token Cost &amp; Analytics &rarr;";
$string["toc:testing"] = "Testing Environment &rarr;";
$string["toc:back_to_course"] = "&larr; Back to {\$a}";

// RAG content extractors (v3.9.6).
$string['rag:pdftotext_missing'] = 'pdftotext binary not found; PDF extraction disabled.';
$string['rag:pdftotext_available'] = 'pdftotext binary detected at {$a}.';
$string['rag:docx_unavailable'] = 'PHP ZipArchive extension not available; DOCX extraction disabled.';
$string['rag:h5p_unavailable'] = 'H5P content could not be read; skipping.';
$string['rag:scorm_too_large'] = 'SCORM package exceeds the configured size limit ({$a} MB); skipping.';
$string['rag:scorm_unzip_failed'] = 'SCORM package could not be unzipped; skipping.';
$string['rag:transcript_fetch_failed'] = 'Could not fetch transcript from {$a}.';
$string['rag:transcript_cf_challenge'] = 'Transcript URL blocked by Cloudflare challenge: {$a}.';
$string['rag:embed_detected'] = 'Detected embedded media: {$a}';
$string['rag:embed_transcript_attached'] = 'Transcript attached for {$a}';

// Mastery tracking — objectives admin page (v3.9.17).
$string['objectives:title']             = 'Learning objectives & mastery';
$string['objectives:toggles_heading']   = 'Mastery tracking';
$string['objectives:toggle_master']     = 'Enable mastery tracking for this course';
$string['objectives:toggle_chip']       = 'Show the Learning Mastery chip to students';
$string['objectives:toggle_chip_help']  = 'Optional. When off, mastery still steers the assistant silently but learners see no indicator.';
$string['objectives:toggled']           = 'Setting updated.';
$string['objectives:detected_heading']  = 'Detected {$a->count} learning objectives from {$a->source}.';
$string['objectives:source_outcomemap'] = 'learning outcomes mapping';
$string['objectives:source_competency'] = 'Moodle competencies';
$string['objectives:source_summary']    = 'course summary';
$string['objectives:source_section']    = 'section or first-page content';
$string['objectives:source_page']       = 'course page';
$string['objectives:source_llm']        = 'AI extraction';
$string['objectives:source_manual']     = 'manual entry';
$string['objectives:source_none']       = 'no automatic source';
$string['objectives:import_detected']   = 'Import these detected objectives';
$string['objectives:import_llm']        = 'Extract objectives with AI';
$string['objectives:llm_empty']         = 'AI extraction did not return any objectives. Try again later or enter them manually.';
$string['objectives:imported']          = 'Imported {$a} objectives.';
$string['objectives:none_detected']     = 'No learning objectives detected automatically. Enter them manually below, or use AI extraction.';
$string['objectives:list_heading']      = 'Current objectives';
$string['objectives:col_code']          = 'Code';
$string['objectives:col_title']         = 'Title';
$string['objectives:col_source']        = 'Source';
$string['objectives:col_actions']       = 'Actions';
$string['objectives:add_heading']       = 'Add an objective';
$string['objectives:add_submit']        = 'Add objective';
$string['objectives:saved']             = 'Objective saved.';
$string['objectives:deleted']           = 'Objective deleted.';
$string['objectives:delete_confirm']    = 'Delete this objective and all attempt history for it?';
$string['objectives:delete_all']        = 'Delete all objectives for this course';
$string['objectives:delete_all_confirm'] = 'Delete every objective and all attempt history for this course? Cannot be undone.';
$string['objectives:deleted_all']       = 'All objectives for this course deleted.';

// Cross-course mastery rebuild (v5.7.0).
$string['objectives:rebuild_links_heading'] = 'Cross-course mastery links';
$string['objectives:rebuild_links_help']    = '[[tutorshort]] links objectives that match across courses (by competency reference or title) so a learner who mastered a topic elsewhere is not re-drilled. Links rebuild automatically every night; use this button to rebuild now after editing objectives.';
$string['objectives:rebuild_links_button']  = 'Rebuild links now';
$string['objectives:rebuild_links_done']    = 'Cross-course mastery links rebuilt: {$a->total} total ({$a->ref} by reference, {$a->exact} exact title, {$a->fuzzy} fuzzy title).';

// Mastery chip (v3.9.17) — shown in the widget when the per-course chip toggle is on.
$string['mastery:chip_aria']            = 'Learning mastery status';
$string['mastery:popover_aria']         = 'Learning mastery details';
$string['mastery:chip_label']           = '{$a->mastered} of {$a->total} mastered';
$string['mastery:status_mastered']      = 'mastered';
$string['mastery:status_learning']      = 'in progress';
$string['mastery:status_not_started']   = 'not started';
$string['mastery:popover_empty']        = 'No learning objectives configured for this course.';

// Progress dashboard tab (v3.9.18).
$string['chat:mode_progress']           = 'Progress';
$string['objectives:toggle_dashboard']  = 'Show the Progress dashboard tab to students';
$string['objectives:toggle_dashboard_help'] = 'Optional. Adds a Progress tab next to Chat / Voice / History inside the widget. The tab shows learners which objectives they have mastered, which are in progress, and which they have not started.';
$string['mastery:dashboard_title']      = 'Your learning progress';
$string['mastery:dashboard_subtitle']   = 'Mastery is measured from your quiz answers and chat practice. Keep going — depth beats coverage.';
$string['mastery:dashboard_refresh']    = 'Refresh';
$string['mastery:section_mastered']     = 'Mastered';
$string['mastery:section_learning']     = 'In progress';
$string['mastery:section_not_started']  = 'Not yet started';
$string['mastery:summary_label']        = '{$a->mastered} of {$a->total} objectives mastered';
$string['mastery:ask_about']            = 'Ask about this';
$string['mastery:celebrate']            = 'You have mastered every objective for this course. Excellent work.';
$string['mastery:ask_template']         = 'Help me practice and deepen my understanding of this objective: {$a}.';

// Instructor & Instructional Designer Dashboard (v3.9.19).
$string['instructor_dashboard:title']            = '{$a} — Course Instructor & Designer Dashboard';
$string['instructor_dashboard:short']            = 'Instructor & Designer Dashboard';
$string['instructor_dashboard:link']             = 'Course Instructor & Designer Dashboard';
// v5.1.7: course-picker landing for per-course pages opened without a courseid.
$string['coursepicker:title']                    = 'Select a course — {$a}';
$string['coursepicker:intro']                    = 'Choose a course from the list below to open this page in that course\'s context. Direct links with a courseid parameter still work as before.';
$string['coursepicker:nocourses']                = 'You do not have access to any courses where this page applies. Contact your site administrator if you believe this is incorrect.';
$string['instructor_dashboard:nav_back_course']  = '← Back to course';
$string['instructor_dashboard:nav_settings']     = 'AI Course Assistant settings';
$string['instructor_dashboard:nav_analytics']    = 'AI Course Assistant analytics';

// v4.5.0: site-wide pedagogy defaults.
$string['settings:pedagogy_defaults_heading']      = 'Pedagogy defaults';
$string['settings:pedagogy_defaults_heading_desc'] = 'Site-wide default state for each pedagogy feature. Flip a feature on here and every course inherits it unless that course has an explicit override on its [[tutorshort]] course settings page (force on / force off). On upgrade to v4.5.0, every per-course "force off" override that was set to the legacy default-off value of <code>0</code> is cleared so the new global defaults take effect cleanly. Default off — upgrades from v4.4.x are a no-op until an admin flips a feature on.';
$string['pedagogy:mastery']                = 'Mastery tracking on by default';
$string['pedagogy:mastery_desc']           = 'When on, every course inherits mastery tracking unless the course has its own override. Mastery requires curated learning objectives — courses without objectives fall back gracefully, no error.';
$string['pedagogy:socratic_mode']          = 'Socratic mode on by default';
$string['pedagogy:socratic_mode_desc']     = 'When on, [[tutorshort]] leads with questions instead of direct answers in every course unless the course has its own override.';
$string['pedagogy:worked_examples']        = 'Worked examples starter on by default';
$string['pedagogy:worked_examples_desc']   = 'When on, the "Show me a worked example" conversation starter appears in every course unless the course has its own override.';
$string['pedagogy:flashcards']             = 'Flashcards on by default';
$string['pedagogy:flashcards_desc']        = 'When on, spaced-repetition flashcards are available in every course unless the course has its own override.';
$string['pedagogy:code_sandbox']           = 'Python code sandbox on by default';
$string['pedagogy:code_sandbox_desc']      = 'When on, the in-browser Python sandbox is available in every course unless the course has its own override.';
$string['pedagogy:essay_feedback']         = 'Essay feedback on by default';
$string['pedagogy:essay_feedback_desc']    = 'When on, AI essay feedback is available in every course unless the course has its own override.';
$string['pedagogy:soapbox']                = 'Soapbox speech feedback on by default';
$string['pedagogy:soapbox_desc']           = 'When on, the Soapbox speech-practice tool is available in every course unless the course has its own override. Leave off and enable it only in the courses that need it (typically speech and communication courses).';
$string['pedagogy:talking_avatar']         = 'Talking avatar on by default';
$string['pedagogy:talking_avatar_desc']    = 'When on, the talking-avatar surface is enabled in every course unless the course has its own override. Requires a configured provider (D-ID, HeyGen, Tavus, or Synthesia Agents) below; otherwise the widget shows a "configure a provider" notice and the avatar does not animate.';
$string['pedagogy:crossmastery']           = 'Cross-course mastery rollup on by default';
$string['pedagogy:crossmastery_desc']      = 'When on, [[tutorshort]] recognizes when a learner has already mastered an objective in another course (matched by competency reference or title) and acknowledges that prior competency instead of re-drilling it. Requires mastery tracking; courses without objectives fall back gracefully. Advisory only — it never changes a learner\'s stored mastery score in any course.';
$string['pedagogy:mastery_starter']        = 'Mastery-aware starter on by default';
$string['pedagogy:mastery_starter_desc']   = 'When on, the "What should I focus on?" conversation starter is personalized to name the learner\'s weakest objective (and any competency already mastered elsewhere). Requires mastery tracking; falls back to the generic starter when there is no mastery data yet.';
$string['pedagogy:program_path']           = 'Forward learning-path awareness on by default';
$string['pedagogy:program_path_desc']      = 'When on, [[tutorshort]] can tell a learner where the current course leads next in their program (degree or certificate) and how today\'s concepts bridge to later courses. Reads the Moodle Programs plugin (Degrees and Learn) and names a specific next course only where the program defines a prerequisite or required order; otherwise it notes the learner\'s position in the path. Advisory only — it never changes enrolment or mastery, and only ever uses the current learner\'s own program allocation. Silently does nothing where no program applies.';
$string['pedagogy:learning_path']          = 'Learning path map and next-course nudge on by default';
$string['pedagogy:learning_path_desc']     = 'When on, [[tutorshort]] adds a visual learning-path panel (a "my path" button in the widget header) showing the learner\'s program as a sequence of courses, each expandable to its objectives and the learner\'s mastery. When the learner has met the bar for the current course (completion or a high share of objectives mastered), [[tutorshort]] also surfaces a gentle "ready for the next course" banner and mentions it in conversation. Advisory only; uses the learner\'s own program allocation; silently does nothing where no program applies.';
$string['settings:learning_path_mastery_threshold']      = 'Learning-path readiness threshold (%)';
$string['settings:learning_path_mastery_threshold_desc'] = 'Percent of a course\'s tracked objectives a learner must master before the learning-path nudge treats them as ready for the next course. Moodle course completion is the other trigger; whichever happens first fires the nudge. Default 80.';
$string['pathpanel_title']                 = 'My learning path';
$string['pathpanel_open']                  = 'My learning path';
$string['pathpanel_empty']                 = 'No program path is available for this course yet.';
$string['path_position']                   = 'Course {$a->index} of {$a->total}';
$string['path_status_done']                = 'Done';
$string['path_status_current']             = 'You are here';
$string['path_status_upcoming']            = 'Upcoming';
$string['path_mastery_mastered']           = 'Mastered';
$string['path_mastery_in_progress']        = 'In progress';
$string['path_mastery_not_started']        = 'Not started';
$string['path_mastery_demonstrated_elsewhere'] = 'Shown in another course';
$string['nudge_ready_title']               = 'Ready to move on';
$string['nudge_ready_body']                = 'Nice work — you\'re ready for {$a}.';
$string['nudge_view_path']                 = 'View my path';
$string['nudge_dismiss']                   = 'Dismiss';
$string['settings:talking_avatar_heading']      = 'Talking avatar';
$string['settings:talking_avatar_heading_desc'] = 'Pick which talking-avatar vendor [[tutorshort]] opens for students when the avatar surface is enabled. [[tutorshort]] ships drivers for D-ID (cheapest WebRTC streaming), HeyGen (LiveKit-backed interactive avatars), Tavus (drop-in iframable Conversational Video Interface), and Synthesia Agents (real-time agent product, configured in the Synthesia dashboard). Per-provider key + persona id appear below; only the chosen provider needs to be filled in. Every outbound call is SSRF-checked.';
$string['settings:talking_avatar_provider']      = 'Talking avatar provider';
$string['settings:talking_avatar_provider_desc'] = 'Pick the vendor whose key + persona id are filled in below. Leave as <em>None</em> until the institution has signed off; the pedagogy default still appears in <em>Pedagogy defaults</em> but the widget shows a configuration notice instead of an avatar.';
$string['settings:talking_avatar_provider_none']      = 'None (avatar disabled)';
$string['settings:talking_avatar_provider_did']       = 'D-ID Streaming Talks';
$string['settings:talking_avatar_provider_heygen']    = 'HeyGen Interactive Avatar';
$string['settings:talking_avatar_provider_tavus']     = 'Tavus Conversational Video';
$string['settings:talking_avatar_provider_synthesia'] = 'Synthesia Agents (real-time)';
$string['settings:talking_avatar_did_api_key']         = 'D-ID API key';
$string['settings:talking_avatar_did_api_key_desc']    = 'Base64-encoded <code>email:api-key</code> string from <a href="https://studio.d-id.com/account-settings" target="_blank" rel="noopener">D-ID Studio → Account → API keys</a>. Sent as <code>Authorization: Basic …</code>.';
$string['settings:talking_avatar_did_persona_id']      = 'D-ID source image URL';
$string['settings:talking_avatar_did_persona_id_desc'] = 'Public HTTPS URL of the still image D-ID animates (or a Studio presenter URL such as <code>https://create-images-results.d-id.com/…</code>). Required for every stream.';
$string['settings:talking_avatar_heygen_api_key']         = 'HeyGen API key';
$string['settings:talking_avatar_heygen_api_key_desc']    = 'API key from <a href="https://app.heygen.com/settings?nav=API" target="_blank" rel="noopener">HeyGen → Settings → API</a>. Sent as <code>X-Api-Key</code>.';
$string['settings:talking_avatar_heygen_persona_id']      = 'HeyGen interactive avatar id';
$string['settings:talking_avatar_heygen_persona_id_desc'] = 'Avatar id from the HeyGen Streaming Avatar dashboard (e.g. <code>Tyler-incasualsuit-20220721</code>).';
$string['settings:talking_avatar_tavus_api_key']         = 'Tavus API key';
$string['settings:talking_avatar_tavus_api_key_desc']    = 'API key from <a href="https://platform.tavus.io/api-keys" target="_blank" rel="noopener">Tavus platform → API keys</a>. Sent as <code>x-api-key</code>.';
$string['settings:talking_avatar_tavus_persona_id']      = 'Tavus replica id';
$string['settings:talking_avatar_tavus_persona_id_desc'] = 'Replica id (the trained likeness) you want [[tutorshort]] to converse as. Combine with a persona id by appending it to the API key field if needed; [[tutorshort]] will pass <code>persona_id</code> through.';
$string['settings:talking_avatar_synthesia_api_key']         = 'Synthesia API key';
$string['settings:talking_avatar_synthesia_api_key_desc']    = 'API key from <a href="https://app.synthesia.io/#/account/api" target="_blank" rel="noopener">Synthesia → Account → API</a>. Sent as <code>Authorization</code> header (Synthesia accepts the raw key).';
$string['settings:talking_avatar_synthesia_persona_id']      = 'Synthesia agent id';
$string['settings:talking_avatar_synthesia_persona_id_desc'] = 'Agent id created in the Synthesia Agents dashboard. Knowledge, persona, and allowed origins are configured agent-side; [[tutorshort]] only opens a session against this id.';
$string['talking_avatar:disabled']        = 'Talking avatar is not enabled for this course.';
$string['talking_avatar:unconfigured']    = 'Talking avatar is enabled but no provider has been configured. An administrator must pick a provider and supply credentials in plugin settings.';
$string['talking_avatar:session_failed']  = 'The talking-avatar provider declined the session request. Check the provider configuration or try again in a moment.';
$string['talking_avatar:viewer_title']    = '[[tutorshort]] talking avatar';
$string['talking_avatar:bundle_required'] = 'The talking-avatar viewer requires the [[tutorshort]] CDN bundle to be configured. Ask an administrator to set the CDN bundle URL in plugin settings.';
$string['talking_avatar:open']            = 'Open avatar';
$string['talking_avatar:close']           = 'Close avatar';
// v4.11.0: prompt slimming + debug.
$string['settings:prompt_debug_enabled']      = 'Log assembled system prompt to file';
$string['settings:prompt_debug_enabled_desc'] = 'When on, every chat-turn writes the full assembled system prompt and per-section character counts to <code>moodledata/temp/sola_prompt_debug.log</code> (rolling at ~1MB). Default off. Use to measure prompt size empirically and audit which sections contribute the most tokens. The log contains the system prompt only (no learner input or PII).';
$string['settings:socratic_verbose']      = 'Verbose Socratic mode prompt';
$string['settings:socratic_verbose_desc'] = 'When on, Socratic-mode courses receive the full ~600-token do/don\'t directive originally added in v3.9.30. When off (default), they receive a single-line directive that modern hosted models follow reliably and saves ~600 tokens per turn. Turn this on if a course is running on a weaker self-hosted model that needs the explicit scaffolding.';
// v4.12.0: structured prompt budget + verbosity.
$string['settings:prompt_budget_no_window'] = 'The budget mode above is set to derive from the model, but there is nothing to derive from: the chat model is not set and no backend context window has been configured, so the derivation falls back to the fixed character budget below. Set the chat model, or set the backend context window by hand, then re-run the backend self-test and confirm the context-window check passes. Until then the budget is whatever the number below says, whatever the mode claims.';
$string['settings:prompt_budget_mode'] = 'System prompt budget mode';
$string['settings:prompt_budget_mode_desc'] = 'How the system prompt character budget is decided. <strong>Derive from the model</strong> works out how much room the configured model actually offers — its context window, less the reserved reply and the conversation history — and uses that, capped so a very large window does not license a very large prompt. It applies only while the character budget below is left at its default of 36,000: change that number and it wins instead, in both directions, because a figure an administrator typed is a decision rather than a guess. <strong>Fixed</strong> always uses the number below. A self-hosted backend should set the backend context window, which takes precedence over everything here.';
$string['settings:prompt_budget_mode_auto'] = 'Derive from the model (recommended)';
$string['settings:prompt_budget_mode_fixed'] = 'Fixed character budget';
$string['settings:prompt_budget_chars']      = 'System prompt character budget';
$string['settings:prompt_truncated_warning'] = '[[tutorshort]] has had to cut retrieved course content out of the prompt to fit the character budget, most recently on {$a}. The model is answering with less course material than the retriever selected. Raise the system prompt character budget below, or reduce how much is retrieved.';
$string['settings:prompt_truncated_warning_auto'] = '[[tutorshort]] had to cut retrieved course content out of the prompt on {$a->cut} of {$a->samples} chat turns in the last 7 days ({$a->pct}%), most recently on {$a->when}. The system prompt character budget is on Derive from the model and left at its default, so the model\'s context window decides it, not the number below. Do not type a number in the box below: any other number becomes a fixed limit and replaces the window, which can make the cuts worse. To reduce them, retrieve less per question, or set the mode to Fixed and choose a larger number on purpose.';
$string['settings:prompt_budget_chars_desc'] = 'Maximum total size of the assembled system prompt before the user message, in characters. The structured prompt builder organizes sections by category (identity, course context, learner state, behavior, markers, safety) and drops or truncates the lowest-priority sections when the budget is exceeded. Safety guidance is always preserved in full. Default 36,000 characters (~9,000 tokens) as of v7.2.3. The v7.2.1 default of 24,000 was measured against a stock prompt at the default retrieval depth and left only about 200 characters of margin, so on real turns retrieved course content was being truncated. If this page warns that content was recently truncated, raise this value. Lower values reduce per-turn cost; higher values allow more course content to land in-prompt. Note how this interacts with the budget mode above: while the mode is <strong>Derive from the model</strong>, changing this number away from the 36,000 default makes it authoritative and the model\'s window is ignored, in both directions. Leaving it at 36,000 means the window decides.';
$string['settings:backend_context_tokens']      = 'Backend context window (tokens)';
$string['settings:backend_context_tokens_desc'] = 'The maximum context length (max_model_len) of your AI backend, in tokens. Set to 0 for hosted models with a large window (no clamping). When set above 0 (for example 8192 on a self-hosted vLLM backend), [[tutorshort]] shrinks the system-prompt character budget above so the prompt plus reserved output and conversation history fit the window, even in token-dense languages. See the Deployment Sizing wiki page for how this maps to concurrent users.';
$string['settings:backend_retry_attempts']      = 'Backend retry attempts';
$string['settings:backend_retry_attempts_desc'] = 'How many times to retry a transient backend error (HTTP 429 or 503) before showing the student an error. Retries only happen before any response text has streamed, so output is never duplicated. Aimed at small self-hosted backends that reject requests under load. Set to 0 to disable. Default 2.';
$string['settings:backend_retry_max_wait']      = 'Backend retry maximum wait (seconds)';
$string['settings:backend_retry_max_wait_desc'] = 'Upper bound, in seconds, on how long to honor a Retry-After header from the backend before retrying. When the backend sends no Retry-After, [[tutorshort]] uses a short exponential backoff instead. Default 5.';
$string['settings:int_range'] = 'Enter a whole number from {$a->min} to {$a->max}.';
$string['prompt:truncation_hint'] = 'NOTE: The full course content could not be searched this turn because of length limits. If the student asks about something you cannot find in the provided content, say that you could not search the entire course and suggest they open the specific page or activity where the topic is covered, rather than stating it is absent from the course.';
$string['selftest:title']  = 'Backend self-test';
$string['selftest:intro']  = 'Run a live check of your configured AI backend: a tiny chat round-trip, automatic detection of the context window (max_model_len) and a comparison against your Backend context window setting, the system-prompt budget floor, and (when RAG is on) an embedding round-trip. Network calls run only when you press Run.';
$string['selftest:run']    = 'Run backend self-test';
$string['selftest:storage_title'] = 'Soapbox object storage';
$string['selftest:storage_intro']  = 'Round-trips a small test object through the configured bucket: upload, size check, download with a byte comparison, delete, then a re-check that it is gone. Each step is reported separately, because which one fails is the diagnosis. This performs real writes and deletes under a __selftest/ folder inside the configured recording prefix, so it exercises the same path as a learner recording.';
$string['selftest:storage_run']   = 'Run storage test';
$string['selftest:check']  = 'Check';
$string['selftest:status'] = 'Status';
$string['selftest:detail'] = 'Detail';
$string['selftest:link']   = 'Backend self-test page';
$string['selftest:link_desc'] = 'Open the <a href="{$a}">Backend self-test</a> page to verify your AI backend works and is sized correctly. Useful right after configuring a self-hosted backend.';
$string['profile:title']   = 'Deployment presets';
$string['profile:intro']   = 'Apply a recommended bundle of settings for your deployment type. The values are written into the normal plugin settings and remain individually editable afterward. Applying a preset overwrites the listed settings.';
$string['profile:current'] = 'Last applied preset: {$a}';
$string['profile:setting'] = 'Setting';
$string['profile:value']   = 'Value';
$string['profile:self_hosted_small'] = 'Self-hosted small-context (single GPU, e.g. A30 24GB / vLLM at 8K)';
$string['profile:hosted_large']      = 'Hosted large-context (default)';
$string['profile:apply_self_hosted_small'] = 'Apply self-hosted small-context preset';
$string['profile:apply_hosted_large']      = 'Apply hosted large-context defaults';
$string['profile:applied'] = 'Applied the {$a} preset. The values are now in your plugin settings.';
$string['profile:unknown'] = 'Unknown deployment preset.';
$string['profile:link']    = 'Deployment presets page';
$string['profile:link_desc'] = 'Open the <a href="{$a}">Deployment presets</a> page to apply a recommended bundle of settings for a hosted or self-hosted backend.';
// v5.1.0: per-section cap on the current_page_content body.
$string['settings:current_page_content_maxchars']      = 'Current page content cap (characters)';
$string['settings:current_page_content_maxchars_desc'] = 'Maximum number of characters of the current page\'s text injected into the system prompt as the "Current Page Content" section, when RAG is off. Default 8,000 grounds page-specific questions well while leaving budget for structure and instructions. (With RAG enabled the page is instead grounded by its own most-relevant chunks, current-page biased, so this cap does not apply.) A very long page is head-truncated to this many characters, so the tail of an extremely long page may not be quoted; enabling RAG avoids that. Cost-conscious sites can clamp lower (e.g. 3,000-4,000). Clamped to the range 500-8,000. Independent of <code>prompt_budget_chars</code>: this caps just the page section; the budget caps the whole prompt.';

// v5.6.0: prompt section proportions (admin-tunable weights + automatic context-aware boost).
$string['settings:prompt_proportions_heading']      = 'Prompt section proportions (v5.6.0)';
$string['settings:prompt_proportions_heading_desc'] = 'Allocate the system prompt budget across four buckets: safety + identity, course structure, course content, and current page. Weights are percentages summing to 100. Empirically tuned defaults (10 / 10 / 40 / 40) come from the v5.6.0 weight-tuning benchmark; leaving the textarea blank uses those defaults. The automatic boost adjusts allocation per turn depending on whether a specific page is in scope.';
$string['settings:prompt_section_weights']      = 'Base section weights (JSON)';
$string['settings:prompt_section_weights_desc'] = 'Optional JSON object mapping each bucket to a percentage. Leave blank to use the benchmarked defaults (10 / 10 / 40 / 40). Example: <code>{"safety_identity": 10, "course_structure": 10, "course_content": 40, "current_page": 40}</code>. Weights must sum to 100 (±5%). <code>safety_identity</code> has a floor of 10% so jailbreak resistance and output-format markers always land in full. <code>current_page + course_content</code> must be at least 40% so the model has substantive material to ground in. Out-of-range values fall back silently to the benchmarked defaults; admins should validate by checking the prompt-debug log after saving.';
$string['settings:prompt_context_boost_mode']      = 'Context boost mode';
$string['settings:prompt_context_boost_mode_desc'] = 'Automatic adjustment that shifts weight toward the current-page section when a specific page is in scope, and toward course content when no page is selected. <strong>page_focus</strong> (default) shifts about 15 weight points. <strong>aggressive</strong> shifts 25 points and is best when learners consistently ask page-specific questions. <strong>off</strong> disables the boost; admin-set base weights apply on every turn regardless of page context.';
$string['settings:prompt_context_boost_off']         = 'Off (use base weights on every turn)';
$string['settings:prompt_context_boost_page_focus']  = 'Page focus (default, ~15 points shift)';
$string['settings:prompt_context_boost_aggressive']  = 'Aggressive (~25 points shift)';
$string['settings:prompt_section_weights_coach']      = 'Coach-mode override (JSON, optional)';
$string['settings:prompt_section_weights_coach_desc'] = 'Optional JSON object overriding the base section weights specifically during graded-quiz coach mode (when <code>quizmode=coach</code>). Useful for forcing a heavier <code>current_page</code> allocation during quizzes without affecting normal chat. Leave blank to inherit the base weights. Same validation rules as the base setting.';
$string['settings:prompt_verbosity']      = 'Prompt verbosity';
$string['settings:prompt_verbosity_desc'] = 'Default verbosity for instruction blocks (Socratic mode, external resources). Concise (default) is what modern hosted models follow reliably; standard adds explicit scaffolding for mid-tier models; verbose keeps the heavyweight v3.9.30-era guidance for weaker self-hosted models. Per-course override available via <code>prompt_verbosity_course_&lt;id&gt;</code>.';
$string['settings:prompt_verbosity_concise']  = 'Concise (recommended for hosted models)';
$string['settings:prompt_verbosity_standard'] = 'Standard';
$string['settings:prompt_verbosity_verbose']  = 'Verbose (for weaker self-hosted models)';
// v5.0.0 patch 3: prompt metrics + budget recommendation.
$string['settings:prompt_metrics_enabled']      = 'Capture per-section prompt metrics';
$string['settings:prompt_metrics_enabled_desc'] = 'When on (default), every chat turn writes one JSON line per assembled prompt to <code>moodledata/sola_prompt_metrics/YYYY-MM-DD.log</code> with per-category char counts. Last 7 days kept. The metrics admin page aggregates these for the budget recommendation. No PII is recorded — only section sizes. Turn off if your institution prefers no metrics file at all.';
$string['prompt_metrics:title']                  = 'Prompt metrics + budget recommendation';
$string['prompt_metrics:subtitle']               = 'Per-section prompt sizes captured over the last 7 days. Used to recommend a value for the System prompt character budget setting.';
$string['prompt_metrics:no_data']                = 'No prompt metrics recorded yet. Send a few chat turns from a learner account, then refresh this page. (If the metrics capture flag is off in plugin settings, no data will accumulate.)';
$string['prompt_metrics:headline']               = 'Headline';
$string['prompt_metrics:samples']                = 'Samples (chat turns over last 7 days)';
$string['prompt_metrics:avg_total']              = 'Average total prompt size';
$string['prompt_metrics:max_total']              = 'Maximum prompt size observed';
$string['prompt_metrics:avg_budget']             = 'Budget at time of capture';
$string['prompt_metrics:pct_truncated']          = 'Turns where any section was truncated';
$string['prompt_metrics:pct_dropped']            = 'Turns where any section was dropped';
$string['prompt_metrics:last_seen']              = 'Most recent sample';
$string['prompt_metrics:by_category']            = 'Average chars per category';
$string['prompt_metrics:category']               = 'Category';
$string['prompt_metrics:avg_chars']              = 'Avg chars';
$string['prompt_metrics:recommendation']         = 'Budget recommendation';
$string['prompt_metrics:rec_insufficient_data']  = 'Need at least 30 chat turns of data to make a confident recommendation. Keep collecting samples and check back.';
$string['prompt_metrics:rec_optimal']            = 'Current budget looks well-tuned for the observed traffic. No change recommended.';
$string['prompt_metrics:current_budget']         = 'Current budget';
$string['prompt_metrics:recommended']            = 'Recommended budget';
$string['prompt_metrics:apply']                  = 'Apply recommendation';
$string['prompt_metrics:applied']                = 'Applied: budget changed from {$a->old} to {$a->new}. {$a->reason}';
$string['prompt_metrics:noop']                   = 'No change applied: {$a}';
// v5.0.0 patch 10: prompt debug log viewer.
$string['prompt_debug_view:title']            = 'Prompt debug log viewer';
$string['prompt_debug_view:subtitle']         = 'Per-turn assembled system prompt + per-section breakdown + conversation history + current user message + attachment metadata, exactly as the model received them. Use this to verify whether a section like Current Page Content actually landed in the prompt and to debug answer-quality issues without SSHing into the server.';
$string['prompt_debug_view:disabled']         = 'Prompt debug logging is currently OFF. No new entries will be written until it is enabled.';
$string['prompt_debug_view:enable_link']      = 'Open plugin settings to enable "Log assembled system prompt to file".';
$string['prompt_debug_view:no_log_yet']       = 'No log file yet. Send at least one chat turn after enabling the debug log; the file is created on first write.';
$string['prompt_debug_view:empty']            = 'Log file exists but is empty. Send a chat turn and refresh.';
$string['prompt_debug_view:file_status']      = 'Log file size';
$string['prompt_debug_view:showing']          = 'Showing most recent entries (newest first), limit';
$string['prompt_debug_view:total']            = 'Total prompt';
$string['prompt_debug_view:budget']           = 'Budget at capture';
$string['prompt_debug_view:sections']         = 'Sections (by category)';
$string['prompt_debug_view:retrieved_chunks'] = 'Retrieved chunks (RAG selection)';
$string['prompt_debug_view:retrieved_chunks_hint'] = 'The passages the retriever selected for this question, in rank order with their relevance score and source (cmid). Use this to verify the model received the best matching course content.';
$string['prompt_debug_view:assembled_prompt'] = 'Assembled system prompt';
$string['prompt_debug_view:history']          = 'Conversation history sent to the model';
$string['prompt_debug_view:current_message']  = 'Current user message';
$string['prompt_debug_view:attachment']       = 'Attachment metadata';
$string['prompt_debug_view:show_more']        = 'Show more entries';
// v4.10.0: avatar session cost tracking.
$string['settings:avatar_rate_card_overrides']      = 'Avatar rate card overrides (JSON)';
$string['settings:avatar_rate_card_overrides_desc'] = 'JSON object keyed by avatar provider with a single per-minute USD rate. Replaces the bundled rate for that provider. Example: <pre>{ "did": 0.18, "heygen": 0.40, "tavus": 0.25 }</pre> Empty = use the v4.10.0 bundled defaults: D-ID $0.30/min, HeyGen $0.50/min, Tavus $0.30/min, Synthesia $0.40/min. Set this to your contracted rate so the analytics dashboard reflects the institution\'s actual cost.';
$string['settings:talking_avatar_did_webhook_secret']         = 'D-ID webhook signing secret';
$string['settings:talking_avatar_did_webhook_secret_desc']    = 'Optional. When set, D-ID can POST session-end events to <code>{wwwroot}/local/ai_course_assistant/talking_avatar_webhook.php?provider=did</code> signed with this secret as <code>X-DID-Signature</code> (hex HMAC-SHA256). Webhook rows take precedence over the frontend heartbeat. Empty = handler off, the heartbeat + hourly sweeper handle session-end exclusively.';
$string['settings:talking_avatar_heygen_webhook_secret']      = 'HeyGen webhook signing secret';
$string['settings:talking_avatar_heygen_webhook_secret_desc'] = 'Optional. When set, HeyGen can POST session-end events signed with this secret as <code>X-HeyGen-Signature</code> (hex HMAC-SHA256). Empty = handler off.';
$string['settings:talking_avatar_tavus_webhook_secret']       = 'Tavus webhook signing secret';
$string['settings:talking_avatar_tavus_webhook_secret_desc']  = 'Optional. When set, Tavus can POST conversation-end events signed with this secret as <code>X-Tavus-Signature</code> (hex HMAC-SHA256). Empty = handler off.';
$string['settings:talking_avatar_synthesia_webhook_secret']   = 'Synthesia webhook signing secret';
$string['settings:talking_avatar_synthesia_webhook_secret_desc'] = 'Optional. When set, Synthesia can POST agent session-end events signed with this secret as <code>X-Synthesia-Signature</code> (hex HMAC-SHA256). Empty = handler off.';
$string['analytics:avatar_cost_heading']     = 'Talking-avatar usage';
$string['analytics:avatar_cost_provider']    = 'Provider';
$string['analytics:avatar_cost_sessions']    = 'Sessions';
$string['analytics:avatar_cost_minutes']     = 'Minutes';
$string['analytics:avatar_cost_rate']        = 'Per-minute rate';
$string['analytics:avatar_cost_total']       = 'Estimated total';
$string['analytics:avatar_cost_empty']       = 'No talking-avatar sessions in the selected period.';
$string['task:sweep_avatar_sessions']        = 'Close stale talking-avatar sessions';
$string['pedagogy:per_course_inherit']     = 'Inherit site default ({$a})';
$string['pedagogy:per_course_force_on']    = 'Force on for this course';
$string['pedagogy:per_course_force_off']   = 'Force off for this course';
$string['pedagogy:on']                     = 'on';
$string['pedagogy:off']                    = 'off';

// v4.6.0: vendor DPA gating + override editors.
$string['settings:vendor_data_heading']      = 'Vendor & cost data';
$string['settings:vendor_data_heading_desc'] = 'Controls for the optional Vendor DPA admin page and the override editors that let admins keep the bundled vendor table and LLM rate card current without a code edit. Both override editors are JSON; an empty value falls back to the hardcoded defaults shipped with the plugin.';
$string['settings:vendor_dpa_admin_page_enabled']      = 'Show Vendor DPA admin page';
$string['settings:vendor_dpa_admin_page_enabled_desc'] = 'When on, "Vendor DPA Status" appears under Site administration → Plugins → Local plugins → AI Course Assistant. The page renders the vendor table merged with the override below. Default off — most admins do not need this surface.';
$string['settings:vendor_dpa_overrides']      = 'Vendor DPA overrides (JSON)';
$string['settings:vendor_dpa_overrides_desc'] = 'JSON object keyed by vendor id. Each value is an object whose fields override the hardcoded vendor row. Fields you do not specify fall through to the default. Example: <pre>{ "openai": { "dpa_status": "renegotiating" }, "newvendor": { "label": "New Vendor", "training_opt_out": "contractual", "dpa_status": "signed", "retention": "30 days", "dpa_link": "", "tier_ok": 2 } }</pre> A new vendor key in the override is added to the table; edits apply per field. Malformed JSON is ignored at runtime — fix the parse error here when the saved value does not appear in the Vendor DPA page.';
$string['settings:rate_card_overrides']      = 'LLM rate card overrides (JSON)';
$string['settings:rate_card_overrides_desc'] = 'JSON object keyed by model name prefix. Each value is <code>{"input": float, "output": float}</code> in USD per 1,000,000 tokens. Replaces the bundled rate card entry for that prefix. Example: <pre>{ "gpt-4o-mini": { "input": 0.15, "output": 0.60 }, "claude-sonnet-4.6": { "input": 3.00, "output": 15.00 } }</pre> Read-only from v7.4.0: this field is still merged (above the shipped baseline, below the model registry) so an existing override keeps working, but nothing writes to it any more and new prices belong in the model registry, which records who set each price and when. The weekly refresh used to overwrite this whole field, destroying any hand-entered price on the next run.';

// v4.7.0: rate-card auto-refresh.
$string['settings:rate_card_auto_refresh']      = 'Auto-refresh from upstream';
$string['settings:rate_card_auto_refresh_desc'] = 'When on, a weekly scheduled task (Mondays 02:30 server time) fetches the upstream pricing JSON below, transforms it to [[tutorshort]]\'s rate-card schema, and writes each price into the model registry one row at a time. Default on — flip off to pin the rate card to whatever was last fetched or entered by hand. A price an administrator entered is never overwritten by this refresh, and a failed run writes nothing at all; the last-refresh status appears under the Refresh now button.';
$string['settings:rate_card_upstream_url']      = 'Upstream pricing URL';
$string['settings:rate_card_upstream_url_desc'] = 'URL of a JSON manifest in LiteLLM\'s schema (each entry has <code>input_cost_per_token</code>, <code>output_cost_per_token</code>, and <code>mode</code>). Default points at the community-maintained file in the LiteLLM GitHub repo. Override only if you mirror the manifest internally or maintain your own pricing source. URL is checked against the SSRF allowlist before fetch.';
$string['settings:rate_card_refresh_now']        = 'Refresh now';
$string['settings:rate_card_refresh_now_label']  = 'Refresh rate card from upstream';
$string['settings:rate_card_refresh_success']    = 'Rate card refreshed: {$a} entries written.';
$string['settings:rate_card_refresh_error']      = 'Rate card refresh failed: {$a}';
$string['settings:rate_card_last_refresh_at']    = 'Last refresh: {$a}';
$string['settings:rate_card_last_refresh_success'] = 'Last fetch succeeded.';
$string['settings:rate_card_never_refreshed']    = 'Never refreshed.';
$string['task:refresh_rate_card']                = 'Refresh [[tutorshort]] LLM rate card from upstream';

// v4.8.0: runtime validator pipeline.
$string['settings:validators_runtime_mode']      = 'Runtime validators';
$string['settings:validators_runtime_mode_desc'] = 'Apply the same pipeline that gates releases (PII echo, credential leak, hallucination, second-person) to every assistant response in real time. <strong>Off</strong>: no checks (default). <strong>Annotate</strong>: append a small warning line to flagged responses so learners and instructors see the flag. <strong>Block</strong>: replace flagged responses with a safe fallback message. Both non-off modes audit-log every fail under the <code>runtime_validator_fail</code> event so ops can measure trip rates before tightening to <em>Block</em>.';
$string['settings:validators_runtime_off']       = 'Off (no runtime checks)';
$string['settings:validators_runtime_annotate']  = 'Annotate (append warning line on fail)';
$string['settings:validators_runtime_block']     = 'Block (replace with safe fallback on fail)';
$string['settings:rag_auto_reindex_drifted']      = 'Auto-reindex drifted RAG content';
$string['settings:rag_auto_reindex_drifted_desc'] = 'When on, a daily scheduled task scans every visible RAG-enabled course for modules whose source content (mod_page, mod_book chapters) was edited after the last indexed-at time, and re-indexes them. Closes the gap where the standard daily indexer only processes courses with active enrolments — authors editing not-yet-enrolled courses leave a stale index until students show up. Default on.';
$string['task:auto_reindex_rag_drifted']          = 'Re-index drifted RAG content';

// v4.8.0: needs-review queue on instructor dashboard.
$string['instructor_dashboard:review_heading']     = 'Needs review';
$string['instructor_dashboard:review_intro']       = 'Pending items from this course that an instructor or course designer should look at: thumbs-down ratings, off-topic conversations, integrity flags, answers with a claim the course contradicts, and answers that triggered a guidance rule. Claim and rule items have a Details link with the question and the answer, and ask for an outcome. Choose "Mark resolved" once you have read the item and decided no action is needed (or after you have followed up with the learner).';
$string['instructor_dashboard:review_empty']       = 'No items pending review. Course is clean.';
$string['instructor_dashboard:review_col_when']    = 'When';
$string['instructor_dashboard:review_col_source']  = 'Source';
$string['instructor_dashboard:review_col_who']     = 'Who';
$string['instructor_dashboard:review_col_summary'] = 'Summary';
$string['instructor_dashboard:review_resolve']     = 'Mark resolved';
$string['instructor_dashboard:review_resolved']    = 'Marked resolved.';
$string['instructor_dashboard:review_source_rating']    = 'Negative rating';
$string['instructor_dashboard:review_source_offtopic']  = 'Off-topic';
$string['instructor_dashboard:review_source_integrity'] = 'Integrity';
// 8.4.0: claim and rule items from the answer audit, and the teacher's outcome.
$string['instructor_dashboard:review_source_claim'] = 'Answer claim';
$string['instructor_dashboard:review_source_rule'] = 'Guidance rule';
$string['instructor_dashboard:review_kind_claim'] = 'Contradicted claim';
$string['instructor_dashboard:review_kind_wellbeing'] = 'Wellbeing flag';
$string['instructor_dashboard:review_kind_rule'] = 'Guidance rule';
$string['instructor_dashboard:review_verdict'] = '{$a->status}, severity: {$a->severity}';
$string['instructor_dashboard:review_text_removed'] = 'Text removed';
$string['instructor_dashboard:review_evidence_none'] = 'No course passage';
$string['instructor_dashboard:review_evidence_passage'] = 'A course passage';
$string['instructor_dashboard:review_passages'] = 'Course passages retrieved: {$a}';
$string['instructor_dashboard:review_priority_high'] = 'High priority';
$string['instructor_dashboard:review_outcome'] = 'Outcome';
$string['instructor_dashboard:review_outcome_none'] = 'No outcome';
$string['instructor_dashboard:review_outcome_confirmed_bad'] = 'Confirmed bad';
$string['instructor_dashboard:review_outcome_false_alarm'] = 'False alarm';
$string['instructor_dashboard:review_outcome_content_gap'] = 'Content gap';
$string['instructor_dashboard:review_outcome_rule_too_strict'] = 'Rule too strict';
$string['instructor_dashboard:review_note'] = 'Note';
$string['instructor_dashboard:review_detail'] = 'Details';
$string['instructor_dashboard:review_detail_question'] = 'Question';
$string['instructor_dashboard:review_detail_answer'] = 'Answer';
$string['instructor_dashboard:review_detail_claims'] = 'Claims';
$string['instructor_dashboard:review_detail_rules'] = 'Rules fired';
$string['instructor_dashboard:review_bad_outcome'] = 'That review outcome is not one of the choices.';
$string['instructor_dashboard:review_outcome_required'] = 'Choose an outcome before you resolve this item.';
$string['instructor_dashboard:review_not_in_course'] = 'That review item is not in this course.';

// v4.4.0: course-page CSP setting.
$string['settings:csp_course_pages_mode']      = 'Course-page Content-Security-Policy';
$string['settings:csp_course_pages_mode_desc'] = 'Optional CSP header on course pages where the AI Course Assistant widget is active. <strong>Off</strong>: no header (default). <strong>Report-only</strong>: send <code>Content-Security-Policy-Report-Only</code> — browsers log violations but do not block. Useful for a one-week observation pass. <strong>Enforce</strong>: send <code>Content-Security-Policy</code> — browsers block off-allowlist iframe sources, fetches, and other risky loads. Helps contain the impact of arbitrary scripts pasted into Additional HTML site config (the IBL AI / Raison incident on 2026-04-29). Does not affect [[tutorshort]] endpoints, which always send a stricter CSP.';
$string['settings:csp_mode_off']               = 'Off (no header on course pages)';
$string['settings:csp_mode_report_only']       = 'Report-only (log violations, do not block)';
$string['settings:csp_mode_enforce']           = 'Enforce (block off-allowlist loads)';
$string['instructor_dashboard:intro']            = 'Per-course usage, mastery, and content-revision signals. Aggregate-only by default; click Show real names to bind aggregate rows to specific learners (writes a FERPA audit row).';
$string['instructor_dashboard:period']           = 'Period';
$string['instructor_dashboard:period_all']      = 'all';
$string['instructor_dashboard:gap_days']        = 'Inactive after (days)';
$string['instructor_dashboard:show_names']      = 'Show real names';
$string['instructor_dashboard:hide_names']      = 'Hide real names';
$string['instructor_dashboard:active_learners'] = 'Active learners';
$string['instructor_dashboard:total_messages']  = 'Total messages';
$string['instructor_dashboard:avg_per_learner'] = 'Avg messages / learner';
$string['instructor_dashboard:last_activity']   = 'Last activity';
$string['instructor_dashboard:mastery_heading'] = 'Mastery aggregate';
$string['instructor_dashboard:mastery_off']     = 'Mastery tracking is not enabled for this course. Turn it on from the Learning objectives & mastery page.';
$string['instructor_dashboard:topics_heading']  = 'Most-asked topics';
$string['instructor_dashboard:topics_empty']    = 'No topic data yet. Topics are extracted by a daily scheduled task; check back tomorrow.';
$string['instructor_dashboard:confusion_heading'] = 'Confusion heatmap';
$string['instructor_dashboard:confusion_empty'] = 'No per-module question data yet for this period.';
$string['instructor_dashboard:ratings_heading'] = 'Helpful / unhelpful rates';
$string['instructor_dashboard:ratings_summary'] = '{$a->positive} thumbs up, {$a->negative} thumbs down ({$a->pct}% positive). {$a->hallucinations} flagged as hallucinations.';
$string['instructor_dashboard:ratings_low_module'] = 'Low-rated assistant responses by module';
$string['instructor_dashboard:gap_heading']     = 'Engagement gap';
$string['instructor_dashboard:gap_summary']     = '{$a->not_seen} of {$a->enrolled} enrolled learners have not used the assistant in the last {$a->days} day(s).';
$string['instructor_dashboard:gap_show_sample'] = 'Show learners (sample)';
$string['instructor_dashboard:col_objective']   = 'Objective';
$string['instructor_dashboard:col_mastered']    = 'Mastered';
$string['instructor_dashboard:col_learning']    = 'In progress';
$string['instructor_dashboard:col_not_started'] = 'Not started';
$string['instructor_dashboard:col_attempts']    = 'Attempts';
$string['instructor_dashboard:col_module']      = 'Module';
$string['instructor_dashboard:col_questions']   = 'Questions asked';
$string['instructor_dashboard:col_distinct_learners'] = 'Distinct learners';
$string['instructor_dashboard:col_low_rated']   = 'Low-rated count';

// v3.9.20: Socratic mode + weekly digest + math note.
$string['socratic:title']                       = 'Socratic mode';
$string['socratic:toggle']                      = 'Enable Socratic mode for this course';
$string['socratic:toggle_help']                 = 'When on, the assistant leads with guiding questions instead of giving direct answers. Pedagogical lift; no UI change for learners. Off by default.';
$string['digest:title']                         = 'Weekly digest emails';
$string['digest:toggle']                        = 'Email a weekly digest to anyone with analytics access on this course';
$string['digest:toggle_help']                   = 'Mondays 09:00 server time. Aggregate-only — no learner names appear in the email body. Off by default.';
$string['digest:subject']                       = '{$a->product} weekly digest — {$a->course}';
$string['task:instructor_weekly_digest']        = 'AI Course Assistant weekly digest email';
$string['settings:math_render_heading']         = 'Math rendering';
$string['settings:math_render_heading_desc']    = 'Math expressions in assistant replies (LaTeX, e.g. $E=mc^2$) render via Moodle\'s built-in MathJax filter — enable filter_mathjaxloader in Site administration → Plugins → Filters → Manage filters for the math to render. Without it, expressions display as raw LaTeX text.';

// Flashcards (v3.9.22).
$string['flashcards:title']         = 'Flashcards';
$string['flashcards:disabled']      = 'Flashcards are not enabled for this course.';
$string['flashcards:link']          = 'Flashcards (review now)';
$string['flashcards:intro']         = 'Spaced-repetition review. Reveal the answer, then self-grade with Again, Hard, or Easy. Cards you found hard come back sooner; cards you found easy spread out.';
$string['flashcards:question']      = 'Question';
$string['flashcards:answer']        = 'Answer';
$string['flashcards:reveal']        = 'Reveal answer';
$string['flashcards:again']         = 'Again';
$string['flashcards:hard']          = 'Hard';
$string['flashcards:easy']          = 'Easy';
$string['flashcards:no_due']        = 'Nothing to review right now. Generate flashcards from a course page in the assistant widget, or check back later.';
$string['flashcards:session_complete'] = 'Session complete. Good work.';
$string['flashcards:toggle']        = 'Enable flashcards for this course';
$string['flashcards:toggle_help']   = 'Adds a Generate-flashcards starter to the assistant widget and a learner review page at /local/ai_course_assistant/flashcards.php?courseid=X. Off by default.';
$string['flashcards:starter_generate'] = 'Generate flashcards from this page';
$string['flashcards:generated']     = 'Saved {$a} flashcards. Open the review page to study them.';

// Worked examples (v3.9.23).
$string['worked_examples:toggle']     = 'Enable Worked Examples starter for this course';
$string['worked_examples:toggle_help'] = 'Adds a "Show me a worked example" starter that asks the assistant to walk through a fully solved example, then guide the learner through similar problems with progressively less scaffolding (worked → partial → blank).';
$string['worked_examples:starter']    = 'Show me a worked example';

// Prerequisite gap detection (v3.9.24).
$string['objectives:prereqs_label']   = 'prerequisites';
$string['objectives:prereqs_summary'] = 'Prerequisites: {$a}';
$string['objectives:prereqs_none']    = 'none yet — click to edit';

// Essay feedback (v3.9.25).
$string['essay_feedback:title']        = 'Essay feedback';
$string['essay_feedback:link']         = 'Essay feedback';
$string['essay_feedback:disabled']     = 'Essay feedback is not enabled for this course.';
$string['essay_feedback:intro']        = 'Paste your draft below and the assistant will score it against a rubric and suggest three concrete revisions. Aim for at least 80 words. Your essay text is only used for this feedback run — it is not saved.';
$string['essay_feedback:rubric_label'] = 'Rubric (optional)';
$string['essay_feedback:rubric_help']  = 'Paste a rubric as a bulleted list of criteria, or leave blank to use a default four-criterion rubric (thesis, evidence, organization, mechanics).';
$string['essay_feedback:essay_label']  = 'Your essay draft';
$string['essay_feedback:submit']       = 'Get feedback';
$string['essay_feedback:scoring']      = 'Scoring your draft…';
$string['essay_feedback:too_short']    = 'Please paste at least 80 words so the assistant has something to score.';
$string['essay_feedback:error']        = 'Could not score this draft right now. Try again in a moment.';
$string['essay_feedback:result_heading'] = 'Rubric scores';
$string['essay_feedback:overall_heading'] = 'Overall';
$string['essay_feedback:revisions_heading'] = 'Top 3 revision suggestions';
$string['essay_feedback:col_criterion'] = 'Criterion';
$string['essay_feedback:col_score']    = 'Score';
$string['essay_feedback:col_feedback'] = 'Feedback';
$string['essay_feedback:toggle']       = 'Enable Essay feedback for this course';
$string['essay_feedback:toggle_help']  = 'Learners get a dedicated page to paste a draft and receive rubric-scored feedback with revision suggestions. Off by default.';

// Soapbox speech practice (v6.7.0).
$string['settings:soapbox_stt_mode']        = 'Soapbox transcription mode';
$string['settings:soapbox_stt_mode_desc']   = 'How Soapbox turns a recorded speech into text. Server uses the configured Whisper provider (self-hosted is free; hosted OpenAI is about USD 0.006 per minute). Browser uses the learner\'s built-in speech recognition (free, no server, works in Chrome and Safari only). Server is recommended so transcription quality does not depend on the learner\'s browser.';
$string['settings:soapbox_stt_mode_server'] = 'Server (Whisper provider)';
$string['settings:soapbox_stt_mode_browser'] = 'Browser (free, no server)';
$string['settings:soapbox_slide_vision']      = 'Soapbox slide visual-design feedback';
$string['settings:soapbox_slide_vision_desc'] = 'Allow a single vision pass over the rendered slide images to add a short visual-design note to a scored presentation. Off by default and privacy-conscious: no images are stored, and each assignment must also opt in with its own Slide visual-design feedback checkbox. Only slide presentations with an uploaded deck are affected.';

// Settings - body-language vision pass (v7.5.1).
$string['settings:soapbox_gesture_vision']      = 'Soapbox body-language feedback';
$string['settings:soapbox_gesture_vision_desc'] = 'Score body language and camera presence on video presentations. The browser samples six still frames from the learner\'s own recording, and one vision pass reads them for gestures, posture, framing and eye contact. The frames are deleted with the recording on the same retention clock. Audio-only assignments are never affected, and a learner whose camera was off or unreadable has those criteria left out of the score rather than marked zero.';
$string['settings:soapbox_vision_provider']      = 'Soapbox slide-vision provider';
$string['settings:soapbox_vision_provider_desc'] = 'Provider used for the slide-vision pass. Defaults to openai. Must be a vision-capable provider configured with an API key (via the course provider or the comparison-providers list).';
$string['settings:soapbox_vision_model']      = 'Soapbox slide-vision model';
$string['settings:soapbox_vision_model_desc'] = 'Vision-capable model for the slide-vision pass. Defaults to gpt-4o-mini.';
$string['soapbox:slide_design_note']  = 'Slide design:';
$string['soapbox:title']            = 'Soapbox';
$string['soapbox:link']             = 'Soapbox speech practice';
$string['soapbox:assign_manage']    = 'Soapbox presentation assignments';
$string['soapbox:copy_link']        = 'Student link';
$string['soapbox:deck_label']       = 'Slides (PDF). Upload your deck, then advance the slides as you record.';
$string['soapbox:slide_prev']       = 'Previous slide';
$string['soapbox:slide_next']       = 'Next slide';
$string['soapbox:play_slides']      = 'Play with slides';

// Soapbox assignment + presentation pages (v6.9.6): these labels were hardcoded
// English until this release, so non-English learners saw them untranslated.
// Generic column labels (Name, Status, Visible, Actions, Edit, Delete) reuse the
// Moodle core strings instead of duplicating them here.
$string['soapbox:present_audio']    = 'Audio presentation';
$string['soapbox:present_video']    = 'Video presentation';
$string['soapbox:present_target']   = 'target {$a->min}-{$a->max} min';
$string['soapbox:choose_topic']     = 'Choose a topic';
$string['soapbox:record_short']     = 'Record';
$string['soapbox:my_recordings']    = 'My recordings';
$string['soapbox:no_recordings']    = 'No recordings yet.';
$string['soapbox:col_recorded']     = 'Recorded';
$string['soapbox:col_length']       = 'Length';
$string['soapbox:col_type']         = 'Type';
$string['soapbox:col_recording']    = 'Recording';
$string['soapbox:col_kept']         = 'Kept';
$string['soapbox:col_student_link'] = 'Student link';
$string['soapbox:col_oncoursepage']      = 'On course page';
$string['soapbox:oncoursepage']          = 'On course page';
$string['soapbox:addtocoursepage']       = 'Add to course page';
$string['soapbox:link_added']            = 'Added to the course page. Drag it into the section you want.';
$string['soapbox:already_on_course_page'] = 'That speech assignment is already on the course page.';
$string['soapbox:assignment_hidden']         = 'This speech assignment is not available yet. Your teacher may still be preparing it.';
$string['soapbox:assignment_hidden_preview'] = 'This assignment is hidden from students. You can see it because you can manage this course.';
$string['soapbox:view_download']    = 'View / download';
$string['soapbox:expired']          = 'Expired';
$string['soapbox:retention_note']   = 'Recordings are available to view and download for {$a} days, then automatically deleted.';

// Soapbox presentation page - instructions, retention, download (v7.5.1).
$string['soapbox:howto_heading']   = 'Before you record';
$string['soapbox:howto_frame']     = 'Set your camera at eye level, about an arm and a half away, so your head, shoulders and hands are all in the picture. Gestures you make below the edge of the frame cannot be seen, so they cannot be scored.';
$string['soapbox:howto_light']     = 'Face a window or a lamp, and keep bright light behind you to a minimum. A window behind you turns you into a silhouette.';
$string['soapbox:howto_eyes']      = 'Look at the camera lens, not at your own picture on the screen. On video, looking at the lens is what reads to your audience as eye contact.';
$string['soapbox:howto_hands']     = 'Give yourself room to move your hands, and speak at your normal volume. Record one full take: pauses, restarts and the odd stumble are normal and are not marked down.';
$string['soapbox:howto_feedback']  = 'A few minutes after you finish you will get a score and written feedback on every rubric criterion, including your body language and camera presence when your camera was on.';
$string['soapbox:retention_heading'] = 'Your video is deleted after {$a} days.';
$string['soapbox:retention_line'] = 'Each recording is deleted automatically {$a} days after you make it, and the exact date is shown against every attempt below. Your scores, written feedback and transcript are kept. Use the Download link to save any video you want to keep before that date.';
$string['soapbox:present_privacy'] = 'Your recording is uploaded to [[uniname]] storage so it can be transcribed and scored. Only you and site administrators can open it. It is deleted automatically {$a} days after you record it, together with the still frames used for body-language feedback. Your transcript, scores and feedback are kept after the video is gone, so download anything you want to keep.';
$string['soapbox:col_deletes']     = 'Deletes on';
$string['soapbox:watch']           = 'Watch';
$string['soapbox:download']        = 'Download';
$string['soapbox:download_aria']   = 'Download this recording to your device';

// Soapbox presentation page - feedback display (v7.5.1).
$string['soapbox:feedback_toggle']  = 'Show my feedback';
$string['soapbox:feedback_pending'] = 'Your feedback will appear here once scoring finishes. This usually takes a few minutes. You do not need to stay on this page.';
$string['soapbox:not_assessed']     = 'Not assessed';
$string['soapbox:not_assessed_aria'] = 'This criterion was not assessed for this attempt and was left out of your score';
$string['soapbox:scored_on']        = 'Your overall score is the average of the {$a->assessed} criteria that were assessed, out of {$a->total} in the rubric ({$a->pct}%). Anything that could not be assessed was left out rather than scored zero.';
$string['soapbox:visual_not_assessed'] = 'Body language and camera presence were not assessed for this attempt, because no video was recorded or the camera view could not be read. Those criteria were left out of your score rather than marked down. Record with your camera on, with your head, shoulders and hands in the picture, to get feedback on them.';
$string['soapbox:frames_not_video'] = 'This assignment is audio only, so there are no video frames to upload.';
$string['soapbox:assign_title']     = 'Soapbox assignments';
$string['soapbox:assign_deprecated'] = 'Soapbox is being replaced by PresenterAI, a separate activity that appears in the activity chooser once your site administrator installs it. Your assignments, and your learners\' recordings, scores and feedback, aren\'t affected and keep working. Build new presentation work in PresenterAI rather than here. Your site administrator can move a course\'s existing Soapbox work into PresenterAI with PresenterAI\'s importer. After that, Soapbox can\'t delete an assignment whose recordings were moved. Your learners don\'t need to be told anything until a course is moved.';
$string['soapbox:assign_single_title'] = 'Soapbox assignment';
$string['soapbox:assign_add']       = 'Add assignment';
$string['soapbox:assign_none']      = 'No Soapbox assignments yet.';
$string['soapbox:assign_deleted']   = 'Assignment deleted.';
$string['soapbox:assign_updated']   = 'Assignment updated.';
$string['soapbox:assign_created']   = 'Assignment created.';
$string['soapbox:assign_delete_confirm'] = 'Delete "{$a}" and all its recordings? This cannot be undone.';
$string['soapbox:assign_edit_heading'] = 'Edit Soapbox assignment';
$string['soapbox:assign_new_heading']  = 'New Soapbox assignment';
// Soapbox assignment create/edit form (classes/form/soapbox_assignment_form.php).
$string['soapbox:assign_name']          = 'Assignment name';
$string['soapbox:assign_required']      = 'This field is required';
$string['soapbox:assign_intro']         = 'Instructions';
$string['soapbox:assign_recordtype']    = 'Recording type';
$string['soapbox:assign_mode_video']    = 'Video';
$string['soapbox:assign_mode_audio']    = 'Audio only';
$string['soapbox:assign_min_seconds']   = 'Minimum length (seconds)';
$string['soapbox:assign_max_seconds']   = 'Maximum length (seconds)';
$string['soapbox:assign_seccap']        = 'Site maximum length: {$a} seconds.';
$string['soapbox:assign_max_attempts']  = 'Attempts allowed (0 = unlimited)';
$string['soapbox:assign_stored_attempts'] = 'Recordings kept per student';
$string['soapbox:assign_reccap']        = 'Site maximum recordings kept per student: {$a}.';
$string['soapbox:assign_slides']        = 'Slides';
$string['soapbox:assign_slides_help']   = 'Let students upload a PDF deck and advance slides while recording';
$string['soapbox:assign_slide_vision']  = 'Slide visual-design feedback';
$string['soapbox:assign_slide_vision_help'] = 'Also run a vision pass over the slide images for visual-design notes (requires Slides, and the site Soapbox slide-vision setting)';
$string['soapbox:assign_visible']       = 'Visible to students';
$string['soapbox:assign_err_min_seconds'] = 'Enter at least 1 second';
$string['soapbox:assign_err_minmax']    = 'Minimum length cannot exceed the maximum';
$string['soapbox:audio_ready']      = 'Audio only. Your microphone will be recorded; your camera is not used.';
$string['soapbox:audio_recording']  = 'Recording audio...';
$string['soapbox:disabled']         = 'Soapbox is not enabled for this course.';
$string['soapbox:replaced']         = 'This tool has been replaced by the PresenterAI activity.';
$string['soapbox:replaced_title']   = 'Replaced by PresenterAI';
$string['soapbox:cap_reached']      = 'You have reached the maximum number of recordings for this assignment.';
$string['soapbox:rate_limited']     = 'Too many recordings submitted in a short time. Please wait a few minutes and try again.';
$string['soapbox:storage_unconfigured'] = 'Recording storage is not set up yet. Please contact your administrator.';
$string['soapbox:bad_key']          = 'That upload does not belong to you.';
$string['soapbox:slides_disabled']  = 'Slides are not enabled for this assignment.';
$string['soapbox:upload_missing']   = 'The upload could not be found. Please try recording again.';
$string['soapbox:intro']            = 'Give a speech and get coaching. Optionally set a name, topic, and target length, then record yourself speaking. Soapbox transcribes your speech, scores it against a speaking rubric, and gives you concrete tips. Your audio and the transcript are never stored, only your scores and feedback.';
$string['soapbox:optional']         = 'optional';
$string['soapbox:name_label']       = 'Name this speech';
$string['soapbox:topic_label']      = 'Topic';
$string['soapbox:time_label']       = 'Target length';
$string['soapbox:no_target']        = 'No target';
$string['soapbox:mode_label']       = 'Presentation type';
$string['soapbox:mode_informative'] = 'Informative (explain or teach)';
$string['soapbox:mode_persuasive']  = 'Persuasive (convince)';
$string['soapbox:record']           = 'Record speech';
$string['soapbox:stop']             = 'Stop and get feedback';
$string['soapbox:recording']        = 'Recording. Speak naturally; click stop when you finish.';
$string['soapbox:transcribing']     = 'Transcribing your speech…';
$string['soapbox:scoring']          = 'Scoring your speech…';
$string['soapbox:too_short']        = 'That recording was too short to score. Aim for at least a sentence or two and try again.';
$string['soapbox:mic_denied']       = 'Microphone access is needed to record. Allow microphone access and try again.';
$string['soapbox:no_browser_stt']   = 'This browser does not support in-browser speech recognition. Try Chrome or Safari, or ask your administrator to switch Soapbox to server transcription.';
$string['soapbox:browser_note']     = 'This speech is transcribed in your browser. Nothing is uploaded. Works best in Chrome and Safari.';
$string['soapbox:server_note']      = 'Your recording is uploaded for transcription only and is not stored.';
$string['soapbox:error']            = 'Could not score this speech right now. Try again in a moment.';
$string['soapbox:err_provider']     = 'The AI scoring service could not be reached. Please try again in a moment.';
$string['soapbox:err_parse']        = 'The AI returned an unexpected response. Please try again.';
$string['soapbox:err_disabled']     = 'Speech practice is not enabled for this course.';
$string['soapbox:err_transcribe']   = 'Your recording could not be transcribed. Please try again, and check that your microphone is working.';
$string['soapbox:audio_too_large']  = 'That recording is too large. Keep speeches under about {$a} MB.';
$string['soapbox:no_stt']           = 'No transcription provider is configured. Ask your administrator to set up Whisper or enable browser transcription.';
// Voice transcription errors. These reach a learner verbatim in the transcript
// area, so they are translated like any other learner-facing text. Until 7.5.5
// they were English literals in transcribe.php and soapbox_transcribe.php: a
// learner reading the interface in Spanish was told "Unsupported audio format."
// Maximum audio upload size. The _desc placeholders are filled from ini_get()
// at render time, so an admin sees the real ceiling on their own server rather
// than a number from the documentation.
$string['settings:max_audio_mb'] = 'Maximum recording size (MB)';
$string['settings:max_audio_mb_desc'] = 'The largest voice recording a learner may upload, in megabytes. Between {$a->min} and {$a->max}; the default is {$a->default}.<br>On this server PHP allows post_max_size = {$a->postmax} and upload_max_filesize = {$a->uploadmax}, so the size actually enforced right now is {$a->effective} MB. The smaller of your setting and PHP\'s own limits always wins.';
$string['settings:max_audio_mb_range'] = 'Enter a number between {$a->min} and {$a->max}. Larger values cannot be honoured: the endpoint clamps to {$a->max}, so the field would state a limit the code would not enforce.';
$string['settings:max_audio_mb_capped'] = 'PHP on this server is the limit, not this setting. To let learners use the full size set here, raise post_max_size and upload_max_filesize in php.ini to at least {$a}.';

$string['voice:error_toolarge']     = 'That recording is too large. Try a shorter clip, under about {$a} MB.';
$string['voice:error_noaudio']      = 'No recording was received. Please try recording again.';
$string['voice:error_format']       = 'That audio format is not supported. Please try recording again.';
$string['voice:error_noprovider']   = 'Voice transcription is not set up on this site. Please contact your administrator.';
$string['voice:error_badresponse']  = 'The transcription service returned something unexpected. Please try again.';
$string['voice:error_unavailable']  = 'The transcription service is not available right now. Please try again in a moment.';

$string['soapbox:result_heading']   = 'Rubric scores';
$string['soapbox:overall_heading']  = 'Overall';
$string['soapbox:tips_heading']     = 'Tips for next time';
$string['soapbox:col_criterion']    = 'Criterion';
$string['soapbox:col_score']        = 'Score';
$string['soapbox:col_feedback']     = 'Feedback';
$string['soapbox:history_heading']  = 'My speeches';
$string['soapbox:history_empty']    = 'You have not recorded a speech yet. Record one above to start building your history.';
$string['soapbox:untitled']         = 'Untitled speech';
$string['soapbox:overall_badge']    = 'Overall {$a}';
$string['soapbox:toggle']           = 'Enable Soapbox for this course';
$string['soapbox:toggle_help']      = 'Learners get a dedicated page to record a speech and receive rubric-scored speaking feedback with tips. Audio and transcripts are never stored. Off by default.';
$string['soapbox:level_label']      = 'Course type / speaking level';
$string['soapbox:level_help']       = 'Tailors the AI coaching and the default sample rubric to the kind of course. ESL levels get language-learning feedback; General speech focuses on presentation skills. You can still edit the rubric below.';
$string['soapbox:level_general']    = 'General speech / presentation';
$string['soapbox:level_esl_beginner'] = 'ESL (beginner)';
$string['soapbox:level_esl_intermediate'] = 'ESL (intermediate)';
$string['soapbox:level_esl_advanced'] = 'ESL (advanced)';
$string['soapbox:edit_rubric']      = 'Edit speech rubric';
$string['soapbox:sample_label']     = 'Load a sample rubric';
$string['soapbox:sample_choose']    = 'Choose a sample…';
$string['soapbox:sample_hint']      = 'Loads sample criteria into the editor below. Review and Save to apply them to this scope.';

// Code sandbox (v3.9.26).
$string['sandbox:title']           = 'Python sandbox';
$string['sandbox:link']            = 'Python sandbox';
$string['sandbox:disabled']        = 'The Python sandbox is not enabled for this course.';
$string['sandbox:intro']           = 'Write and run Python entirely in your browser. The runtime is Pyodide (Python compiled to WebAssembly); your code never leaves this device. Use it to try ideas, work through course exercises, or check small scripts before submitting them.';
$string['sandbox:loading']         = 'Loading the Python runtime — this is a one-time download of about 10 MB. Future runs will be instant.';
$string['sandbox:ready']           = 'Ready. Write some code and click Run.';
$string['sandbox:load_error']      = 'Could not load the Python runtime. Check your network connection and refresh.';
$string['sandbox:code_label']      = 'Code';
$string['sandbox:run']             = 'Run';
$string['sandbox:running']         = 'Running…';
$string['sandbox:clear']           = 'Clear output';
$string['sandbox:output_heading']  = 'Output';
$string['sandbox:privacy_note']    = 'Code and output stay in your browser. Nothing you write or run is sent to any server. The Python runtime itself is downloaded once from the location your site administrator configured, then cached for later visits.';
$string['sandbox:toggle']          = 'Enable the Python sandbox for this course';
$string['sandbox:toggle_help']     = 'Adds a learner-facing page where students can write and run Python entirely in their browser via Pyodide. Off by default. Enable for courses with code work; leave off for courses without. A site administrator also has to set the Python runtime location in the plugin settings: while that is blank the sandbox stays off, because there is nothing to load.';

// Mastery admin settings (v3.9.17).
$string['settings:objectives_admin_link'] = 'Open learning objectives & mastery';
$string['settings:objectives_admin_link_desc'] = 'Objectives are defined per course, and the per-course mastery toggles live there too. The settings below are the site-wide defaults that govern how mastery is calculated.';
$string['settings:mastery_heading']              = 'Mastery tracking';
$string['settings:mastery_heading_desc']         = 'Opt-in per-course feature that tags quiz answers and assistant conversation turns against the course\'s learning objectives, then feeds a compact mastery snapshot back into the system prompt to steer questioning. Subtle by default: learners see nothing unless the per-course chip toggle is on.';
$string['settings:mastery_threshold']            = 'Mastered threshold';
$string['settings:mastery_threshold_desc']       = 'Rolling accuracy at or above which an objective is considered mastered. 0.0 to 1.0. Default 0.85.';
$string['settings:outcomes_panel_enabled'] = 'Show learners their program outcomes';
$string['settings:outcomes_panel_enabled_desc'] = 'Adds a "Your program outcomes" section to the learner progress panel, showing attainment against the outcomes of their degree program, read from the Outcome Map plugin.<br><br><strong>Requires a version of Outcome Map whose own-attainment function accepts a course id.</strong> Earlier versions expose pooled program attainment only through their SIS export function, which requires a site-level capability no student has and which must not be granted to students, because it can read any user\'s attainment. With an insufficient version installed this setting has no effect at all: the panel is hidden from everyone rather than shown to administrators only, because a panel that appears for staff and never for the learners it describes is worse than no panel. This is checked against what the installed function declares, not against a version number.<br><br>Off by default. Switch it on once a sufficient Outcome Map is in place and you are in a position to look at the result, and switch it off again in one click if it misbehaves.';
$string['settings:outcomes_benchmark_default']   = 'Outcome benchmark (percent)';
$string['settings:outcomes_benchmark_default_desc'] = 'The institution-set benchmark for the outcomes report: a student meets an outcome when their mastery is at or above this percentage. This is the reporting standard (distinct from the coaching mastery threshold). Default 70.';
$string['outcomes:panel_heading'] = 'Your program outcomes';
$string['outcomes:panel_intro'] = 'These are the learning outcomes for your program, across every course that contributes to them. They are separate from the objectives for this course, and they update as you complete assessed work elsewhere.';
$string['outcomes:no_percentage_yet'] = 'No result yet';
$string['outcomes:label_insufficient_evidence'] = 'No result yet';
$string['outcomes:label_calculation_pending'] = 'Being worked out';
$string['outcomes:label_stale'] = 'Out of date';
$string['outcomes:label_not_released'] = 'Not published yet';
$string['outcomes:label_not_assessed'] = 'Not assessed';
$string['outcomes:state_insufficient_evidence'] = 'Not enough assessed work yet. This outcome needs more graded questions across your courses before a result can be worked out. It does not mean you scored zero.';
$string['outcomes:state_calculation_pending'] = 'Your result is being worked out and should appear shortly.';
$string['outcomes:state_stale'] = 'Recent work has not been counted yet, so your result is out of date. It is held back until it has been worked out again.';
$string['outcomes:state_not_released'] = 'Your result has been worked out but is not published yet.';
$string['outcomes:state_not_assessed'] = 'This outcome is not assessed in the courses you have taken so far.';
$string['outcomes:state_unavailable'] = 'This result is not available right now. Nobody has marked it down; check again later.';
$string['outcomes:threshold_expected'] = 'Expected: {$a}%';
$string['outcomes:threshold_strong'] = 'Strong: {$a}%';
$string['outcomes:evidence_from'] = 'Based on {$a->items} graded items across {$a->assessed} of {$a->total} courses.';
$string['outcomes:title']       = 'Outcomes report';
$string['outcomes:intro']       = 'For each course outcome, the benchmark and the percentage of assessed students who met or exceeded it. The site benchmark is {$a}%.';
$string['outcomes:none']        = 'No outcomes are defined for this course yet.';
$string['outcomes:export']      = 'Export CSV';
$string['outcomes:col_outcome'] = 'Outcome';
$string['outcomes:col_benchmark'] = 'Benchmark';
$string['outcomes:col_assessed'] = 'Students assessed';
$string['outcomes:col_met']     = 'Met benchmark';
$string['outcomes:col_pct']     = 'Percent met';
$string['outcomes:footnote']    = 'Assessed students are those with at least one attempt on the outcome. Achievement is reported in aggregate; individual progression is never gated on any single outcome.';
$string['outcomes:navlink']     = 'Outcomes report';
$string['settings:mastery_window']               = 'Attempt window';
$string['settings:mastery_window_desc']          = 'Number of most-recent attempts per objective to weight in the rolling accuracy. Default 8.';
$string['settings:mastery_decay_enabled']        = 'Enable mastery decay';
$string['settings:mastery_decay_enabled_desc']   = 'When on, mastery scores decay over time against the most recent attempt timestamp. A previously-mastered objective drops back to "learning" once enough time has passed since the learner last touched it, surfacing it for refresh in the adaptive surfaces. Never demotes past "learning" — a learner with any attempts at all stays at least there. Read-side only; no data change. <strong>Default off in v4.0.</strong> Plan is to flip default-on in v4.1 once tuning data is in.';
$string['settings:mastery_decay_half_life_days'] = 'Mastery decay half-life (days)';
$string['settings:mastery_decay_half_life_days_desc'] = 'Half-life in days for the mastery score time decay. Score is multiplied by 0.5 ^ (days_since_last_attempt / half_life) before the threshold check. Default 30 — a mastered objective last touched 30 days ago is at half its raw mastery score; at 60 days, a quarter. Only used when "Enable mastery decay" is on.';
$string['settings:mastery_classifier_provider']  = 'Classifier provider';
$string['settings:mastery_classifier_provider_desc'] = 'Provider id used for the per-turn mastery classifier. Leave empty to inherit the default AI provider. Default <code>openai</code> pairs with the <code>gpt-4o-mini</code> classifier model below — the cheapest TIER 1 option for structured-output classification (~$220/mo saving at 100k MAU vs the chat tier). When set, the row in Providers and keys with this provider id supplies the API key, base URL, and temperature.';
$string['settings:mastery_classifier_model']     = 'Classifier model';
$string['settings:mastery_classifier_model_desc'] = 'Model used to classify assistant turns against objectives. Leave empty to inherit the default AI provider model; otherwise specify a cheap model like gpt-4o-mini. Default <code>gpt-4o-mini</code>.';
$string['settings:mastery_classifier_weight']    = 'Classifier weight';
$string['settings:mastery_classifier_weight_desc'] = 'How much a conversation attempt counts relative to a quiz attempt (1.0). Default 0.3.';
$string['settings:mastery_classifier_threshold'] = 'Classifier confidence threshold';
$string['settings:mastery_classifier_threshold_desc'] = 'Minimum classifier confidence required to record a conversation attempt. 0.0 to 1.0. Default 0.7.';

// v5.12.0: premium escalation tier (A.10 follow-on).
$string['settings:premium_escalation_heading'] = 'Premium escalation tier (A.10)';
$string['settings:premium_escalation_heading_desc'] = 'Optional per-turn routing to a premium model (Claude Opus 4.8 by default) for prompts where the workhorse chat tier visibly struggles — typically multi-step math, CS, and science reasoning. Resolved by the 2026-06-09 A.10 bake-off: Opus 4.8 won at 14.97/15 vs gpt-4o\'s 12.68/15 on hard prompts. Two trigger paths: regex matches on the user message, OR a course allowlist that escalates every turn. Off by default. At ~5% escalation, expect ~$700/month at 100k [[unishort]] MAU on top of the baseline chat spend.';
$string['settings:premium_escalation_enabled'] = 'Enable premium escalation routing';
$string['settings:premium_escalation_enabled_desc'] = 'When on, the per-turn router checks the trigger regex list and the course allowlist for every chat call; matching turns are routed to the premium provider. Falls back to the workhorse provider if the premium row is missing or fails to instantiate. Admin-LLM-picker overrides always win regardless.';
$string['settings:premium_escalation_provider'] = 'Premium provider';
$string['settings:premium_escalation_provider_desc'] = 'Provider id to route premium calls through. Must match a row in Providers and keys (so the API key, base URL, and temperature come from the same place admins already manage). Default <code>claude</code>.';
$string['settings:premium_escalation_model'] = 'Premium model';
$string['settings:premium_escalation_model_desc'] = 'Model name passed to the premium provider. Default <code>claude-sonnet-5</code> per the August 2026 tutor benchmark, which scored it above Opus at roughly a sixth of the cost per call.';
$string['settings:premium_escalation_triggers'] = 'Premium trigger regexes';
$string['settings:premium_escalation_triggers_desc'] = 'One PCRE regex per line (without delimiters; case-insensitive matching is applied automatically). Lines starting with # are comments. Leave blank to use the curated default set from the A.10 bake-off (multi-step STEM markers: "derive", "prove that", "step by step", LaTeX math, fenced code blocks, big-O, integrals, optimization, etc.).';
$string['settings:premium_escalation_course_tags'] = 'Premium course allowlist';
$string['settings:premium_escalation_course_tags_desc'] = 'One course shortname or idnumber prefix per line. Every turn in a matching course auto-escalates regardless of the message regex (use for STEM-heavy courses where escalation should be the default). Matching is case-insensitive prefix — "MATH" matches MATH121, MATH205, etc.';

// v5.13.0: default per-course spend cap.
$string['settings:spend_cap_per_course_default'] = 'Default per-course spend cap (USD)';
$string['settings:spend_cap_per_course_default_desc'] = 'Defensive cap applied to every course that does not have its own per-course spend cap configured. Set to e.g. <code>30</code> to bound any single course\'s monthly spend at $30 without having to tune individual courses. <code>0</code> = no default (only site-wide and per-course-override caps apply). When a course crosses 80% / 95% / 100% of this cap, the existing spend-guard alert pipeline sends the admin notification (recipient list: <code>spend_notify_emails</code>, falling back to site admins). A specific course can always raise its own ceiling by setting a higher per-course override.';

// v6.0.0: cost anomaly detector + scheduled task.
$string['settings:cost_anomaly_heading'] = 'Cost anomaly detector (v6.0)';
$string['settings:cost_anomaly_heading_desc'] = 'Daily scheduled task (<code>cost_anomaly_check</code>) that compares today\'s site-wide [[tutorshort]] spend against the rolling 7-day median. Emails the <code>spend_notify_emails</code> recipient list (falling back to site admins) when today exceeds the configured multiplier × median. Catches three failure modes the existing 80% / 95% / 100% spend-cap thresholds miss: (1) runaway course where the absolute ceiling isn\'t crossed but a single course suddenly drives 10x its usual volume, (2) accidental premium-tier enable, (3) provider misroute. Off by default; the in-[[tutorshort]] equivalent of the Redash query at <code>.drafts/sola-redash-cost-anomaly-2026-06-09.md</code>.';
$string['settings:cost_anomaly_enabled'] = 'Enable cost anomaly detector';
$string['settings:cost_anomaly_enabled_desc'] = 'When on, the daily scheduled task evaluates today\'s spend against the rolling 7-day median and emails admins on anomaly. The first 7 days after enabling produce an <code>insufficient_history</code> status (no historical baseline yet) and never emit an alert. Idempotent per day: a flag in <code>config_plugins</code> stops repeat emails if cron runs multiple times.';
$string['settings:cost_anomaly_multiplier'] = 'Anomaly multiplier';
$string['settings:cost_anomaly_multiplier_desc'] = 'Today\'s spend must exceed this multiplier × the 7-day median to trigger an alert. Default <code>2.0</code>. Lower to <code>1.5</code> for earlier warnings (more false positives during enrollment bursts). Raise to <code>3.0</code> if [[unishort]]\'s usage is bursty enough that 2x spikes are routine.';
$string['task:cost_anomaly_check'] = '[[tutorshort]] cost anomaly check (daily)';

// v6.9.7 — unanswered-question monitor.
$string['task:unanswered_check'] = '[[tutorshort]] unanswered-question check';
$string['settings:unanswered_check_enabled'] = 'Alert when questions go unanswered';
$string['settings:unanswered_check_enabled_desc'] = 'Email the spend-notification recipients when learners are asking [[tutorshort]] questions and not getting answers. The cost anomaly detector above only fires when spend goes <em>up</em>, so a provider that rejects every call costs nothing and raises no alert — that gap once hid a nine-day outage across ten courses. This watches the ratio of questions to answers instead, which falls to zero as soon as a provider breaks. Recipients come from the spend notification list; if that is empty, site administrators are used.';
$string['settings:unanswered_window_hours'] = 'Unanswered check window (hours)';
$string['settings:unanswered_window_hours_desc'] = 'How far back each run looks. Shorter reacts faster but needs enough traffic in the window to be meaningful.';
$string['settings:unanswered_min_questions'] = 'Minimum questions before alerting';
$string['settings:unanswered_min_questions_desc'] = 'A course is only judged once it has had at least this many questions in the window. Below it, a couple of learners closing the tab mid-answer looks the same as an outage.';
$string['settings:unanswered_min_answer_rate'] = 'Minimum answer rate';
$string['settings:unanswered_min_answer_rate_desc'] = 'Alert when the fraction of questions that received an answer falls below this. 0.5 catches a partial failure — one provider of several being down — rather than only a total one. Set to 0 to disable the rate test.';

// v4.2: courses_admin page.
$string['courses_admin:title']             = 'AI Course Assistant — Courses';
$string['courses_admin:lede']              = 'Enable or disable AI Assistant per course, manage Usability Testing, or run bulk actions across many courses.';
$string['courses_admin:back_to_analytics'] = '← Back to Analytics';
$string['courses_admin:plugin_settings']   = 'Plugin Settings';
$string['courses_admin:enabled_count']     = '{$a->enabled} of {$a->total} courses have AI Assistant enabled';
$string['courses_admin:search_placeholder'] = 'Search courses…';
$string['courses_admin:filter_status']     = 'AI Assistant status';
$string['courses_admin:filter_enabled']    = 'Enabled';
$string['courses_admin:filter_disabled']   = 'Disabled';
$string['courses_admin:filter_ut']         = 'Usability Testing';
$string['courses_admin:filter_ut_on']      = 'UT On';
$string['courses_admin:filter_ut_off']     = 'UT Off';
$string['courses_admin:filter_ut_inherit'] = 'UT Inherit';
$string['courses_admin:select_all']        = 'Select all';
$string['courses_admin:selected_zero']     = '(0 selected)';
$string['courses_admin:ai_assistant']      = 'AI Assistant';
$string['courses_admin:usability_testing'] = 'Usability Testing';
$string['courses_admin:enable']            = 'Enable';
$string['courses_admin:disable']           = 'Disable';
$string['courses_admin:inherit']           = 'Inherit';
$string['courses_admin:column_course']     = 'Course';
$string['courses_admin:column_has_data']   = 'Has Data';
$string['courses_admin:enabled']           = 'Enabled';
$string['courses_admin:disabled']          = 'Disabled';
$string['courses_admin:click_to_enable']   = 'Click to enable';
$string['courses_admin:click_to_disable']  = 'Click to disable';
$string['courses_admin:on']                = 'On';
$string['courses_admin:off']               = 'Off';
$string['courses_admin:global_on']         = 'Global: On';
$string['courses_admin:global_off']        = 'Global: Off';
$string['courses_admin:yes']               = 'Yes';
$string['courses_admin:no_courses']        = 'No visible courses on this site yet.';

// v4.2: anomaly digest scheduled task.
$string['task:run_anomaly_digest'] = 'Run [[tutorshort]] anomaly digest';

// v4.2.3: external resources (admin + per-course).
$string['settings:external_resources_heading']      = 'External resources';
$string['settings:external_resources_heading_desc'] = 'Optional opt-in: when on, [[tutorshort]] may include one or two links to reputable open educational resources alongside its course-grounded answer. Restricted to the allowlist below to keep recommendations defensible. Per-course override available on the course settings page. Default off.';
$string['settings:external_resources_enabled']      = 'Enable external resources (site-wide default)';
$string['settings:external_resources_enabled_desc'] = 'When on, [[tutorshort]] may suggest links to the allowlisted external resources. Per-course "force on" / "force off" overrides this. Default off.';
$string['settings:external_resources_allowlist']    = 'External resources allowlist';
$string['settings:external_resources_allowlist_desc'] = 'One resource per line, in the format "Display Name (domain)". [[tutorshort]] will only suggest links to these sites. Defaults to a small set of widely respected open-resource hosts; replace or extend as needed.';
$string['external_resources:title']      = 'External resources';
$string['external_resources:inherit']    = 'Inherit site default ({$a})';
$string['external_resources:force_on']   = 'Force on for this course';
$string['external_resources:force_off']  = 'Force off for this course';
$string['external_resources:on']         = 'on';
$string['external_resources:off']        = 'off';
$string['external_resources:toggle_help'] = 'When on, [[tutorshort]] may include up to two links to allowlisted open educational resources alongside its course-grounded answer. Course material always leads.';

// v4.3.0: real Redash push integration.
$string['settings:redash_base_url']           = 'Redash base URL';
$string['settings:redash_base_url_desc']      = 'Base URL of your Redash instance, e.g. https://redash.example.com. Required for the "Send to Redash" action in Learning Radar.';
$string['settings:redash_user_api_key']       = 'Redash user API key';
$string['settings:redash_user_api_key_desc']  = 'API key of a Redash user with permission to create queries against the chosen data source. Found under your Redash user profile. Different from the [[tutorshort]] Redash API key (which controls inbound auth on redash_export.php).';
$string['settings:redash_data_source_id']     = 'Redash data source ID';
$string['settings:redash_data_source_id_desc'] = 'Numeric id of the Redash JSON data source pointed at [[tutorshort]]\'s redash_export.php. Visible in the Redash data source URL after saving.';

// i18n batch appended by scripts/apply_i18n.py.
$string['settings:hidden_categories'] = 'Hidden course categories';
$string['settings:hidden_categories_desc'] = 'Comma-separated list of course category names or IDs where the assistant should not appear. Example: "Course Development, 42". The assistant is also automatically hidden when editing mode is turned on.';
$string['settings:provider_heading'] = 'AI Provider & Conversation';
$string['settings:provider_heading_desc'] = 'Configure the AI backend, model, and conversation behavior.';
$string['settings:claude_temperature_allow_prefixes'] = 'Claude models accepting temperature';
$string['settings:claude_temperature_allow_prefixes_desc'] = 'One model-name prefix per line. Anthropic models whose name starts with one of these still accept the <code>temperature</code> sampling parameter. Any Claude model NOT matching a prefix has temperature omitted (reasoning-class models since Opus 4.7 reject it with an HTTP 400). Leave blank to use the shipped default.';
$string['settings:max_tokens'] = 'Max Response Length (tokens)';
$string['settings:max_tokens_desc'] = 'Maximum number of tokens per AI response. Lower values produce shorter, faster responses. 512 = ~2-3 sentences, 1024 = ~1-2 paragraphs, 2048 = longer explanations. Set to 0 for no limit (provider default). Models that reason before answering (Gemini 2.5 and 3, GPT-5 and later, Claude 5.5) get extra room for their thinking on top of this number, so with thinking on a long answer can run to roughly three times it; with thinking off an answer is cut at exactly this number.';
$string['settings:reasoning_effort'] = 'Reasoning effort';
$string['settings:reasoning_effort_desc'] = 'How much models that reason before answering are asked to think. Applies to OpenAI reasoning models (GPT-5, GPT-6, o-series) as <code>reasoning_effort</code> to Gemini thinking models as a thinking budget, and to Claude Sonnet 5.5 and Opus 5.5 as effort (Off uses the lowest setting; Opus 5.5 cannot turn thinking off). Every reasoning model also gets room for its thinking on top of the response length above, so thinking can no longer cut an answer short. Low suits a tutor: answers arrive sooner and cost less. Off turns thinking off where the model allows it. Models without a reasoning control ignore this setting.';
$string['settings:reasoning_effort_off'] = 'Off (as little as the model allows)';
$string['settings:reasoning_effort_low'] = 'Low (recommended)';
$string['settings:reasoning_effort_medium'] = 'Medium';
$string['settings:reasoning_effort_high'] = 'High';
$string['settings:profile_update_interval'] = 'Student Profile Update Interval';
$string['settings:profile_update_interval_desc'] = 'After this many student messages in a course, the assistant generates (or refreshes) a learning profile summarizing the student\'s strengths, weaknesses, learning style, and interests. The profile is injected into the system prompt for personalized responses. Set to 0 to disable. Default: 10.';
$string['settings:enable_thinking'] = 'Extended Thinking (Claude only)';
$string['settings:enable_thinking_desc'] = 'Enable adaptive thinking for Claude models. Claude decides when and how much to reason through a problem before answering. Improves accuracy for complex questions but increases token usage and latency. Thinking content is not shown to students. Other providers ignore this setting.';
$string['settings:rag_sources_heading'] = 'RAG content sources';
$string['settings:rag_sources_heading_desc'] = 'Choose which course content types the RAG indexer extracts text from. Status indicators on the <a href="{$a}">RAG Admin page</a> show whether each extractor has what it needs (e.g. the pdftotext binary, Cloudflare allowlist) to run.';
$string['settings:rag_extract_pdf'] = 'Index PDF files (mod_resource)';
$string['settings:rag_extract_pdf_desc'] = 'Extract text from PDF uploads via the <code>pdftotext</code> binary (poppler). Auto-detects the binary path; override below if needed.';
$string['settings:rag_pdftotext_path'] = 'pdftotext binary path';
$string['settings:rag_pdftotext_path_desc'] = 'Leave blank to auto-detect (checks <code>/usr/bin/pdftotext</code>, <code>/usr/local/bin/pdftotext</code>, and <code>which pdftotext</code>). Set this only if your installation lives somewhere else.';
$string['settings:rag_extract_docx'] = 'Index DOCX files (mod_resource)';
$string['settings:rag_extract_docx_desc'] = 'Extract text from Word uploads via PHP ZipArchive. No external dependency required.';
$string['settings:rag_extract_pptx'] = 'Index PPTX files (mod_resource)';
$string['settings:rag_extract_pptx_desc'] = 'Extract text from modern PowerPoint uploads via PHP ZipArchive. Walks slide and speaker-note XML in deck order; no external dependency required. Legacy binary <code>.ppt</code> files are not supported — re-save those decks as <code>.pptx</code>.';
$string['settings:rag_extract_h5p'] = 'Index H5P content (mod_h5p)';
$string['settings:rag_extract_h5p_desc'] = 'Walk H5P content JSON and index every text-bearing field (questions, answers, feedback, descriptions). H5P content type metadata is broad; expect some false positives in edge cases.';
$string['settings:rag_extract_scorm'] = 'Index SCORM packages (mod_scorm)';
$string['settings:rag_extract_scorm_desc'] = 'Unzip SCORM packages and index <code>imsmanifest.xml</code>, any <code>.html</code> files, and Articulate Storyline content strings. <strong>Off by default</strong> because SCORM parses can be expensive. Max package size is controlled by <code>rag_scorm_max_mb</code>.';
$string['settings:rag_scorm_max_mb'] = 'Max SCORM package size to index (MB)';
$string['settings:rag_scorm_max_mb_desc'] = 'Skip SCORM packages larger than this to avoid excessive memory use.';
$string['settings:rag_fetch_transcripts'] = 'Fetch transcripts for embedded videos/interactives';
$string['settings:rag_fetch_transcripts_desc'] = 'Scan mod_page and mod_book content for embedded iframes (Synthesia, YouTube, Articulate, Genially) and fetch the companion transcript URL paired with each embed (searching both above and below the iframe). Requires outbound HTTPS from this server to the transcript host. <strong>Off by default</strong>; enable once the transcript host has allowlisted this server (e.g. Cloudflare IP Access Rule).';
$string['settings:rag_iframe_host_patterns'] = 'Iframe host patterns';
$string['settings:rag_iframe_host_patterns_desc'] = 'One regex per line matching an iframe <code>src</code> attribute. Each matching iframe is treated as an interactive embed whose transcript should be paired and indexed. Lines starting with <code>#</code> are comments.';
$string['settings:rag_transcript_url_pattern'] = 'Transcript URL pattern';
$string['settings:rag_transcript_url_pattern_desc'] = 'Regex that matches transcript anchor URLs. The indexer picks the nearest matching anchor (above or below) to each detected iframe and pairs them. Leave blank to disable transcript pairing.';
$string['settings:performance_heading'] = 'Performance';
$string['settings:performance_heading_desc'] = 'Control the amount of course content included in the AI prompt. Lower values mean faster responses but less context for the AI.';
$string['settings:max_content_per_resource'] = 'Max Content Per Resource (chars)';
$string['settings:max_content_per_resource_desc'] = 'Maximum characters of content extracted from each page or book chapter. Lower values reduce prompt size and speed up responses.';
$string['settings:max_total_content'] = 'Max Total Content (chars)';
$string['settings:max_total_content_desc'] = 'Maximum total characters of course content included in the system prompt. Lower values reduce prompt size and speed up responses.';
$string['settings:spend_guard_heading'] = 'Spend guard and optimizer';
$string['settings:spend_guard_heading_desc'] = 'Set LLM spend caps per period. When a cap is hit, [[tutorshort]] stops the requests that cap covers, or moves chat and voice to the first backup in your failover chain if one is set. Alert emails go out at 80%, 95% and 100% of a cap. See the <a href="{$a}">Token Cost page</a> for the current spend status and optimizer recommendations.';
$string['settings:spend_cap_period'] = 'Spend cap period';
$string['settings:spend_cap_period_desc'] = 'How often the spend cap resets. Calendar-aligned: monthly starts on the 1st of the month, weekly on Monday, daily at midnight.';
$string['settings:spend_cap_site'] = 'Site-wide spend cap (USD)';
$string['settings:spend_cap_site_desc'] = 'Fallback USD cap for the current period. It\'s not a site total. A learner\'s chat or quiz request is checked against that one course\'s spend, and this cap applies only to a course with no cap of its own, no Chat cap and no default per-course cap. Requests with no course, such as Learning Radar, are checked against site-wide chat spend, and voice and RAG (embedding and rerank) against their own site-wide spend, unless the Chat, Voice or RAG cap below is set. The Token Cost page also compares it with the whole site\'s spend, for information only. <code>0</code> = unlimited.';
$string['settings:spend_cap_chat'] = 'Chat cap (USD)';
$string['settings:spend_cap_chat_desc'] = 'Cap on chat and quiz spend, checked for each course on its own. A request with no course, such as Learning Radar, is checked against site-wide chat spend. A course\'s own cap replaces this one. <code>0</code> = not set: the default per-course cap applies, then the site-wide cap.';
$string['settings:spend_cap_voice'] = 'Voice cap (USD)';
$string['settings:spend_cap_voice_desc'] = 'Cap for Voice (Realtime + TTS + STT). Voice is usually the biggest line item — cap it first.';
$string['settings:spend_cap_rag'] = 'RAG cap (USD)';
$string['settings:spend_cap_rag_desc'] = 'Cap on site-wide RAG spend: embedding calls (when courses are indexed and when a question is searched) and reranking. When it\'s reached, indexing stops and searches return no passages until the period resets. <code>0</code> = use the site-wide cap.';
$string['settings:spend_cap_analytics'] = 'Analytics cap (USD)';
$string['settings:spend_cap_analytics_desc'] = 'Not enforced. No request is stopped by this cap: Learning Radar queries are checked against the Chat cap. The value only sets the cap shown on the Analytics line of the Token Cost page.';
$string['settings:spend_failover_chain'] = 'Failover chain';
$string['settings:spend_failover_chain_desc'] = 'The backup providers [[tutorshort]] can switch to. One entry per line, format <code>capability:label</code>, where capability is <code>chat</code> or <code>voice</code>. Labels refer to entries in Providers and keys (for <code>chat</code>) or Voice providers (for <code>voice</code>). When a spend cap is hit, chat moves to the first <code>chat</code> line that has a provider with a key, using that row\'s own model and base URL, and stays there for the rest of the period; voice moves to the first <code>voice</code> line. Later <code>chat</code> lines matter only when per-call failover is on, which tries them in order. Lines starting with <code>#</code> are comments. Example:<br><code>chat:claude-haiku<br>chat:ollama-local<br>voice:openai-prod</code>';
$string['settings:failover_per_call_enabled'] = 'Per-call failover (v5.5.0)';
$string['settings:failover_per_call_enabled_desc'] = 'When on, every chat call wraps the primary provider in a failover-chain decorator. On per-call timeout or 5xx error, [[tutorshort]] rotates to the next entry in <strong>Failover chain</strong> above and opens a 15-minute circuit on the failing provider. Emits an audit row (<code>failover_fallthrough</code>) on every fall-through; open the Audit log from the quick links at the top of these settings after enabling to verify the chain is healthy. Off by default; turn on once the chain has been validated and your institution has confirmed the required data-processing terms are in place for every provider on it.';
$string['settings:failover_timeout_chat'] = 'Per-call failover: chat timeout (seconds)';
$string['settings:failover_timeout_chat_desc'] = 'How long to wait for the first token from a chat provider before falling through. Default 8s. Lower values fall over faster on slow providers at the cost of false-positives on temporarily-slow requests; higher values keep the chain on the primary longer. Only consulted when <strong>Per-call failover</strong> is on.';
$string['settings:spend_notify_emails'] = 'Spend alert recipients';
$string['settings:spend_notify_emails_desc'] = 'Comma-separated email addresses to notify at 80%, 95%, and 100% of the cap. Leave blank to notify all site admins.';
$string['settings:opt_cost_weight'] = 'Optimizer: cost weight';
$string['settings:opt_cost_weight_desc'] = 'How much the optimizer prioritizes cost when ranking providers. 0.0 ignores cost, 1.0 optimizes purely for cost. Must sum with quality weight.';
$string['settings:opt_quality_weight'] = 'Optimizer: quality weight';
$string['settings:opt_quality_weight_desc'] = 'How much the optimizer prioritizes student satisfaction (thumbs-up rate) when ranking providers. 0.0 ignores quality.';
$string['settings:inactivity_reminder_enabled'] = 'Inactivity Reminders';
$string['settings:inactivity_reminder_enabled_desc'] = 'Send a weekly email to students who have not accessed their course in the configured number of days.';
$string['settings:inactivity_threshold_days'] = 'Inactivity Threshold (days)';
$string['settings:inactivity_threshold_days_desc'] = 'Number of days of inactivity before sending a reminder email.';
$string['settings:voice_providers_heading'] = 'Voice providers (Realtime, TTS, STT)';
$string['settings:voice_providers_heading_desc'] = 'Configure one or more voice API providers. These settings are independent of the chat provider above and the RAG embedding provider. Voice has its own provider list because only OpenAI and xAI currently expose WebSocket Realtime, TTS, and STT endpoints. Use the dropdowns below to choose which registered provider drives each capability. If no rows are defined, the legacy single-key fallback (the OpenAI key above, whether pasted or chosen from a provider row, or the primary OpenAI key) is used. A site running Together AI / Anthropic / DeepSeek / Gemini / Mistral for chat must configure at least one row here for voice to work. Adding an OpenAI or xAI key here also turns on the speak button, the Conversation Practice chip (for courses that enable it) and the speech-to-text fallback, even when Voice Mode is off.';
$string['settings:voice_active_realtime'] = 'Active Realtime provider';
$string['settings:voice_active_realtime_desc'] = 'Which configured voice provider handles Realtime Voice Agent sessions.';
$string['settings:gemini_live_enabled'] = 'Allow Gemini Live for voice mode';
$string['settings:gemini_live_enabled_desc'] = 'Lets a gemini row in Voice providers run live, two-way voice mode through Google\'s Gemini Live API, with an animated avatar that follows the voice. Off by default. After turning it on, save, then pick the gemini row as the Active Realtime provider (Voice Mode must be on too). What it sends: the learner\'s microphone audio and the course context in the system instruction go to Google. What it costs: Google bills a live session for as long as it is open, roughly $0.70 to $1.40 per hour of conversation (third-party estimates, not checked against Google\'s price list), which is why the limits below exist. The site key never reaches the browser: each session gets a single-use token that stops working shortly after the session limit. If live voice can\'t start, learners get the regular voice mode instead.';
$string['settings:gemini_live_model'] = 'Gemini Live model';
$string['settings:gemini_live_model_desc'] = 'Leave blank to use the default from the voice model catalog ({$a}). A Realtime model typed on the gemini row in Voice providers wins over this. A model Google has shut down is replaced by its successor when a session starts. Lowercase model ids only.';
$string['settings:gemini_live_max_session_minutes'] = 'Longest Gemini Live session (minutes)';
$string['settings:gemini_live_max_session_minutes_desc'] = 'A live session ends at this length, and its token stops working 30 seconds later, so the limit holds even if someone changes the page in their browser. 1 to 30. At the rough rate above, a 10-minute session costs about $0.12 to $0.23.';
$string['settings:gemini_live_idle_seconds'] = 'Stop listening in Gemini Live after silence (seconds)';
$string['settings:gemini_live_idle_seconds_desc'] = 'A Gemini Live session in which nobody has spoken for this long stops listening and ends, so an open microphone doesn\'t keep running up the bill. The learner taps Resume to carry on. Default 5, 3 to 600. Before 8.3.1 the default was 90; a site that still had exactly 90 moved to 5 when it upgraded.';
$string['settings:voice_idle_seconds'] = 'Stop listening in other voice modes after silence (seconds)';
$string['settings:voice_idle_seconds_desc'] = 'Every voice mode except Gemini Live (OpenAI and xAI realtime, and the regular voice mode that listens, thinks and speaks) stops listening when nobody has spoken for this long, and the learner taps Resume to carry on. Default 10, 5 to 600. The limit is enforced in the learner\'s browser.';
$string['voice:idle_stopped'] = 'Stopped listening to save credits. Tap Resume when you are ready.';
$string['voice:resume'] = 'Resume';
$string['voice:resume_aria'] = 'Resume voice conversation';
$string['settings:gemini_live_daily_minutes'] = 'Gemini Live minutes per learner per day';
$string['settings:gemini_live_daily_minutes_desc'] = 'Counted on the server, from midnight in the server\'s time zone. A session the browser never reports counts its full length, and a new session is cut short to fit what is left. 0 means no daily limit. 0 to 600.';
$string['realtime:err_gemini_daily_cap'] = 'You\'ve used today\'s live voice time. Try again tomorrow, or use regular voice mode.';
$string['realtime:err_gemini_unavailable'] = 'Live voice couldn\'t start right now.';
$string['realtime:err_answer_safety'] = 'Live voice is not available in this course. Use the regular voice mode or chat instead.';
$string['talking_avatar:answer_safety'] = 'The talking avatar is not available in this course. Use chat or voice mode instead.';
$string['realtime:err_gemini_model'] = 'The Gemini Live model setting isn\'t a valid model id.';
$string['settings:voice_active_tts'] = 'Active TTS provider';
$string['settings:voice_active_tts_desc'] = 'Which configured voice provider handles text-to-speech playback of AI responses.';
$string['settings:voice_active_stt'] = 'Active STT provider';
$string['settings:voice_active_stt_desc'] = 'Which provider handles speech-to-text transcription of student audio. Leave blank to prefer the selfhosted Whisper server when one is configured below, falling back to the first voice provider row or the legacy key.';
$string['settings:stt_selfhosted_enabled'] = 'Enable self-hosted transcription';
$string['settings:stt_selfhosted_enabled_desc'] = 'Use the self-hosted Whisper server below as the speech-to-text path for voice input and Soapbox. Requires a server URL below. When off, transcription falls back to the hosted (OpenAI Whisper) or in-browser path even if a URL is set.';
$string['settings:stt_selfhosted_warm'] = 'Pre-warm on Soapbox record start';
$string['settings:stt_selfhosted_warm_desc'] = 'When on, starting a Soapbox recording sends a lightweight, best-effort "warm-up" ping to the self-hosted transcription server so a scale-to-zero host (e.g. Cloud Run) boots while the student is still recording — hiding the cold-start delay from the transcription that runs on submit. No effect unless a self-hosted server URL is set above. Off by default.';
$string['settings:voice_tab_enabled'] = 'Enable Voice Tab';
$string['settings:voice_tab_enabled_desc'] = 'Show the Voice tab in the bottom navigation bar. When disabled, students only see Chat and Notes tabs. Voice features (Conversation Practice, Pronunciation Practice) can still be accessed via conversation starters if enabled separately.';
$string['settings:soapbox_heading'] = 'Soapbox';
$string['settings:soapbox_heading_desc'] = 'Spoken-presentation practice: how recordings are transcribed and the rubric they are scored against. Turn Soapbox on per course with the Soapbox pedagogy toggle in the Pedagogy section.';
$string['settings:soapbox_deprecated_inuse'] = 'Soapbox is deprecated. It\'s being replaced by PresenterAI, a separate Moodle activity plugin that does everything Soapbox does, appears in the activity chooser, and lets you choose between an S3 bucket and Moodle\'s own file storage, and between Moodle core AI and Claude, OpenAI or Gemini configured directly. PresenterAI 0.5.0 can import Soapbox assignments, attempts, transcripts and scores, one course at a time. Until a course is imported, nothing changes for it: its assignments, recordings, transcripts, scores and feedback are untouched and the retention setting applies as before. The daily cleanup task still runs, but it skips every recording PresenterAI\'s importer holds, and Soapbox refuses to delete an assignment while PresenterAI holds any of its recordings. The code is scheduled for removal in v8.0.0, and no release will remove it until the import has been proved on the sites that need it. The database tables are dropped separately and later, because Soapbox writes no gradebook entry, so these tables are the only copy of a learner\'s presentation record. What to do: stop building new courses on Soapbox, install PresenterAI alongside it and use it for new work, and move existing courses one at a time with the importer when you\'re ready. Your learners don\'t need to be told anything until a course is moved.';
$string['settings:soapbox_deprecated_off'] = 'Soapbox is deprecated and is not switched on anywhere on this site. Leave it off. It is being replaced by PresenterAI, a separate Moodle activity plugin that does the same job with a choice of storage and AI provider. The code is scheduled for removal in v8.0.0.';
$string['settings:soapbox_max_seconds'] = 'Soapbox max recording length (seconds)';
$string['settings:soapbox_max_seconds_desc'] = 'Hard ceiling on any assignment\'s recording length. Instructors may set a shorter range. Default 720 (12 minutes).';
$string['settings:soapbox_max_recordings'] = 'Soapbox max recordings per student per assignment';
$string['settings:soapbox_max_recordings_desc'] = 'Hard ceiling on how many recordings a student may make for one assignment, regardless of the per-assignment attempts setting. Default 3.';
$string['settings:soapbox_retention_days'] = 'Soapbox recording retention (days)';
$string['settings:soapbox_retention_days_desc'] = 'How long a recording is stored before automatic deletion; the transcript, score, and feedback are kept. Clamped to 1 to 28 days. Shorter is better data minimization. Default 7.';
$string['settings:soapbox_video_quality'] = 'Soapbox video quality';
$string['settings:soapbox_video_quality_desc'] = 'Recording resolution and bitrate. This is the main cost and bandwidth lever; a talking-head presenter is legible at Standard. Low suits weak connections; High only when visual detail matters.';
$string['settings:soapbox_storage_bucket'] = 'Soapbox storage bucket';
$string['settings:soapbox_storage_bucket_desc'] = 'S3 bucket for recordings. Default: the shared archive bucket.';
$string['settings:soapbox_storage_region'] = 'Soapbox storage region';
$string['settings:soapbox_storage_region_desc'] = 'AWS region of the bucket, e.g. us-east-1.';
$string['settings:soapbox_storage_prefix'] = 'Soapbox storage key prefix';
$string['settings:soapbox_storage_prefix_desc'] = 'Key prefix within the bucket. Recordings are stored under this path so a lifecycle rule can target them.';
$string['settings:soapbox_storage_key'] = 'Soapbox storage access key ID';
$string['settings:soapbox_storage_key_desc'] = 'Access key ID for an IAM principal limited to PutObject/GetObject/DeleteObject on the prefix above.';
$string['settings:soapbox_storage_secret'] = 'Soapbox storage secret access key';
$string['settings:soapbox_storage_secret_desc'] = 'Secret access key for the access key ID above.';
$string['settings:survey_heading'] = 'Student Survey';
$string['settings:survey_heading_desc'] = 'Configure the in-chat student experience survey. <a href="{$a}" class="btn btn-sm btn-outline-primary ml-2">Edit Survey Questions &rarr;</a>';
$string['settings:survey_enabled'] = 'Enable surveys';
$string['settings:survey_enabled_desc'] = 'When enabled, students will be offered a survey about their AI tutor experience.';
$string['settings:survey_trigger_messages'] = 'Trigger after N messages';
$string['settings:survey_trigger_messages_desc'] = 'Show the survey prompt after the student has sent this many messages in a course. Set to 0 to only show via manual trigger.';
$string['settings:survey_frequency'] = 'Survey frequency per user';
$string['settings:survey_frequency_desc'] = 'How often a student can be prompted to take the survey in each course.';
$string['settings:rubric_heading'] = 'Practice Scoring Rubrics';
$string['settings:rubric_heading_desc'] = 'Configure scoring rubrics for conversation and pronunciation practice sessions. Students receive AI-generated scores and feedback when a practice session ends. <a href="{$a}" class="btn btn-sm btn-outline-primary ml-2">Edit Rubrics &rarr;</a>';
$string['settings:practice_scoring_enabled'] = 'Enable practice scoring';
$string['settings:practice_scoring_enabled_desc'] = 'When enabled, students receive a score card with per-criterion ratings and feedback after conversation and pronunciation practice sessions.';
$string['settings:usertesting_heading'] = 'Usability Testing';
$string['settings:usertesting_heading_desc'] = 'In-widget usability testing with task-based evaluation. Students complete tasks inside the assistant and rate their experience. Results appear in the analytics dashboard.';
$string['settings:usertesting_enabled'] = 'Enable Usability Testing';
$string['settings:usertesting_enabled_desc'] = 'Show the "Usability Testing" link in the widget footer. When enabled, students can access testing tasks.';
$string['settings:usertesting_external_url'] = 'External form URL (Option C)';
$string['settings:usertesting_external_url_desc'] = 'Optional: an external form URL (e.g. Google Forms, Typeform). Use placeholders: {{userid}}, {{courseid}}, {{messages}}, {{session_minutes}}. If set, clicking "Usability Testing" opens this URL with context filled in. Leave blank to use the in-widget testing panel only.';
$string['settings:footer_links_heading'] = 'Footer Links';
$string['settings:footer_links_heading_desc'] = 'Customize the links shown at the bottom of the assistant: an optional "explore courses" link below the Feedback link, and the wording of the Feedback link and its panel.';
$string['settings:footer_courses_text'] = 'Courses link text';
$string['settings:footer_courses_text_desc'] = 'Text for a link shown below the Feedback link. Leave blank to hide the link entirely.';
$string['settings:footer_courses_url'] = 'Courses link URL';
$string['settings:footer_courses_url_desc'] = 'Destination for the courses link (opens in a new tab). The link is hidden if this is blank.';
$string['settings:feedback_link_label'] = 'Feedback link label';
$string['settings:feedback_link_label_desc'] = 'Override the footer Feedback link text, e.g. "Send feedback about [[tutorshort]] to the IT team". Leave blank to use the default translated "Feedback" label.';
$string['settings:feedback_panel_intro'] = 'Feedback panel intro';
$string['settings:feedback_panel_intro_desc'] = 'Intro line shown at the top of the feedback panel. Clarifies where feedback goes. Leave blank for no intro line.';
$string['settings:quiz_provider'] = 'Quiz coach provider';
$string['settings:quiz_provider_desc'] = 'Provider id (e.g. <code>claude</code>, <code>openai</code>) for quiz generation. Must match a row in Providers and keys. Leave blank to use the chat provider.';
$string['settings:quiz_model'] = 'Quiz coach model';
$string['settings:quiz_model_desc'] = 'Model name for quiz generation, e.g. <code>claude-haiku-4-5</code>. Both this and the provider must be set for the override to apply.';
$string['settings:branding_heading'] = 'Branding';
$string['settings:branding_heading_desc'] = 'Customize the assistant name and appearance.';
$string['settings:institution_short_name'] = 'Institution Short Name';
$string['settings:institution_short_name_desc'] = 'Abbreviated institution name for compact UI elements (e.g. "State U"). Leave empty to use the site short name.';
$string['settings:display_name'] = 'Assistant Display Name';
$string['settings:display_name_desc'] = 'Full name of the AI assistant shown in greetings and the welcome screen (e.g. "Online Learning Assistant"). Leave empty for a generic name.';
$string['settings:short_name'] = 'Assistant Short Name';
$string['settings:short_name_desc'] = 'Short name shown in the header bar and compact UI elements (e.g. "Assistant").';
$string['settings:welcome_message'] = 'Welcome Screen Message';
$string['settings:welcome_message_desc'] = 'Message shown on the first-visit welcome screen. Use <code>{{firstname}}</code> for the student\'s first name and <code>{{coursename}}</code> for the course name. Leave blank for the default.';
$string['settings:chat_greeting'] = 'Chat Greeting';
$string['settings:chat_greeting_desc'] = 'Greeting message shown when the chat window opens. Use <code>{{firstname}}</code> for the student\'s first name and <code>{{coursename}}</code> for the course name. Leave blank for the default.';
$string['settings:customavatars'] = 'Custom avatars';
$string['settings:customavatars_desc'] = 'Upload square PNG or SVG images here to add them to the avatar dropdown above. Each uploaded file becomes a selectable default (prefixed "Custom:"). Remove a file from this list to remove it from the dropdown. Tip: 256×256 PNG works well for Retina displays.';
$string['settings:anomaly_digest_heading'] = 'Learning Radar — anomaly digest';
$string['settings:anomaly_digest_heading_desc'] = 'Daily check that compares rolling windows of negative ratings, token spend, and integrity flags. When a metric exceeds the configured threshold, a digest is sent to the configured channels. For per-query scheduled reports, use the Schedules panel on the [[tutorshort]] Analytics page.';
$string['settings:anomaly_digest_enabled'] = 'Enable anomaly digest';
$string['settings:anomaly_digest_enabled_desc'] = 'Run the daily anomaly digest task. Quiet by default — only fires when a metric crosses the threshold.';
$string['settings:anomaly_digest_threshold_pct'] = 'Alert threshold (%)';
$string['settings:anomaly_digest_threshold_pct_desc'] = 'Percent change between the recent and prior window that triggers an alert. Default: 50.';
// v7.2.0 (CONTRIB-10574 #205): settings-page interface text, previously written
// as hardcoded English literals inside settings.php and therefore untranslatable.
$string['settingspage:token_analytics_title'] = 'Token Cost & Analytics';
$string['settingspage:token_analytics_link'] = 'View Token Analytics';
$string['settingspage:token_analytics_blurb'] = 'Monitor token usage and costs across courses and providers.';
$string['settingspage:analytics_title'] = 'Analytics Dashboard';
$string['settingspage:analytics_link'] = 'View Analytics Dashboard';
$string['settingspage:reset_prompt_template'] = 'Reset to default template';
$string['settingspage:rag_explainer'] = 'RAG (Retrieval-Augmented Generation) indexes your course content and retrieves relevant passages when students ask questions, so the AI can give answers grounded in your materials. Requires an embedding API key (OpenAI recommended). After enabling, use the RAG Admin page to index courses.';
$string['settingspage:realtime_explainer'] = 'Realtime Voice Mode enables live, two-way spoken conversations between students and the AI using OpenAI\'s Realtime API. This is different from standard text-to-speech (TTS), which reads AI responses aloud. Realtime Voice requires a separate API key and is billed per minute of audio. Once enabled globally, you can toggle it per course in each course\'s settings page.';
$string['settings:money_nonnegative_invalid'] = 'Enter an amount of 0 or more, using at most two decimal places (for example 25 or 25.50).';
$string['settings:anomaly_digest_floor_usd'] = 'Anomaly digest: minimum spend to alert on (USD)';
$string['settings:anomaly_digest_floor_usd_desc'] = 'Suppress the token-spend alert when the last 24 hours cost less than this, however large the percentage jump. A percentage on a small base is noise: doubling from $1 to $2 clears any threshold and means nothing. Set this to a daily figure you would actually want waking you. 0 disables the floor and alerts on percentage alone. If any spend in the window comes from a model with no rate-card entry it cannot be priced, and the alert is sent regardless -- an unrecognized model in the mix is itself worth seeing.';
$string['settings:anomaly_digest_recipient_email'] = 'Recipient email';
$string['settings:anomaly_digest_recipient_email_desc'] = 'Email address that receives the anomaly digest. Leave blank to use the site admin.';
$string['settings:anomaly_digest_slack_webhook'] = 'Slack incoming webhook URL';
$string['settings:anomaly_digest_slack_webhook_desc'] = 'Optional Slack incoming webhook URL. The digest is posted as a Slack block message.';
$string['settings:anomaly_digest_teams_webhook'] = 'Microsoft Teams incoming webhook URL';
$string['settings:anomaly_digest_teams_webhook_desc'] = 'Optional Teams incoming webhook URL. The digest is posted as an Office 365 connector card.';

// Learning Radar printable report (v7.0.1: extracted from radar_export.php).
$string['radar_report:title'] = '[[tutorshort]] Learning Radar report';
$string['radar_report:print'] = 'Print / save as PDF';
$string['radar_report:generated'] = 'Generated {$a}';
$string['radar_report:query'] = 'Query';
$string['radar_report:response'] = 'Response';
$string['radar_report:privacy_note'] = 'All student data in this report is anonymized. Do not share publicly.';

// v7.0.1 (I18N001/I18N003): user-visible text extracted from the admin
// diagnostic pages prompt_playground.php, provider_benchmark.php and
// course_settings.php, where it was hardcoded English and untranslatable.
$string['prompt_playground:pagetitle'] = '[[tutorshort]] Prompt Playground';
$string['prompt_playground:intro'] = 'Assemble the system prompt and inspect the result. Two modes: (1) enter a <strong>test question</strong> to run the REAL retriever and see exactly which chunks it selects for that question, with relevance scores — the way to verify chunk selection; or (2) paste your own passages to simulate retrieved chunks. Pick a course (and optionally a current-page course-module id), then assemble. You see the chunks chosen, the exact prompt the model would receive, and the per-section size breakdown. Nothing is sent to any AI provider, and it assembles as you (an admin), so no learner data is exposed.';
$string['prompt_playground:label_courseid'] = '<strong>Course id</strong>';
$string['prompt_playground:label_pageid'] = '<strong>Current page cmid</strong> (optional)';
$string['prompt_playground:label_query'] = '<strong>Test question (live RAG retrieval)</strong> (optional — enter a learner question to run the real retriever and see the top chunks it selects, with scores; when set, these are used instead of the pasted chunks below)';
$string['prompt_playground:label_chunks'] = '<strong>Simulated retrieved chunks</strong> (used only when no test question above; separate chunks with a line containing only <code>---</code>; leave both empty to assemble with RAG off)';
$string['prompt_playground:assemble'] = 'Assemble prompt';
$string['prompt_playground:live_retrieval'] = 'Live RAG retrieval';
$string['prompt_playground:question'] = 'Question: <em>{$a}</em>';
$string['prompt_playground:retrieval_failed'] = 'Retrieval failed: {$a} (RAG must be enabled for the course and the course indexed).';
$string['prompt_playground:no_chunks'] = 'No chunks cleared the relevance floor for this question — an off-topic question, or the course is not indexed. The prompt below falls back to the page-and-structure behavior.';
$string['prompt_playground:selected_chunks'] = 'Selected <strong>{$a}</strong> chunk(s), ranked by relevance:';
$string['prompt_playground:col_score'] = 'Score';
$string['prompt_playground:col_type'] = 'Type';
$string['prompt_playground:col_content'] = 'Content';
$string['prompt_playground:score_na'] = 'n/a';
$string['prompt_playground:result'] = 'Result';
$string['prompt_playground:result_summary'] = '{$a->mode} chunks fed to the prompt: <strong>{$a->chunks}</strong>. Assembled prompt: <strong>{$a->chars}</strong> chars (~{$a->tokens} tokens).';
$string['prompt_playground:mode_live'] = 'Live-retrieved';
$string['prompt_playground:mode_simulated'] = 'Simulated';
$string['prompt_playground:breakdown'] = 'Per-section breakdown';
$string['prompt_playground:assembled'] = 'Assembled system prompt';
$string['prompt_playground:assemble_failed'] = 'Could not assemble the prompt: {$a} (check the course id exists).';

$string['benchmark:runnow'] = 'Run benchmark now';
$string['benchmark:rerun'] = 'Re-run benchmark';
$string['benchmark:export_markdown'] = 'Export Markdown';
$string['benchmark:export_csv'] = 'Export CSV';
$string['benchmark:export_json'] = 'Export JSON';
$string['benchmark:norun'] = 'No benchmark has been run yet. Click the button above to run.';
$string['benchmark:lastrun'] = 'Last run: {$a}';

$string['coursesettings:back_to_course'] = 'Back to course';
$string['coursesettings:course_analytics'] = 'Course analytics';
$string['coursesettings:how_it_works'] = 'How course settings work:';
$string['coursesettings:how_it_works_desc'] = 'Settings configured here override the global defaults for this course only. Leave a field blank to use the global setting. Changes here do not affect other courses.';
$string['coursesettings:systemprompt_hint'] = 'Leave blank to use the global default. Or customize for this course only.';
$string['coursesettings:reset_prompt'] = 'Reset to default';
$string['coursesettings:reset_prompt_title'] = 'Replace with the global default template';
$string['coursesettings:reset_prompt_confirm'] = 'Replace the system prompt with the global default template? Any course-specific edits will be lost.';
$string['coursesettings:english_lock_heading'] = 'English Lock (ELL Courses)';
$string['coursesettings:english_lock'] = 'English Lock';
$string['coursesettings:english_lock_desc'] = 'Force [[tutorshort]] to always respond in English for this course, regardless of the student\'s language preference. Ideal for English language learning courses where students should practice reading and writing in English.';
$string['coursesettings:english_lock_toggle'] = 'Always respond in English';
$string['coursesettings:english_lock_help'] = 'When enabled, [[tutorshort]] will respond in English even if the student writes in another language. The student\'s language preference in their settings panel will be overridden.';
$string['coursesettings:voice_tab'] = 'Voice Tab';
$string['coursesettings:voice_tab_desc'] = 'Control the Voice Tab (settings panel voice options) for this course. By default it inherits the global setting (currently {$a}).';
$string['coursesettings:voice_tab_help'] = 'Override the global Voice Tab setting for this course only.';
$string['coursesettings:auto_open_heading'] = 'Auto-open on first visit';
$string['coursesettings:auto_open'] = 'Auto-open';
$string['coursesettings:auto_open_desc'] = 'Control whether the [[tutorshort]] drawer opens automatically the first time a student lands on this course. First-visit state is tracked per course in the student\'s browser via localStorage. By default this course inherits the global setting (currently {$a}).';
$string['coursesettings:auto_open_help'] = 'Override the global Auto-open setting for this course only.';
$string['coursesettings:inherit_global'] = 'Inherit global ({$a})';
$string['coursesettings:force_on'] = 'Force on';
$string['coursesettings:force_off'] = 'Force off';
$string['coursesettings:state_enabled'] = 'enabled';
$string['coursesettings:state_disabled'] = 'disabled';
$string['coursesettings:more_options'] = 'More options';

// ── v7.0.1 (I18N001): strings extracted from admin/learner pages that had
// hardcoded English — rag_admin.php, admin_user_data.php, rubric_admin.php and
// the redash_export.php JSON error payloads.
$string['ragadmin:nothing_embedded_all'] = 'Nothing was embedded — first error: {$a} Check the embedding provider and API key in Settings.';
$string['ragadmin:indexing_failed'] = 'Indexing could not run: {$a} — check the embedding provider and API key in Settings.';
$string['ragadmin:no_chunks_embedded'] = 'No chunks were embedded — first error: {$a} (most often the embedding API key or provider). The existing index was left untouched.';
$string['ragadmin:no_extractable_content'] = 'No extractable content was found in this course (no pages, books, or supported files).';
$string['ragadmin:content_sources'] = 'Content sources';
$string['ragadmin:content_sources_desc'] = 'Each row shows a content type the RAG indexer can extract text from, and whether it is currently enabled and ready to run. Open <a href="{$a}">Settings</a> to change any of them.';
$string['ragadmin:badge_ready'] = 'Ready';
$string['ragadmin:badge_off'] = 'Off';
$string['ragadmin:src_disabled'] = 'Disabled in settings.';
$string['ragadmin:src_embedding'] = 'Embedding provider (required for RAG)';
$string['ragadmin:src_embedding_provider'] = 'Provider: <code>{$a}</code>.';
$string['ragadmin:src_embedding_model'] = 'Model: <code>{$a}</code>.';
$string['ragadmin:src_embedding_keyset'] = 'API key set.';
$string['ragadmin:src_embedding_nokey'] = 'No key required (local provider).';
$string['ragadmin:src_embedding_missingkey'] = 'Provider <code>{$a}</code> needs an API key, but none is set. Paste it in the Embedding key field in Settings, or pick a provider row in Embedding key source — without it every embedding call fails and a reindex produces zero chunks.';
$string['ragadmin:src_pdf'] = 'PDF (mod_resource)';
$string['ragadmin:src_pdf_ok'] = 'On. pdftotext binary found.';
$string['ragadmin:src_pdf_missing'] = 'On, but the pdftotext binary was not found. Install poppler-utils (apt: <code>poppler-utils</code>; brew: <code>poppler</code>) or set the path in settings.';
$string['ragadmin:src_docx'] = 'DOCX (mod_resource)';
$string['ragadmin:src_docx_ok'] = 'On. Uses native PHP ZipArchive, no external dependency.';
$string['ragadmin:src_pptx'] = 'PPTX (mod_resource)';
$string['ragadmin:src_pptx_ok'] = 'On. Uses native PHP ZipArchive, no external dependency. Walks slide and speaker-note XML. (Legacy binary .ppt is not supported; re-save as .pptx.)';
$string['ragadmin:src_h5p'] = 'H5P content';
$string['ragadmin:src_h5p_ok'] = 'On. Walks content JSON for text fields.';
$string['ragadmin:src_scorm'] = 'SCORM packages';
$string['ragadmin:src_scorm_ok'] = 'On. Maximum package size {$a} MB.';
$string['ragadmin:src_scorm_off'] = 'Off by default. Enable in settings to index Articulate Storyline and other packaged content.';
$string['ragadmin:src_transcripts'] = 'Embedded video / interactive transcripts';
$string['ragadmin:src_transcripts_ok'] = 'On. Scans pages and books for Synthesia, YouTube, Articulate, and Genially iframes; pairs each with the closest transcript link (above or below).';
$string['ragadmin:src_transcripts_off'] = 'Off. Enable in settings once the transcript host has allowlisted this server.';
$string['admin:user_data:col_table'] = 'Table';
$string['admin:user_data:col_rows'] = 'Rows for this user';
$string['admin:user_data:total'] = 'Total';
$string['admin:user_data:idlabel'] = 'id {$a}';
$string['rubric_admin:title_course'] = 'Practice scoring rubric editor: {$a}';
$string['rubric_admin:title_global'] = 'Practice scoring rubric editor: global default';
$string['rubric_admin:err_invalid_criteria'] = 'Criteria data is invalid or empty.';
$string['rubric_admin:err_no_criteria'] = 'No valid criteria after cleaning.';
$string['rubric_admin:err_duplicate_names'] = 'Two criteria are named "{$a}" once case and spacing are ignored. Scoring matches criteria by that normalised name, so one row would silently shadow the other. Rename one of them.';
$string['rubric_admin:saved_updated'] = 'Rubric updated.';
$string['rubric_admin:saved_created'] = 'Rubric created.';
$string['rubric_admin:reset_course_done'] = 'Course rubric removed. The global default will be used.';
$string['rubric_admin:reset_global_done'] = 'Global rubric reset to defaults.';
$string['rubric_admin:rubric_title_conversation'] = 'Conversation Practice Rubric';
$string['rubric_admin:rubric_title_pronunciation'] = 'Pronunciation Practice Rubric';
$string['rubric_admin:rubric_title_speech'] = 'Speech Practice Rubric';
$string['rubric_admin:analytics_link'] = 'Analytics dashboard';
$string['rubric_admin:scope_label'] = 'Editing rubric for:';
$string['rubric_admin:scope_global'] = 'Global default (all courses)';
$string['rubric_admin:tab_conversation'] = 'Conversation practice';
$string['rubric_admin:tab_pronunciation'] = 'Pronunciation practice';
$string['rubric_admin:tab_speech'] = 'Soapbox speech';

// Rubric admin - video rubric type (v7.5.1).
$string['rubric_admin:tab_video']            = 'Soapbox video';
$string['rubric_admin:rubric_title_video']   = 'Soapbox Video Rubric';
$string['rubric_admin:needs_video']          = 'Needs video';
$string['rubric_admin:needs_video_help']     = 'This criterion is skipped, and left out of the score, when an attempt has no usable video.';
$string['rubric_admin:needs_video_aria']     = 'This criterion requires video evidence';
$string['rubric_admin:preview_conditional']  = 'Scored only when video is available';
$string['rubric_admin:preview_total_novideo'] = 'Total without video: {$a}';
$string['rubric_admin:inherited_notice'] = 'This course has no custom rubric. Showing the global default. Edit below to create a course-specific override.';
$string['rubric_admin:add_criterion'] = '+ Add criterion';
$string['rubric_admin:save'] = 'Save rubric';
$string['rubric_admin:preview'] = 'Preview';
$string['rubric_admin:remove_override'] = 'Remove course override';
$string['rubric_admin:reset_defaults'] = 'Reset to defaults';
$string['rubric_admin:criterion'] = 'Criterion';
$string['rubric_admin:move_up'] = 'Move up';
$string['rubric_admin:move_down'] = 'Move down';
$string['rubric_admin:delete_criterion'] = 'Delete criterion';
$string['rubric_admin:confirm_delete_criterion'] = 'Delete this criterion?';
$string['rubric_admin:criterion_name'] = 'Criterion name';
$string['rubric_admin:criterion_name_placeholder'] = 'e.g. Grammar and accuracy';
$string['rubric_admin:max_score'] = 'Max score';
$string['rubric_admin:max_score_aria'] = 'Maximum score for this criterion';
$string['rubric_admin:description'] = 'Description';
$string['rubric_admin:description_aria'] = 'Criterion description';
$string['rubric_admin:description_placeholder'] = 'Describe what this criterion measures and how it is scored.';
$string['rubric_admin:maps_to_outcome'] = 'Maps to outcome (optional)';
$string['rubric_admin:outcome_aria'] = 'Course outcome this criterion maps to';
$string['rubric_admin:outcome_none'] = '- None -';
$string['rubric_admin:confirm_reset_course'] = 'Remove the custom rubric for this course? Students will see the global default instead.';
$string['rubric_admin:confirm_reset_global'] = 'Reset the global rubric to the built-in default criteria?';
$string['rubric_admin:preview_title'] = 'Scoring rubric preview';
$string['rubric_admin:preview_type'] = 'Type: {$a}';
$string['rubric_admin:preview_unnamed'] = '(unnamed)';
$string['rubric_admin:preview_score'] = 'Score:';
$string['rubric_admin:preview_total'] = 'Total possible: {$a} points';
$string['rubric_admin:preview_close'] = 'Close preview';
$string['redash:err_method_not_allowed'] = 'Method not allowed';
$string['redash:err_not_configured'] = 'Redash export is not configured. Set an API key in plugin settings.';
$string['redash:err_invalid_key'] = 'Invalid API key';
$string['redash:err_no_sections'] = 'No valid sections requested';
$string['redash:err_nested_sections'] = 'Nested sections require their parent section';
$string['redash:hint_add_parent'] = 'Add the parent, for example sections={$a}';
$string['redash:err_deanonymized_disabled'] = 'De-anonymized export is disabled. Enable the "Allow de-anonymized export" plugin setting to permit anonymize=0.';
$string['redash:unknown_course'] = 'Unknown (id={$a})';

// v7.0.2 (I18N001): analytics.php — Learning Radar provider picker, metric chips
// and suggested starter questions. Previously hardcoded English on the page.
$string['analytics:provider_primary'] = '{$a} (primary)';
$string['analytics:chip_tokens_label'] = 'Tokens (30d)';
$string['analytics:chip_tokens_query'] = 'Break down token spend by provider and course for the last 30 days.';
$string['analytics:chip_topcourse_label'] = 'Top-cost course (30d)';
$string['analytics:chip_topcourse_query'] = 'Why is course {$a} the top token consumer this month?';
$string['analytics:chip_topcourse_query_empty'] = 'Which courses are using the most tokens recently?';
$string['analytics:chip_activestudents_label'] = 'Active students (7d)';
$string['analytics:chip_activestudents_query'] = 'Profile the active students this week: which topics are they asking about?';
$string['analytics:chip_voiceminutes_label'] = 'Voice minutes (30d)';
$string['analytics:chip_voiceminutes_query'] = 'Which courses and topics are students using voice mode for?';
$string['analytics:chip_negratings_label'] = 'Negative ratings (7d)';
$string['analytics:chip_negratings_query'] = 'Summarize the lowest-rated responses from the last week. What patterns explain them?';
$string['analytics:chip_integrity_label'] = 'Integrity flags (open)';
$string['analytics:chip_integrity_query'] = 'What types of academic integrity concerns are flagged and how should I respond?';
$string['analytics:radar_starter_topics_label'] = 'Top topics students struggle with';
$string['analytics:radar_starter_topics_query'] = 'Which topics have the highest off-topic rate or generate the most clarification requests across all courses?';
$string['analytics:radar_starter_provider_label'] = 'Best provider per dollar';
$string['analytics:radar_starter_provider_query'] = 'Compare cost-per-helpful-answer across providers using rating signal as the helpful proxy. Which provider gives the best satisfaction per dollar this month?';
$string['analytics:radar_starter_bounce_label'] = 'Where students bounce';
$string['analytics:radar_starter_bounce_query'] = 'Identify courses where conversation drop-off is highest after the first 2 turns. What pattern explains the drop?';
$string['analytics:radar_starter_frustrated_label'] = 'Most-frustrated students';
$string['analytics:radar_starter_frustrated_query'] = 'Find anonymized students whose recent feedback shifted from positive to negative this week. What triggered the change?';
$string['analytics:radar_starter_review_label'] = 'Courses ready for instructor review';
$string['analytics:radar_starter_review_query'] = 'Which courses have accumulated the most negative ratings or integrity flags this period and would benefit from instructional designer review?';
$string['analytics:radar_starter_trending_label'] = 'Trending questions';
$string['analytics:radar_starter_trending_query'] = 'List the 10 most frequently asked questions this week, and how [[tutorshort]] answered them on average.';
$string['analytics:radar_starter_voice_label'] = 'Voice mode breakdown';
$string['analytics:radar_starter_voice_query'] = 'Profile voice mode usage: which courses, which topics, and what is the average session length?';
$string['analytics:radar_starter_quiet_label'] = 'Quiet courses';
$string['analytics:radar_starter_quiet_query'] = 'Which courses have [[tutorshort]] enabled but very low engagement? What might be missing in those courses to drive more use?';

// v7.0.2 (I18N001): starter_settings.php — collapsible help panel.
$string['starters:howto_heading'] = 'How to use this page';
$string['starters:howto_builtin'] = '<strong>Built-in starters</strong> are system managed. You can enable or disable them, change their icon, and reorder them, but you cannot delete them.';
$string['starters:howto_custom'] = '<strong>Custom starters</strong> are ones you create. Click "{$a}" below to create one. You can edit everything: the name, prompt, icon, and visibility conditions.';
$string['starters:howto_types'] = '<strong>Starter types:</strong>';
$string['starters:howto_type_prompt'] = '<strong>Prompt</strong>: when clicked, sends a custom message to the AI on behalf of the student';
$string['starters:howto_type_quiz'] = 'starts an interactive practice quiz';
$string['starters:howto_type_voice'] = 'starts a spoken conversation (requires TTS)';
$string['starters:howto_type_pronunciation'] = 'starts pronunciation practice (requires Realtime Voice Mode)';
$string['starters:howto_conditional'] = '<strong>Conditional visibility:</strong> choose "Only when TTS enabled" for audio starters, or "Only when Realtime enabled" for pronunciation starters. If the required feature is off, the starter will be hidden from students.';
$string['starters:howto_placeholders'] = '<strong>Prompt placeholders:</strong> use <code>{page}</code> to insert the current page title. Example: <em>"Explain the key concepts on the {page} page."</em>';
$string['starters:howto_reorder'] = '<strong>Drag to reorder</strong> using the ≡ handle on the left. The order here is the order students see.';
$string['starters:howto_overrides'] = '<strong>Per-course overrides:</strong> after configuring starters here, go to each course\'s settings page to enable or disable specific starters for that course.';

// v7.0.2 (I18N001): starter_settings.php — starter card editor rendered in the browser.
$string['starters:js_drag_handle'] = 'Drag to reorder';
$string['starters:js_on'] = 'On';
$string['starters:js_name'] = 'Name';
$string['starters:js_name_aria'] = 'Chip name';
$string['starters:js_name_placeholder'] = 'Chip display name';
$string['starters:js_description'] = 'Description';
$string['starters:js_desc_aria'] = 'Chip description';
$string['starters:js_desc_placeholder'] = 'Admin-only description';
$string['starters:js_desc_help'] = 'Shown only in this admin panel for reference.';
$string['starters:js_prompt'] = 'AI Prompt';
$string['starters:js_prompt_aria'] = 'AI prompt template';
$string['starters:js_prompt_placeholder'] = 'The message sent to the AI when this chip is clicked...';
$string['starters:js_prompt_help'] = 'Use <code>{page}</code> for the current page title. This is sent as the student\'s message to the AI.';
$string['starters:js_icon'] = 'Icon';
$string['starters:js_conditional'] = 'Conditional';
$string['starters:js_cond_always'] = 'Always shown';
$string['starters:js_cond_tts'] = 'Only when TTS enabled';
$string['starters:js_cond_realtime'] = 'Only when Realtime enabled';
$string['starters:js_delete'] = 'Delete this starter';
$string['starters:js_builtin_note'] = 'Built-in starter (cannot be deleted)';
$string['starters:js_confirm_delete'] = 'Delete "{$a}"?';
$string['starters:js_new_name'] = 'New Starter';

// v7.0.2 (I18N001): starter_settings.php — icon picker tooltips, one per icon key.
$string['starters:icon_book'] = 'Book';
$string['starters:icon_lightning'] = 'Quick';
$string['starters:icon_calendar'] = 'Schedule';
$string['starters:icon_chat'] = 'Chat';
$string['starters:icon_refresh'] = 'Review';
$string['starters:icon_mic'] = 'Microphone';
$string['starters:icon_speaker'] = 'Speaker';
$string['starters:icon_lightbulb'] = 'Idea';
$string['starters:icon_star'] = 'Star';
$string['starters:icon_graduation'] = 'Academic';
$string['starters:icon_pencil'] = 'Write';
$string['starters:icon_compass'] = 'Explore';
$string['starters:icon_brain'] = 'Brain';
$string['starters:icon_target'] = 'Goal';
$string['starters:icon_search'] = 'Search';
$string['starters:icon_heart'] = 'Wellbeing';
$string['starters:icon_rocket'] = 'Quick Start';

// v7.0.2 (I18N001): token_analytics.php — page heading, spend-category labels,
// course filter, optimizer recommendation lines. Previously hardcoded English.
$string['token_analytics:title'] = '[[tutorname]] — Token Usage & Cost';
$string['token_analytics:cat_voice_realtime'] = 'Voice (Realtime)';
$string['token_analytics:cat_voice_tts'] = 'Voice (TTS)';
$string['token_analytics:cat_voice_stt'] = 'Voice (STT)';
$string['token_analytics:cat_analytics'] = 'Analytics';
$string['token_analytics:cat_premium_route'] = 'Premium routing (escalation decisions)';
$string['token_analytics:cat_personalisation'] = 'Personalisation';
$string['token_analytics:cat_soapbox'] = 'Soapbox (speech and presentation)';
$string['token_analytics:cat_authoring'] = 'Course authoring';
$string['token_analytics:cat_flashcards'] = 'Flashcards';
$string['token_analytics:cat_essay'] = 'Essay feedback';
$string['token_analytics:cat_insights'] = 'Insights';
$string['token_analytics:cat_other'] = 'Other';
$string['token_analytics:all_courses'] = 'All courses';
$string['token_analytics:cap_unlimited'] = 'unlimited';
$string['token_analytics:opt_rank_line'] = '{$a->rank}. {$a->provider} ({$a->model}) — {$a->cost}/req, satisfaction {$a->satisfaction}, {$a->samples} samples ({$a->confidence} confidence)';
$string['token_analytics:opt_no_data'] = 'Not enough data yet — need at least 30 messages of this capability in the last 30 days.';
$string['token_analytics:opt_no_projection'] = 'Not enough data yet';
$string['token_analytics:unknown_model'] = 'Unknown model';

// v7.0.2 (I18N001): survey_admin.php — page heading, scope picker, save/reset
// notices, and the question-card editor the page builds in the browser.
$string['survey_admin:title_course'] = 'Survey editor: {$a}';
$string['survey_admin:title_global'] = 'Survey editor: global default';
$string['survey_admin:err_invalid_bounds'] = 'Rating questions must use a scale between {$a->min} and {$a->max}, with the low end first.';
$string['survey_admin:err_invalid_questions'] = 'Questions data is invalid or empty.';
$string['survey_admin:err_no_questions'] = 'No valid questions after cleaning.';
$string['survey_admin:err_no_title'] = 'Enter a survey title.';
$string['survey_admin:saved_updated'] = 'Survey updated.';
$string['survey_admin:saved_created'] = 'Survey created.';
$string['survey_admin:reset_course_done'] = 'Course survey removed. The global default will be used.';
$string['survey_admin:reset_global_done'] = 'Global survey reset to defaults.';
$string['survey_admin:scope_label'] = 'Editing survey for:';
$string['survey_admin:inherited_notice'] = 'This course has no custom survey. Showing the global default. Edit below to create a course-specific override.';
$string['survey_admin:survey_title'] = 'Survey title';
$string['survey_admin:title_placeholder'] = 'e.g. [[tutorshort]] End-of-Course Survey';
$string['survey_admin:add_question'] = '+ Add question';
$string['survey_admin:save'] = 'Save survey';
$string['survey_admin:type_multiple_choice'] = 'Multiple choice';
$string['survey_admin:type_rating'] = 'Rating scale';
$string['survey_admin:type_open_text'] = 'Open text';
$string['survey_admin:delete_question'] = 'Delete question';
$string['survey_admin:confirm_delete_question'] = 'Delete this question?';
$string['survey_admin:question_type'] = 'Question type';
$string['survey_admin:question_text'] = 'Question text';
$string['survey_admin:options'] = 'Options';
$string['survey_admin:option_n'] = 'Option {$a}';
$string['survey_admin:remove_option'] = 'Remove option';
$string['survey_admin:add_option'] = '+ Add option';
$string['survey_admin:min_value'] = 'Min value';
$string['survey_admin:min_value_aria'] = 'Minimum rating value';
$string['survey_admin:max_value'] = 'Max value';
$string['survey_admin:max_value_aria'] = 'Maximum rating value';
$string['survey_admin:min_label'] = 'Min label (e.g. "Not at all")';
$string['survey_admin:min_label_aria'] = 'Minimum rating label';
$string['survey_admin:min_label_placeholder'] = 'e.g. Not at all';
$string['survey_admin:max_label'] = 'Max label (e.g. "Very happy")';
$string['survey_admin:max_label_aria'] = 'Maximum rating label';
$string['survey_admin:max_label_placeholder'] = 'e.g. Very happy';
$string['survey_admin:confirm_reset_course'] = 'Remove the custom survey for this course? Students will see the global default instead.';
$string['survey_admin:confirm_reset_global'] = 'Reset the global survey to the built-in default questions?';
$string['survey_admin:preview_title'] = 'Survey preview';
$string['survey_admin:preview_no_text'] = '(no text)';
$string['survey_admin:preview_answer_hint'] = 'Type your answer here...';

// v7.0.2 (I18N001): usertesting_admin.php — page heading, scope picker,
// save/reset notices, and the task-card editor the page builds in the browser.
$string['usertesting_admin:title_course'] = 'Usability testing editor: {$a}';
$string['usertesting_admin:title_global'] = 'Usability testing editor: global default';
$string['usertesting_admin:err_invalid_tasks'] = 'Tasks data is invalid or empty.';
$string['usertesting_admin:err_no_tasks'] = 'No valid tasks after cleaning.';
$string['usertesting_admin:saved_updated'] = 'Task set updated.';
$string['usertesting_admin:saved_created'] = 'Task set created.';
$string['usertesting_admin:reset_course_done'] = 'Course tasks removed. The global default will be used.';
$string['usertesting_admin:reset_global_done'] = 'Global tasks reset to defaults.';
$string['usertesting_admin:scope_label'] = 'Editing tasks for:';
$string['usertesting_admin:inherited_notice'] = 'This course has no custom task set. Showing the global default. Edit below to create a course-specific override.';
$string['usertesting_admin:taskset_title'] = 'Task set title';
$string['usertesting_admin:taskset_title_placeholder'] = 'e.g. [[tutorshort]] usability test round 1';
$string['usertesting_admin:external_url'] = 'External form URL (Option C, optional)';
$string['usertesting_admin:external_url_help'] = 'Placeholders: <code>{{userid}}</code>, <code>{{courseid}}</code>, <code>{{messages}}</code>, <code>{{session_minutes}}</code>. If set, the footer link opens this URL instead of the in-widget panel.';
$string['usertesting_admin:tasks_heading'] = 'Tasks (in-widget panel)';
$string['usertesting_admin:add_task'] = '+ Add task';
$string['usertesting_admin:save'] = 'Save task set';
$string['usertesting_admin:type_action_then_rate'] = 'Action + rate';
$string['usertesting_admin:type_free_response'] = 'Free response';
$string['usertesting_admin:delete_task'] = 'Delete task';
$string['usertesting_admin:confirm_delete_task'] = 'Delete this task?';
$string['usertesting_admin:task_type'] = 'Task type';
$string['usertesting_admin:task_instruction'] = 'Task instruction';
$string['usertesting_admin:rating_label'] = 'Rating label';
$string['usertesting_admin:min_value'] = 'Min value';
$string['usertesting_admin:min_value_aria'] = 'Minimum rating value';
$string['usertesting_admin:max_value'] = 'Max value';
$string['usertesting_admin:max_value_aria'] = 'Maximum rating value';
$string['usertesting_admin:min_label'] = 'Min label';
$string['usertesting_admin:min_label_placeholder'] = 'e.g. Not helpful';
$string['usertesting_admin:max_label'] = 'Max label';
$string['usertesting_admin:max_label_placeholder'] = 'e.g. Very helpful';
$string['usertesting_admin:follow_up'] = 'Follow-up question (optional free text)';
$string['usertesting_admin:follow_up_aria'] = 'Follow-up question';
$string['usertesting_admin:additional_prompt'] = 'Additional prompt (optional)';
$string['usertesting_admin:additional_prompt_aria'] = 'Additional prompt';
$string['usertesting_admin:confirm_reset_course'] = 'Remove custom tasks for this course? Students will see the global default.';
$string['usertesting_admin:confirm_reset_global'] = 'Reset global tasks to the built-in defaults?';
$string['usertesting_admin:preview_title'] = 'Task set preview';
$string['usertesting_admin:preview_task_label'] = 'Task {$a->num} ({$a->type})';
$string['usertesting_admin:preview_no_instruction'] = '(no instruction)';
$string['usertesting_admin:preview_rate_fallback'] = 'Rate';
$string['usertesting_admin:preview_rate_range'] = '{$a->label} ({$a->min} to {$a->max})';
$string['usertesting_admin:preview_follow_up'] = 'Follow-up: {$a}';

// Anonymised transcript and summary report (v7.2.10).
$string['transcripts:title'] = 'Anonymized chat transcripts';
$string['transcripts:privacynote'] = 'Learner identities are replaced with per-report pseudonyms before anything is shown or downloaded. A label is stable within one report so you can follow a conversation, and carries no meaning across reports, so two downloads cannot be joined on it. Downloads are recorded in the audit log.';
$string['transcripts:mode'] = 'Show';
$string['transcripts:met'] = 'Met';
$string['transcripts:notmet'] = 'Not met';
$string['transcripts:from'] = 'From';
$string['transcripts:to'] = 'To';
$string['transcripts:truncated'] = 'Showing the first {$a} rows. Narrow the date range or unit to see the rest.';
$string['transcripts:rowcount'] = '{$a} rows.';
$string['transcripts:col_conversation'] = 'Conversation';
$string['transcripts:col_learner'] = 'Learner';
$string['transcripts:col_type'] = 'Type';
$string['transcripts:col_message'] = 'Message';
$string['coursesettings:apikey_stored'] = 'A key is saved. Leave blank to keep it.';
$string['coursesettings:apikey_clear'] = 'Clear the saved key and use the site key';
$string['coursesettings:spend_cap_monthly'] = 'Monthly spend cap for this course (USD)';
$string['coursesettings:spend_cap_monthly_desc'] = 'Leave blank to use the site-wide default per-course cap. When set, AI features in this course stop once the month\'s spend reaches this amount.';
$string['token_analytics:cost_partial'] = 'Excludes {$a->tokens} tokens on models with no published rate ({$a->models}), so the real cost is higher.';
$string['flashcards:starter_saved'] = 'Saved {$a} flashcards from this page.';
$string['flashcards:starter_open_review'] = 'Open the review page to study them with spaced repetition.';
$string['flashcards:starter_failed'] = 'I could not generate flashcards from this page ({$a}). Try again or pick a page with more content.';
$string['flashcards:starter_error'] = 'I could not generate flashcards from this page right now. Try again later.';
$string['soapbox:no_media_support'] = 'This browser cannot record audio here. Use a recent Chrome, Edge, Firefox, or Safari over a secure (https) connection.';
$string['soapbox:status_uploaded'] = 'Processing — transcription and scoring in progress';
$string['soapbox:status_scored'] = 'Scored';
$string['soapbox:status_failed'] = 'Scoring failed — this attempt does not count. Please record again.';
$string['soapbox:assignment_notfound'] = 'That speech assignment no longer exists, or the link is out of date. Open Soapbox from the course to see the current list.';
$string['error:realtime_unavailable'] = 'Voice mode is temporarily unavailable. Please try again in a moment, or use text chat.';
$string['settings:cdn_bundle_url'] = 'Talking avatar viewer bundle URL';
$string['settings:cdn_bundle_url_desc'] = 'URL of the JavaScript bundle the talking-avatar viewer page loads (WebRTC/LiveKit glue). Leave blank to disable the viewer; the page then shows a notice instead of a broken stage.';

// --- v7.3.5: plugin-directory issue #205 extraction (378-key batch) ---
// --- from newstrings_a.php ---
// Analytics dashboard + tabs + CSV export i18n extraction (job a).
// Dashboard nav / top bar.
$string['analytics:plugin_settings'] = 'Plugin Settings';
$string['analytics:token_usage_cost'] = 'Token Usage & Cost';
$string['analytics:export_csv'] = 'Export CSV';
$string['analytics:export_csv_title'] = 'Download analytics as CSV';
$string['analytics:hide_real_names'] = 'Hide Real Names';
$string['analytics:show_real_names'] = 'Show Real Names';
$string['analytics:exit_student_mode'] = 'Exit Student Mode';
$string['analytics:student_mode'] = 'Student Mode';
$string['analytics:real_names_warning'] = '<strong>Real names are visible.</strong> Student data is not anonymized in this session. Toggle off before sharing your screen or leaving this page.';
$string['analytics:student_mode_notice'] = '<strong>Student Mode active.</strong> The [[tutorshort]] widget on course pages now shows exactly what students see. Exit here or press Ctrl+Shift+A from any page.';
$string['analytics:courses_enabled_summary'] = '{$a->enabled} of {$a->total} courses have AI Assistant enabled';
$string['analytics:manage_course_enrollment'] = 'manage course enrollment';
// Learning Radar card.
$string['analytics:radar_heading'] = 'Learning Radar';
$string['analytics:radar_subtitle'] = 'ask questions about anonymized student data';
$string['analytics:radar_share'] = 'Copy share link';
$string['analytics:radar_share_title'] = 'Copy a link that pre-fills this query for another admin';
$string['analytics:radar_schedules'] = 'Schedules';
$string['analytics:radar_history'] = 'History';
$string['analytics:radar_try_question'] = 'Try a question:';
$string['analytics:radar_click_metric'] = 'Or click a metric to dig in:';
$string['analytics:model'] = 'Model';
$string['analytics:data_scope'] = 'Data scope';
$string['analytics:all_courses'] = 'All courses';
$string['analytics:scope_current_course'] = 'Current course only';
$string['analytics:scope_custom'] = 'Specific course IDs...';
$string['analytics:scope_byprovider'] = 'By LLM provider used...';
$string['analytics:scope_detail_label'] = 'Course IDs or provider';
$string['analytics:scope_detail_placeholder'] = 'e.g. 2,5,12 or openai';
$string['analytics:range'] = 'Range';
$string['analytics:last_24_hours'] = 'Last 24 hours';
$string['analytics:last_90_days'] = 'Last 90 days';
$string['analytics:compare_two_models'] = 'Compare 2 models';
$string['analytics:compare_two_models_title'] = 'Run the same query against a second provider/model';
$string['analytics:provider_b'] = 'Provider B';
$string['analytics:model_b'] = 'Model B';
$string['analytics:compare_cost_warning'] = 'Compare runs 2 queries — cost will roughly double.';
$string['analytics:radar_intro_placeholder'] = 'All data is anonymized. Pick a starter above, click a metric, or type a question.';
$string['analytics:radar_input_placeholder'] = 'Ask about student data, trends, costs, feedback...';
$string['analytics:send'] = 'Send';
$string['analytics:export_menu'] = 'Export';
$string['analytics:download'] = 'Download';
$string['analytics:format_json'] = 'JSON';
$string['analytics:format_csv'] = 'CSV';
$string['analytics:format_markdown'] = 'Markdown';
$string['analytics:format_pdf'] = 'PDF (print)';
$string['analytics:send_email'] = 'Email…';
$string['analytics:send_slack'] = 'Slack webhook…';
$string['analytics:send_teams'] = 'Teams webhook…';
$string['analytics:redash'] = 'Redash';
$string['analytics:redash_push'] = 'Send to Redash…';
$string['analytics:redash_setup'] = 'Set up Redash…';
$string['analytics:schedule_this'] = 'Schedule…';
$string['analytics:schedule_this_title'] = 'Save this query as a recurring scheduled report';
// Saved schedules panel.
$string['analytics:scheduled_queries'] = 'Scheduled Queries';
$string['analytics:new_schedule'] = 'New schedule';
$string['analytics:name'] = 'Name';
$string['analytics:channels'] = 'Channels';
$string['analytics:last_run'] = 'Last run';
$string['analytics:status'] = 'Status';
$string['analytics:channel_email'] = 'email';
$string['analytics:channel_slack'] = 'slack';
$string['analytics:channel_teams'] = 'teams';
$string['analytics:edit'] = 'Edit';
$string['analytics:pause'] = 'Pause';
$string['analytics:enable'] = 'Enable';
$string['analytics:delete'] = 'Delete';
$string['analytics:no_schedules'] = 'No scheduled queries yet. Run a query above and click "Schedule" to set one up.';
// Past queries panel.
$string['analytics:past_queries'] = 'Past Queries';
$string['analytics:search_query_placeholder'] = 'Search query text…';
$string['analytics:search_past_queries'] = 'Search past queries';
$string['analytics:when'] = 'When';
$string['analytics:query'] = 'Query';
$string['analytics:type'] = 'Type';
$string['analytics:badge_scheduled'] = 'scheduled';
$string['analytics:badge_adhoc'] = 'ad-hoc';
$string['analytics:rerun'] = 'Re-run';
$string['analytics:no_queries_yet'] = 'No queries run yet.';
// Per-course drill-down.
$string['analytics:back_all_courses'] = 'Back to All Courses';
$string['analytics:filter_timerange'] = 'Time Range';
$string['analytics:course'] = 'Course';
$string['analytics:no_usage_data'] = 'No AI Assistant usage data for this course yet.';
$string['analytics:card_conversations'] = 'Conversations';
$string['analytics:messages'] = 'Messages';
$string['analytics:card_active_students'] = 'Active Students';
$string['analytics:card_avg_msgs_student'] = 'Avg Msgs/Student';
$string['analytics:card_offtopic_open'] = 'Conversations currently off-topic';
$string['analytics:card_escalations'] = 'Escalations';
$string['analytics:card_study_plans'] = 'Study Plans';
$string['analytics:hotspots_heading'] = 'Hotspots';
$string['analytics:hotspots_intro'] = 'Course sections most frequently referenced in student messages.';
$string['analytics:no_hotspot_data'] = 'No hotspot data available yet.';
$string['analytics:common_prompts_heading'] = 'Common Prompts';
$string['analytics:common_prompts_intro'] = 'Recurring question patterns from students.';
$string['analytics:no_prompt_patterns'] = 'No recurring prompt patterns detected yet.';
$string['analytics:provider_comparison_heading'] = 'Provider Comparison';
$string['analytics:avg_length'] = 'Avg Length';
$string['analytics:total_tokens_short'] = 'Total Tokens';
$string['analytics:avg_tokens_short'] = 'Avg Tokens';
$string['analytics:chars_suffix'] = '{$a} chars';
$string['analytics:student_activity'] = 'Student Activity';
$string['analytics:student'] = 'Student';
$string['analytics:last_active'] = 'Last Active';
// User feedback.
$string['analytics:user_feedback'] = 'User Feedback';
$string['analytics:total_responses'] = 'Total Responses';
$string['analytics:average_rating'] = 'Average Rating';
$string['analytics:rating_distribution'] = 'Rating Distribution';
$string['analytics:rating'] = 'Rating';
$string['analytics:comment'] = 'Comment';
$string['analytics:browser_os'] = 'Browser / OS';
$string['analytics:device'] = 'Device';
$string['analytics:date'] = 'Date';
$string['analytics:no_feedback_yet'] = 'No feedback received yet.';
// Survey results.
$string['analytics:survey_results'] = 'Survey Results';
$string['analytics:survey_responses_collected'] = '{$a} survey response(s) collected.';
$string['analytics:responses_badge'] = '{$a} responses';
$string['analytics:option'] = 'Option';
$string['analytics:count'] = 'Count';
$string['analytics:average_label'] = 'Average:';
$string['analytics:no_text_responses'] = 'No text responses yet.';
$string['analytics:no_survey_responses'] = 'No survey responses collected yet.';
// Usability testing results.
$string['analytics:usertesting_results'] = 'Usability Testing Results';
$string['analytics:testers_submitted'] = '{$a} tester(s) have submitted responses.';
$string['analytics:avg_msgs_badge'] = 'Avg {$a} msgs';
$string['analytics:avg_msgs_badge_title'] = 'Average messages at time of response';
$string['analytics:avg_min_badge'] = 'Avg {$a} min';
$string['analytics:avg_min_badge_title'] = 'Average session duration at time of response';
$string['analytics:avg_rating_line'] = '<strong>Average Rating:</strong> {$a} / 5';
$string['analytics:no_responses_yet'] = 'No responses yet.';
$string['analytics:no_usertesting_responses'] = 'No user testing responses collected yet.';
// AI insights.
$string['analytics:ai_insights'] = 'AI Insights';
$string['analytics:ai_insights_intro'] = 'Analyze feedback, survey, and usability testing data to surface issues, feature requests, and recommendations.';
$string['analytics:generate_insights'] = 'Generate AI Insights';
$string['analytics:analyzing_data'] = 'Analyzing data… this may take a moment.';
$string['analytics:no_feedback_data'] = 'No feedback, survey, or usability testing data to analyze yet.';
// No-course-selected hint ({$a} is the manage-enrollment link).
$string['analytics:pick_course_hint'] = 'Pick a course from the tabs above to drill into its analytics, or {$a} to enable [[tutorshort]] on more courses.';
// CSV export (classes/external/export_analytics_csv.php).
$string['analytics:csv_metric'] = 'Metric';
$string['analytics:csv_value'] = 'Value';
$string['analytics:csv_nodata'] = 'No data available for the selected filters.';

// --- from newstrings_b.php ---
$string['analytics:avatar_cost_sub'] = 'Per-minute streaming cost across the four configured talking-avatar providers. Heartbeat-based — webhook-confirmed sessions are exact, others are estimated from session open/close.';
$string['analytics:avatar_cost_total_row'] = 'Total';
$string['prompt_debug_view:badge_attachment'] = 'attachment';
$string['prompt_debug_view:badge_chunks'] = '{$a} chunks';
$string['prompt_debug_view:badge_chunks_title'] = 'Number of RAG chunks the retriever selected and showed the model this turn';
$string['prompt_debug_view:badge_course'] = 'course {$a}';
$string['prompt_debug_view:badge_page_absent'] = 'no page section';
$string['prompt_debug_view:badge_page_absent_title'] = 'No current_page_content section was added this turn. Either pageid did not reach the server, the module type does not yield text, or the page record has no content.';
$string['prompt_debug_view:badge_page_dropped'] = 'page DROPPED by budget';
$string['prompt_debug_view:badge_page_dropped_title'] = 'current_page_content section was added but dropped under prompt-budget pressure. Raise the budget or reduce other sections.';
$string['prompt_debug_view:badge_page_kept'] = 'page content';
$string['prompt_debug_view:badge_page_kept_title'] = 'current_page_content section assembled in full this turn';
$string['prompt_debug_view:badge_page_truncated'] = 'page content (truncated)';
$string['prompt_debug_view:badge_page_truncated_title'] = 'current_page_content section landed but was truncated to fit the prompt budget';
$string['prompt_debug_view:badge_topic_dropped'] = 'topic DROPPED';
$string['prompt_debug_view:badge_topic_dropped_title'] = 'topic_focus section dropped by prompt budget';
$string['prompt_debug_view:badge_topic_kept'] = 'topic focus';
$string['prompt_debug_view:badge_topic_truncated'] = 'topic focus (truncated)';
$string['prompt_debug_view:badge_user'] = 'user {$a}';
$string['prompt_metrics:chars_value'] = '{$a} chars';
$string['token_analytics:back_to_analytics'] = 'Back to Analytics';
$string['token_analytics:bycat_sub'] = 'Token totals grouped by workload: student Chat, Voice (Realtime / TTS / STT), RAG embedding, Learning Radar analytics queries.';
$string['token_analytics:bycat_title'] = 'Cost by Category';
$string['token_analytics:bymodel_sub'] = 'Responses with confirmed token data, grouped by model and provider.';
$string['token_analytics:bymodel_title'] = 'Cost by Model';
$string['token_analytics:bystudent_sub'] = 'Top 100 students by token usage. Cost is calculated per model from each student\'s actual mix. A trailing + means some of their usage is on a model with no published rate, so the real figure is higher.';
$string['token_analytics:bystudent_title'] = 'Cost per Student';
$string['token_analytics:card_cached_tokens'] = 'Cached Tokens ({$a}% of prompt)';
$string['token_analytics:card_completion_tokens'] = 'Completion Tokens';
$string['token_analytics:card_estimated_cost'] = 'Estimated Cost';
$string['token_analytics:card_prompt_tokens'] = 'Prompt Tokens';
$string['token_analytics:card_responses'] = 'AI Responses';
$string['token_analytics:card_total_tokens'] = 'Total Tokens';
$string['token_analytics:col_active'] = 'Active';
$string['token_analytics:col_cap'] = 'Cap';
$string['token_analytics:col_capability'] = 'Capability';
$string['token_analytics:col_category'] = 'Category';
$string['token_analytics:col_completion_tokens'] = 'Completion tokens';
$string['token_analytics:col_est_cost'] = 'Est. cost';
$string['token_analytics:col_model'] = 'Model';
$string['token_analytics:col_prompt_tokens'] = 'Prompt tokens';
$string['token_analytics:col_provider'] = 'Provider';
$string['token_analytics:col_recommendations'] = 'Top recommendations';
$string['token_analytics:col_responses'] = 'Responses';
$string['token_analytics:col_scope'] = 'Scope';
$string['token_analytics:col_spent'] = 'Spent';
$string['token_analytics:col_status'] = 'Status';
$string['token_analytics:col_student'] = 'Student';
$string['token_analytics:col_total_tokens'] = 'Total tokens';
$string['token_analytics:filter_course'] = 'Course:';
$string['token_analytics:filter_period'] = 'Period:';
$string['token_analytics:heading'] = 'Token Usage & Cost';
$string['token_analytics:missing_note'] = '<strong>{$a}</strong> assistant messages in this period have no token data (generated before v1.1.0 or by a provider that does not report usage).';
$string['token_analytics:no_cap'] = 'no cap';
$string['token_analytics:no_data'] = 'No token data recorded yet.';
$string['token_analytics:no_data_tracking'] = 'No token data recorded yet. Token tracking begins with v1.1.0.';
$string['token_analytics:opt_sub'] = 'Projected monthly spend at current mix: <strong>{$a->amount}</strong> ({$a->days} days of data, {$a->confidence} confidence). Recommendations rank each capability\'s providers by composite cost + quality score.';
$string['token_analytics:opt_title'] = 'LLM Optimizer';
$string['token_analytics:range_all'] = 'All time';
$string['token_analytics:range_days'] = '{$a} days';
$string['token_analytics:rate_in_out'] = 'in {$a->in} / out {$a->out}';
$string['token_analytics:ratecard_sub'] = 'USD per 1,000,000 tokens. Model strings are matched by prefix. Update <code>classes/token_cost_manager.php</code> when provider pricing changes.';
$string['token_analytics:ratecard_title'] = 'Rate Card Reference';
$string['token_analytics:spend_sub'] = '{$a->period} period, since {$a->start}. Configure caps in Settings → Spend guard and optimizer.';
$string['token_analytics:spend_title'] = 'Spend status';

// --- from newstrings_c.php ---
// Learner-facing privacy notice (privacy.php → templates/privacy_notice.mustache).
// Branding tokens ([[tutorname]], [[tutorshort]], [[uniname]]) are resolved by
// \local_ai_course_assistant\branding::str() at render time.
$string['privacynotice:title'] = '[[tutorname]] Privacy Notice';
$string['privacynotice:lastupdated'] = 'Last updated: {$a}. Version 1.0.';
$string['privacynotice:whatis'] = 'What [[tutorshort]] Is';
$string['privacynotice:whatis_p1'] = '[[tutorshort]] is [[uniname]]\'s AI powered learning coach, built into some courses. When [[tutorshort]] is available on a course, you will see a chat widget on the course pages. You can ask [[tutorshort]] questions about the material, get practice questions, plan your study schedule, and use voice features if your course has them enabled.';
$string['privacynotice:whatis_p2'] = '[[tutorshort]] is not available on every course at [[uniname]]. The decision to enable [[tutorshort]] on a course is made by the course developer.';
$string['privacynotice:collects'] = 'What Information [[tutorshort]] Collects';
$string['privacynotice:collects_p1'] = 'When you use [[tutorshort]] on a course, [[uniname]] records your messages, [[tutorshort]]\'s responses, the course and time of each exchange, ratings and feedback you give, your study plan and reminder preferences if you create them, your chosen avatar, and a short profile summary that [[tutorshort]] generates from your conversations to personalize future sessions.';
$string['privacynotice:collects_p2'] = '[[tutorshort]] also collects standard technical data needed to operate the service: your Moodle user id, IP address, browser type, and a timestamp. [[tutorshort]] keeps no record of its own of your full name, email address (unless you opt out of emails, which stores the address the opt-out applies to), home address, phone number (unless you give one for reminders), payment information, or government issued identifiers; where your name appears alongside [[tutorshort]] data, it has been read from your existing [[uniname]] account rather than stored by [[tutorshort]].';
$string['privacynotice:uses'] = 'How Your Information Is Used';
$string['privacynotice:uses_item1'] = 'Answer your questions at the moment.';
$string['privacynotice:uses_item2'] = 'Personalize [[tutorshort]]\'s responses to you.';
$string['privacynotice:uses_item3'] = 'Improve [[tutorshort]] itself, using anonymized and aggregated data.';
$string['privacynotice:uses_item4'] = 'Detect and prevent abuse.';
$string['privacynotice:uses_item5'] = 'Generate analytics that help course authors improve course materials. Analytics are anonymized before they reach a human reviewer.';
$string['privacynotice:uses_nosell'] = '[[uniname]] does not sell your information. [[uniname]] does not use your [[tutorshort]] conversations to market unrelated products to you.';
$string['privacynotice:whosees'] = 'Who Sees Your Information';
$string['privacynotice:whosees_intro'] = 'To answer your questions, [[tutorshort]] works with an AI service (similar to ChatGPT or Claude) behind the scenes. Here\'s exactly what [[tutorshort]] shares with that service:';
$string['privacynotice:shared_item1'] = 'Your first name';
$string['privacynotice:shared_item2'] = 'A summary of the course material you\'re studying';
$string['privacynotice:shared_item3'] = 'The last 10 messages from your current [[tutorshort]] conversation';
$string['privacynotice:shared_item4'] = 'Your study plan, if you\'ve created one';
$string['privacynotice:shared_item5'] = 'Your profile summary, if you\'ve created one';
$string['privacynotice:whosees_never'] = 'Here\'s what [[tutorshort]] never shares:';
$string['privacynotice:notshared_item1'] = 'Your last name';
$string['privacynotice:notshared_item2'] = 'Your email address';
$string['privacynotice:notshared_item3'] = 'Your Moodle username or ID number';
$string['privacynotice:notshared_item4'] = 'Your home address';
$string['privacynotice:notshared_item5'] = 'Any other information that could identify you personally';
$string['privacynotice:whosees_contract'] = '[[uniname]] only uses AI services we have carefully reviewed and approved. Each one has a contract with [[uniname]] that limits how they can use your information and forbids them from using your [[tutorshort]] conversations to train their AI.';
$string['privacynotice:retention'] = 'How Long [[tutorshort]] Keeps Your Information';
$string['privacynotice:retention_item1'] = 'Your conversations are stored until you delete them or until the site\'s conversation retention period (two years of inactivity by default) removes them automatically. Only the most recent 10 turns are ever sent to the AI model.';
$string['privacynotice:retention_item2'] = 'Ratings, study plans, and reminders are retained until you remove them.';
$string['privacynotice:retention_item3'] = 'Anonymized analytics are retained under [[uniname]]\'s Records Retention Policy and cannot be linked back to you.';
$string['privacynotice:retention_item4'] = 'Audit and operational logs are retained for up to 365 days. These record that a message was sent — the time, the course, and the network address it came from — but never the content of what you wrote. Those entries record your user id, not your name; where an administrator\'s view of that log shows a name, it is read from your existing [[uniname]] account record.';
$string['privacynotice:retention_deletion'] = 'When your [[uniname]] user account is deleted, all [[tutorshort]] data tied to your user id is deleted within the same operation.';
$string['privacynotice:rights'] = 'Your Rights';
$string['privacynotice:rights_access'] = 'Access.';
$string['privacynotice:rights_access_desc'] = 'View your current conversation in the widget; download a complete copy of all [[tutorshort]] data from the [[tutorshort]] user settings page.';
$string['privacynotice:rights_download'] = 'Download.';
$string['privacynotice:rights_download_desc'] = 'The user settings page offers a "Download my [[tutorshort]] data" button that produces a structured file with all your [[tutorshort]] data.';
$string['privacynotice:rights_delete'] = 'Delete.';
$string['privacynotice:rights_delete_desc'] = 'The same page offers course level and global delete options. Deletion is immediate.';
$string['privacynotice:rights_correction'] = 'Correction.';
$string['privacynotice:rights_correction_desc'] = '[[tutorshort]] conversations are raw transcripts and are not normally amended. If a derived record looks wrong, continue using [[tutorshort]] or contact [[uniname]] at the address below.';
$string['privacynotice:rights_object'] = 'Object or restrict.';
$string['privacynotice:rights_object_desc'] = 'You do not have to use [[tutorshort]]. You can remove your data at any time.';
$string['privacynotice:rights_portability'] = 'Portability.';
$string['privacynotice:rights_portability_desc'] = 'The download is in a standard JSON format and can be imported into other systems.';
$string['privacynotice:rights_complaint'] = 'Complaint.';
$string['privacynotice:rights_complaint_desc'] = 'Contact [[uniname]]. Learners in the EU, UK, Switzerland, Brazil, or Canada may also complain to their national data protection authority.';
$string['privacynotice:international'] = 'International Learners';
$string['privacynotice:international_body'] = '[[uniname]] serves learners globally. If you are based in a region with specific data protection rules (GDPR, UK GDPR, LGPD, PIPEDA, Swiss FADP, CCPA), those rules apply to your [[tutorshort]] data. The lawful basis for processing is the performance of the education contract you have with [[uniname]], combined with [[uniname]]\'s legitimate interest in improving its education services.';
$string['privacynotice:security'] = 'Security';
$string['privacynotice:security_intro'] = '[[tutorshort]] lives inside [[uniname]]\'s Moodle platform, so you have to be logged in to use it. A few specific things we do to keep your information safe:';
$string['privacynotice:security_transit'] = 'In transit:';
$string['privacynotice:security_transit_desc'] = 'When your messages travel between your device and [[tutorshort]], they are encrypted. That means if anyone tried to intercept them, they would only see scrambled code.';
$string['privacynotice:security_rest'] = 'At rest:';
$string['privacynotice:security_rest_desc'] = 'When your information is stored, it lives in [[uniname]]\'s Moodle database, protected by the same security controls [[uniname]] uses for the rest of your student data.';
$string['privacynotice:security_incident'] = 'If something goes wrong:';
$string['privacynotice:security_incident_desc'] = 'If we ever detect a security incident that affects your [[tutorshort]] data, [[uniname]] will notify you as required by law.';
$string['privacynotice:children'] = 'Children';
$string['privacynotice:children_body'] = '[[tutorshort]] is available only to learners who meet the age requirements of the course they are enrolled in. [[uniname]] does not knowingly collect [[tutorshort]] data from children under the age of 13.';
$string['privacynotice:contact'] = 'Contact';
$string['privacynotice:contact_email'] = '[[uniname]] Contact: {$a}';
$string['privacynotice:contact_privacypage'] = '[[uniname]] Privacy Page: {$a}';
$string['privacynotice:contact_widget'] = 'Within [[tutorshort]]: open the widget, click the gear icon, open the Privacy and data section.';

// --- from newstrings_d.php ---
// Widget header / student-mode attribute strings (templates/chat_widget.mustache).
$string['chat:studentmode_active'] = 'Student mode active (Ctrl+Shift+A to exit)';

// In-drawer help guide panel (templates/chat_widget.mustache).
$string['help:button_title'] = 'Help';
$string['help:button_label'] = 'Help guide';
$string['help:close'] = 'Close help';
$string['help:title'] = 'How to use {$a}';
$string['help:intro'] = '{$a} is your AI learning assistant for this course. It reads the course content and helps you study, practice, and understand the material.';
$string['help:start_title'] = 'Getting started';
$string['help:start_body'] = 'Click any conversation starter to begin, or type your own question. {$a} answers based on the page you are on.';
$string['help:quizzes_title'] = 'Practice quizzes';
$string['help:quizzes_body'] = 'Click <strong>Quiz Me</strong> to get multiple-choice questions from the course content. You will see explanations after each answer and a score summary at the end.';
$string['help:plans_title'] = 'Study plans';
$string['help:plans_body'] = 'Click <strong>Study Plan</strong> to create a personalized week-by-week plan. Tell {$a} your goal, how many hours you can study, and your deadline. You can opt into email reminders.';
$string['help:voice_title'] = 'Voice';
$string['help:voice_body'] = 'Use the mic icon to speak your question.';
$string['help:voice_body_tab'] = 'You can also switch to the Voice tab for a live two-way conversation.';
$string['help:languages_title'] = 'Languages';
$string['help:languages_body'] = 'Click the gear icon and change the language. {$a} supports 46 languages. All labels and responses switch instantly.';
$string['help:data_title'] = 'Your data';
$string['help:data_body'] = 'Your conversations are private to you and the institution. The eraser icon in the header permanently deletes your conversation for this course.';
$string['help:data_download'] = 'For a full data download, or to delete every [[tutorshort]] record across every course, open <strong>My [[tutorshort]] data</strong> from the gear icon → Settings panel. The page also lets you delete the data for one specific course.';

// Moodle mobile app chat view (classes/output/mobile.php).
$string['mobile:greeting'] = 'Hi, {$a}!';
$string['mobile:intro'] = 'I\'m {$a}, your learning assistant. How can I help?';
$string['mobile:chip_concepts'] = 'Key Concepts';
$string['mobile:chip_concepts_prompt'] = 'What are the key concepts in this course?';
$string['mobile:chip_studyplan'] = 'Study Plan';
$string['mobile:chip_studyplan_prompt'] = 'Help me create a study plan';
$string['mobile:chip_quiz'] = 'Quiz Me';
$string['mobile:chip_quiz_prompt'] = 'Quiz me on this course';
$string['mobile:input_placeholder'] = 'Ask a question...';
$string['mobile:clear_history'] = 'Clear history';
$string['mobile:error_generic'] = 'Sorry, something went wrong. Please try again.';

// --- from newstrings_e.php ---
// settings.php — page/nav chrome and select options (i18n extraction batch E).
$string['settingspage:safety'] = 'Safety and privacy';
$string['toc:providerbenchmark'] = 'Provider benchmark';
$string['toc:playground'] = 'Prompt Playground';
$string['toc:course_ai_settings'] = '{$a} AI settings';
$string['settingspage:analytics_blurb'] = 'Cross-course usage analytics, enable/disable AI per course, student feedback, and Learning Radar.';
$string['settings:spend_cap_period_daily'] = 'Daily';
$string['settings:spend_cap_period_weekly'] = 'Weekly';
$string['settings:spend_cap_period_monthly'] = 'Monthly';
$string['settings:voice_providers'] = 'Voice providers';
$string['settings:voice_providers_desc'] = 'Add one row per voice API. Valid provider IDs: openai and xai (Realtime, TTS and STT) and gemini (TTS, and Realtime through Gemini Live when Allow Gemini Live is on; a gemini row is never used for STT). TTS model is optional: leave it blank for the provider default (tts-1 for OpenAI, gemini-3.8-flash-tts for Gemini). Realtime model is optional too: blank uses gpt-realtime-2.1-mini for OpenAI, and for Gemini the Gemini Live model setting. STT model (openai rows) is optional: blank uses whisper-1 until OpenAI shuts it down on 26 February 2027, then gpt-transcribe; the self-hosted server keeps its own model setting, which is never changed. A model that the provider has shut down is replaced at call time by the successor [[tutorshort]] knows for it, and a daily task emails a warning 45 days before a model in use shuts down. <strong>OpenAI retires its text-to-speech models (tts-1, tts-1-hd and gpt-4o-mini-tts) on 6 January 2027 and offers no replacement for the same request.</strong> From that date [[tutorshort]] stops calling them and uses the next row that can speak. Before then, add a gemini row (gemini-3.8-flash-lite-tts is the cheaper Gemini text-to-speech model) and choose it as the Active TTS provider below. The Label is a friendly name you use to pick the active provider for each capability below. Realtime voice and TTS voice can be left blank to use the provider default (shimmer for OpenAI, eve for xAI, Kore for Gemini). A saved key is never shown again, only its last four characters. To replace one, press Change and type the new key. Saving rewrites this list; lines that start with # aren\'t kept.';
$string['settings:voice_active_default'] = '(use first configured or legacy fallback)';
$string['settings:voice_active_stt_default'] = '(selfhosted if configured, else first row or legacy fallback)';
$string['settings:voice_active_stt_selfhosted'] = 'Selfhosted Whisper server (free, uses the URL below)';
$string['settings:soapbox_rubric_link'] = 'Soapbox speech rubric';
$string['settings:soapbox_rubric_link_desc'] = 'Edit the rubric Soapbox scores against, or load a level preset (General, ESL beginner, ESL intermediate, ESL advanced). <a href="{$a}" class="btn btn-sm btn-outline-primary ml-2">Open rubric editor &rarr;</a>';
$string['settings:soapbox_video_quality_low'] = 'Low (360p, ~3 MB/min)';
$string['settings:soapbox_video_quality_standard'] = 'Standard (480p, ~4 MB/min)';
$string['settings:soapbox_video_quality_high'] = 'High (720p, ~9 MB/min)';
$string['settings:survey_frequency_once'] = 'Once per course (default)';
$string['settings:survey_frequency_monthly'] = 'Once per month';
$string['settings:survey_frequency_quarterly'] = 'Once per quarter';
$string['settings:survey_frequency_unlimited'] = 'Every time (no limit)';
$string['settings:usertesting_editor_link'] = 'Edit Testing Tasks';
$string['settings:usertesting_editor_link_desc'] = '<a href="{$a}" class="btn btn-sm btn-outline-primary">Open Task Editor</a>';
$string['settings:prompt_playground_navtitle'] = '[[tutorshort]] Prompt Playground';
$string['settings:whatsapptest_navtitle'] = 'WhatsApp Integration Test';
$string['survey_admin:navtitle'] = 'Survey Editor';
$string['usertesting_admin:navtitle'] = 'Usability Testing Editor';
$string['rubric_admin:navtitle'] = 'Rubric Editor';

// integrity_admin.php — result cards, table, notifications.
$string['integrity:notify_issues'] = '{$a} issue(s) found. See details below.';
$string['integrity:notify_passed'] = 'All {$a} checks passed.';
$string['integrity:last_run'] = 'Last Run';
$string['integrity:passed'] = 'Passed';
$string['integrity:failed'] = 'Failed';
$string['integrity:warnings'] = 'Warnings';
$string['integrity:results_heading'] = 'Test Results';
$string['integrity:col_status'] = 'Status';
$string['integrity:col_check'] = 'Check';
$string['integrity:col_details'] = 'Details';
$string['integrity:norun'] = 'No integrity checks have been run yet. Click "Run Now" to check plugin health, or wait for the daily scheduled task.';

// provider_benchmark.php — export error messages.
$string['benchmark:export_norun'] = 'No benchmark run available to export. Run the benchmark first.';
$string['benchmark:export_unknownformat'] = 'Unknown export format.';

// survey_admin.php — default survey title and new-option placeholder.
$string['survey_admin:default_title'] = '[[tutorshort]] End-of-Course Survey';
$string['survey_admin:new_option'] = 'New option';

// usertesting_admin.php — default task set title and rating-label default.
$string['usertesting_admin:default_title'] = '[[tutorshort]] Usability Test';
$string['usertesting_admin:rating_label_default'] = 'Rate this task';

// --- from newstrings_f.php ---
// Learning Radar delivery endpoint (radar_export.php) and the schedule
// external services (classes/external/*_radar_schedule.php).
$string['radar:err_email_required'] = 'Recipient email is required';
$string['radar:err_slack_webhook_required'] = 'Slack webhook URL is required';
$string['radar:err_teams_webhook_required'] = 'Teams webhook URL is required';
$string['radar:err_unknown_action'] = 'Unknown action';
$string['radar:err_schedule_not_found'] = 'Schedule not found';
$string['radar:err_name_query_required'] = 'Name and query are required';
$string['radar:redash_default_name'] = '[[tutorshort]] Learning Radar — {$a}';

// Learning Radar AMD module alert prefixes (amd/src/learning_radar.js).
$string['radar:js_redash_push_failed'] = 'Redash push failed: {$a}';
$string['radar:js_redash_setup_failed'] = 'Could not load Redash setup: {$a}';
$string['radar:js_send_failed'] = 'Send failed: {$a}';
$string['radar:js_schedule_load_failed'] = 'Could not load schedule: {$a}';
$string['radar:js_save_failed'] = 'Save failed: {$a}';

// Generic passthrough for moodle_exception('error', 'local_ai_course_assistant', '', $text).
// Without this key Moodle renders "local_ai_course_assistant/error" and demotes $a to
// debuginfo, so every existing throw using this pattern was losing its message.

// Realtime voice token endpoint (classes/external/get_realtime_token.php).
$string['realtime:err_disabled'] = 'Voice mode is disabled on this site.';
$string['realtime:err_no_provider'] = 'No voice provider configured for Realtime.';
$string['realtime:err_xai_proxy_unconfigured'] = 'xAI Realtime proxy is not configured. Set xai_proxy_url and xai_proxy_jwt_secret in [[tutorshort]] admin settings, or switch voice to OpenAI.';
$string['realtime:err_xai_proxy_ssrf'] = 'xAI Realtime proxy URL failed SSRF validation.';

// Message-rating ownership check (classes/external/rate_message.php); $a for core 'nopermissions'.
$string['realtime:action_rate_message'] = 'rate this message';

// Learning objectives admin page (objectives_admin.php + template).
$string['objectives:err_invalid_import'] = 'Invalid import payload.';
$string['objectives:err_unknown'] = 'Unknown objective.';
$string['objectives:more_items'] = '… {$a} more';
$string['objectives:move_up'] = 'Move up';
$string['objectives:move_down'] = 'Move down';

// --- from newstrings_g.php ---
$string['soapbox:target_minutes'] = '{$a} min';
$string['starters:badge_quiz'] = 'QUIZ';
$string['starters:badge_voice'] = 'VOICE';
$string['starters:badge_pronunciation'] = 'PRONUNCIATION';
$string['outcomes:csv_code'] = 'Outcome code';
$string['outcomes:csv_benchmark'] = 'Benchmark (%)';
$string['sandbox:code_placeholder'] = '# Write Python here. Click Run.';
$string['sandbox:default_code_comment'] = '# Try this — square the numbers 1 to 10';
$string['quiz:error_parse'] = 'Could not parse quiz JSON.';
$string['quiz:error_noquestions'] = 'No valid questions in AI response.';

$string['radar:js_name_prompt'] = 'Name for the new Redash query:';
$string['radar:js_run_first'] = 'Run a query first.';

// ---------------------------------------------------------------------------
// v7.4.0 model registry, pricing sources, price drift, benchmarks,
// recommendations, monthly spend export, and the embedding-model migration.
// ---------------------------------------------------------------------------

// Model registry admin page (model_registry.php + templates/model_registry.mustache).
$string['modelregistry:navtitle'] = 'Model registry';
$string['modelregistry:title'] = 'Model registry and pricing';
$string['modelregistry:intro'] = 'Every model [[tutorshort]] can bill for, the price it is billed at, and where that price came from. A model with no price is not an error anywhere in the code: its spend simply computes as $0.00. Correct a price here rather than by editing a file — after a release there is no shell and no deploy.';
$string['modelregistry:back_to_settings'] = 'Back to settings';
$string['modelregistry:settings_link'] = 'Model registry';

// Section: unpriced models observed in traffic. The headline of the page.
$string['modelregistry:unpriced_heading'] = 'Unpriced models seen in real traffic';
$string['modelregistry:unpriced_desc'] = 'These models appear in billable calls over the last {$a} days and match no price in the registry, so every one of those calls is currently reported as costing $0.00 — in the analytics pages, in the spend caps, in the anomaly detector and in the monthly export. Give each one a price.';
$string['modelregistry:unpriced_none'] = 'Every model billed in the last {$a} days resolves to a price.';
$string['modelregistry:unpriced_count'] = '{$a} unpriced model(s) in billable traffic';
$string['modelregistry:col_model'] = 'Model';
$string['modelregistry:col_provider'] = 'Provider';
$string['modelregistry:col_calls'] = 'Billable calls';
$string['modelregistry:col_tokens'] = 'Tokens';
$string['modelregistry:col_lastseen'] = 'Last seen';
$string['modelregistry:col_actions'] = 'Actions';
$string['modelregistry:price_it'] = 'Set a price';

// Section: effective merged rate card with provenance.
$string['modelregistry:effective_heading'] = 'Effective prices';
$string['modelregistry:effective_desc'] = 'The merged rate card, in the order it is resolved: the prices shipped in the code, then the legacy JSON override setting, then this registry table. A model name is matched against these keys longest-prefix-first, so <code>gemini-2.5-flash-lite</code> is priced by its own key rather than by <code>gemini-2.5-flash</code>. Prices are US dollars per 1,000,000 tokens.';
$string['modelregistry:effective_none'] = 'No prices are resolvable at all. That is not an expected state — the baseline card ships in the code.';
$string['modelregistry:col_prefix'] = 'Model key';
$string['modelregistry:col_input'] = 'Input';
$string['modelregistry:col_output'] = 'Output';
$string['modelregistry:col_capability'] = 'Capability';
$string['modelregistry:col_context'] = 'Context';
$string['modelregistry:col_status'] = 'Status';
$string['modelregistry:col_layer'] = 'Supplied by';
$string['modelregistry:col_source'] = 'Source';
$string['modelregistry:col_setby'] = 'Set by';
$string['modelregistry:col_updated'] = 'Updated';
$string['modelregistry:col_eol'] = 'End of life';
$string['modelregistry:layer_baseline'] = 'Shipped baseline';
$string['modelregistry:layer_legacy_overrides'] = 'Legacy JSON setting';
$string['modelregistry:layer_table'] = 'This registry';
$string['modelregistry:layer_none'] = 'Nothing';
$string['modelregistry:source_manual'] = 'Entered by an administrator';
$string['modelregistry:source_upstream'] = 'Weekly upstream refresh';
$string['modelregistry:source_drift'] = 'Applied from a drift finding';
$string['modelregistry:source_bundle'] = 'Signed policy bundle';
$string['modelregistry:setby_feed'] = 'Automated feed';
$string['modelregistry:notrecorded'] = 'Not recorded';
$string['modelregistry:edit'] = 'Edit';
$string['modelregistry:manual_wins'] = 'Administrator-entered rows are never overwritten by the weekly refresh or by a drift finding.';

// Section: add or correct a model.
$string['modelregistry:form_heading'] = 'Add or correct a model';
$string['modelregistry:form_desc'] = 'Saving here records you as the author and pins the row against automated feeds. Leave a price empty to say it is unknown; an empty price is not a price of zero.';
$string['modelregistry:field_modelkey'] = 'Model key';
$string['modelregistry:field_modelkey_help'] = 'Lowercase. Either the exact model id the provider reports, or a shorter prefix that should cover a family.';
$string['modelregistry:field_provider'] = 'Provider';
$string['modelregistry:field_capability'] = 'Capability';
$string['modelregistry:field_capability_help'] = 'Free text: chat, embedding, rerank, tts, stt, vision, judge. Not validated, so a new capability needs no code change.';
$string['modelregistry:field_input_rate'] = 'Input price (USD per 1M tokens)';
$string['modelregistry:field_output_rate'] = 'Output price (USD per 1M tokens)';
$string['modelregistry:field_output_rate_help'] = 'For reasoning models this must be the price that includes thinking tokens, because that is what the provider bills.';
$string['modelregistry:field_context_tokens'] = 'Context window (tokens)';
$string['modelregistry:field_eol_date'] = 'End-of-life date';
$string['modelregistry:field_eol_date_help'] = 'The announced retirement or shutoff date, as YYYY-MM-DD. Leave empty when no end of life has been announced — empty means unannounced, not safe. Read as a calendar day in UTC, not in your own timezone, so everyone reading this row plans for the same week.';
$string['modelregistry:field_eol_surface'] = 'End of life applies to';
$string['modelregistry:field_eol_surface_help'] = 'Which API surface the date was announced for: <code>gemini-developer-api</code>, <code>vertex-ai</code>, <code>openai-api</code>, <code>azure-openai</code>, <code>bedrock</code>, or <code>any</code> for every surface. Required whenever a date is entered, and not paperwork: gemini-2.5-flash was reported as retiring on 2026-10-16, which was a Vertex AI lifecycle event and not the Gemini Developer API this site calls. Without the surface, that date raises a production-outage alarm about a model that is not going anywhere. List the surfaces this site actually calls under Price drift so the ones that are not yours stay informational.';
$string['modelregistry:field_status'] = 'Status';
$string['modelregistry:field_notes'] = 'Notes';
$string['modelregistry:field_notes_help'] = 'Where the price came from and when you checked it. This is the only record of that.';
$string['modelregistry:status_active'] = 'Active';
$string['modelregistry:status_deprecated'] = 'Deprecated';
$string['modelregistry:status_candidate'] = 'Candidate';
$string['modelregistry:status_retired'] = 'Retired';
$string['modelregistry:save'] = 'Save model';
$string['modelregistry:delete'] = 'Delete';
$string['modelregistry:delete_confirm'] = 'Delete this registry row? The price falls back to the shipped baseline, which may be a different number or none at all.';
$string['modelregistry:saved_inserted'] = 'Added {$a} to the registry.';
$string['modelregistry:saved_updated'] = 'Updated {$a}.';
$string['modelregistry:saved_skipped'] = 'Nothing was written for {$a}: an administrator-entered row cannot be overwritten by an automated source.';
$string['modelregistry:err_nokey'] = 'A model key is required.';
$string['modelregistry:err_badrate'] = 'Prices must be numbers, or empty for unknown.';
$string['modelregistry:err_badeoldate'] = 'The end-of-life date must be a real calendar date written as YYYY-MM-DD, or empty.';
$string['modelregistry:err_noeolsurface'] = 'An end-of-life date needs the API surface it was announced for. A retirement announced for one surface does not apply to another, and a date with no surface recorded is how a lifecycle notice for a model you do not call becomes a false outage alarm. Use \'any\' if it applies everywhere.';
$string['modelregistry:eol_passed'] = 'Retired {$a} — still being called';
$string['modelregistry:eol_soon'] = 'Retires {$a->date} ({$a->days} days)';
$string['modelregistry:eol_later'] = 'Retires {$a}';
$string['modelregistry:eol_othersurface'] = 'Retires {$a->date} on {$a->surface} — not a surface this site calls';
$string['modelregistry:deleted'] = 'Deleted the registry row for {$a}.';
$string['modelregistry:err_norow'] = 'No registry row with that key.';

// Section: pricing sources.
$string['modelregistry:sources_heading'] = 'Pricing sources';
$string['modelregistry:sources_desc'] = 'A pricing source is a row here, not a class in the code: a URL plus a declarative parse spec. Add a vendor feed without a deploy. Every fetch goes through the outbound-URL allowlist, redirects are not followed, and a source that parsed prices last time and none this time is reported as a regression rather than as an absence of prices.';
$string['modelregistry:sources_none'] = 'No pricing sources are configured. The drift check has nothing to compare the registry against.';
$string['modelregistry:col_name'] = 'Name';
$string['modelregistry:col_url'] = 'URL';
$string['modelregistry:col_format'] = 'Format';
$string['modelregistry:col_enabled'] = 'Enabled';
$string['modelregistry:col_lastfetch'] = 'Last fetch';
$string['modelregistry:col_result'] = 'Result';
$string['modelregistry:source_form_heading'] = 'Add or edit a pricing source';
$string['modelregistry:field_name'] = 'Name';
$string['modelregistry:field_url'] = 'URL';
$string['modelregistry:field_url_help'] = 'https only, unless the host is listed in Moodle\'s trusted-endpoints setting. Redirects are refused, so enter the final URL.';
$string['modelregistry:field_format'] = 'Format';
$string['modelregistry:field_spec'] = 'Parse spec (JSON)';
$string['modelregistry:field_spec_help'] = 'litellm: ignored. openrouter: optional scale and capability. json_generic: inputpath is required; also rowspath, modelpath, outputpath, providerpath, capabilitypath, contextpath, provider, capability, scale, stripvendorprefix. html_regex: pattern (no delimiters) plus groups, for example {"pattern":"([a-z0-9.-]+)\\\\s+$([0-9.]+)\\\\s+$([0-9.]+)","groups":{"model":1,"input":2,"output":3}}. Prices must end up in US dollars per 1,000,000 tokens after scale is applied.';
$string['modelregistry:field_enabled'] = 'Enabled';
$string['modelregistry:format_litellm'] = 'LiteLLM manifest';
$string['modelregistry:format_openrouter'] = 'OpenRouter models API';
$string['modelregistry:format_json_generic'] = 'Generic JSON (dot paths)';
$string['modelregistry:format_html_regex'] = 'HTML or text (regex)';
$string['modelregistry:save_source'] = 'Save source';
$string['modelregistry:source_saved'] = 'Saved the pricing source "{$a}".';
$string['modelregistry:source_deleted'] = 'Deleted the pricing source "{$a}".';
$string['modelregistry:source_enabled'] = 'Enabled "{$a}".';
$string['modelregistry:source_disabled'] = 'Disabled "{$a}".';
$string['modelregistry:err_sourcename'] = 'A source needs a name.';
$string['modelregistry:err_sourceurl'] = 'A source needs an https URL.';
$string['modelregistry:err_sourceformat'] = 'Choose one of the supported source formats.';
$string['modelregistry:err_sourcespec'] = 'The parse spec must be valid JSON, or empty.';
$string['modelregistry:err_nosource'] = 'No pricing source with that id.';
$string['modelregistry:enable'] = 'Enable';
$string['modelregistry:disable'] = 'Disable';
$string['modelregistry:yes'] = 'Yes';
$string['modelregistry:no'] = 'No';
$string['modelregistry:status_ok'] = 'OK';
$string['modelregistry:status_error'] = 'Error';
$string['modelregistry:never_fetched'] = 'Never fetched';

// Section: drift findings.
$string['modelregistry:drift_heading'] = 'Price drift findings';
$string['modelregistry:drift_desc'] = 'What the enabled sources say, compared with what the registry charges. Nothing here has been applied: a price is a number an administrator is accountable for.';
$string['modelregistry:drift_none'] = 'The last check found nothing to report.';
$string['modelregistry:drift_never'] = 'The drift check has never run.';
$string['modelregistry:drift_lastrun'] = 'Last checked {$a}.';
$string['modelregistry:drift_tolerance'] = 'Reporting differences above {$a}%.';
$string['modelregistry:drift_run_now'] = 'Check for drift now';
$string['modelregistry:drift_ran'] = 'Drift check finished: {$a->missing} unpriced, {$a->mismatch} mismatched, {$a->new} unknown to the registry.';
$string['modelregistry:drift_ran_eol'] = '{$a} model(s) in traffic are reaching end of life.';
$string['modelregistry:drift_status_no_sources'] = 'No enabled pricing source, so nothing was compared.';
$string['modelregistry:drift_status_all_sources_failed'] = 'Every enabled pricing source failed. The findings below, if any, are from traffic only.';
$string['modelregistry:drift_truncated'] = '{$a} further finding(s) were not stored. Re-run the check after acting on these.';
$string['modelregistry:drift_col_finding'] = 'Finding';
$string['modelregistry:drift_col_proposed'] = 'Proposed (in / out)';
$string['modelregistry:drift_col_registry'] = 'Registry (in / out)';
$string['modelregistry:drift_col_delta'] = 'Difference';
$string['modelregistry:finding_missing'] = 'Unpriced model in traffic';
$string['modelregistry:finding_mismatch'] = 'Price mismatch';
$string['modelregistry:finding_new'] = 'Unknown to the registry';
$string['modelregistry:finding_eol'] = 'Model reaching end of life';
$string['modelregistry:drift_apply'] = 'Apply this price';
$string['modelregistry:drift_nosource'] = 'No source knows this model. Enter its price by hand.';
$string['modelregistry:drift_applied'] = 'Applied the proposed price for {$a}.';
$string['modelregistry:drift_apply_norates'] = 'That finding carries no price to apply.';
$string['modelregistry:drift_eol_horizon'] = 'Reporting announced retirements within {$a} days.';
$string['modelregistry:drift_eol_noapply'] = 'End-of-life dates are never applied automatically.';
$string['modelregistry:drift_eol_record'] = 'Record the date';

// Section: benchmarks and recommendations.
$string['modelregistry:bench_desc'] = 'A recommendation compares measurements. Where a measurement is missing or was taken on a different question set, release or scale, this says so instead of producing a number.';
$string['modelregistry:function_chat'] = 'Chat tutor';
$string['modelregistry:function_quiz'] = 'Quiz generation and coaching';
$string['modelregistry:function_classifier'] = 'Mastery classifier';
$string['modelregistry:function_rag'] = 'Embeddings and retrieval';
$string['modelregistry:function_analytics'] = 'Analytics and digests';
$string['modelregistry:function_safety'] = 'Safety and integrity reference';
$string['modelregistry:function_soapbox'] = 'Soapbox speech scoring';
$string['modelregistry:col_quality'] = 'Quality';
$string['modelregistry:col_cost'] = 'Cost per call';
$string['modelregistry:col_ttft'] = 'First byte (p50)';
$string['modelregistry:col_verdict'] = 'Verdict';
$string['modelregistry:col_measured'] = 'Measured';
$string['modelregistry:cents'] = '{$a}c';
$string['modelregistry:ms'] = '{$a} ms';
$string['modelregistry:tunables'] = 'Thresholds in force: quality tolerance {$a->epsilon}, savings floor {$a->savingsfloor}, quality margin {$a->margin}, minimum sample {$a->minqualityn}.';

// Section: queue a benchmark.
$string['modelregistry:queue_heading'] = 'Run a benchmark';
$string['modelregistry:queue_desc'] = 'Queues a run on the next cron pass. Each prompt costs two live model calls — the answer, and the rubric judge that scores it — so the sample size is the cost of finding out.';
$string['modelregistry:queue_field_model'] = 'Registry key';
$string['modelregistry:queue_field_function'] = 'Function';
$string['modelregistry:queue_field_samples'] = 'Prompts';
$string['modelregistry:queue_submit'] = 'Queue this benchmark';
$string['modelregistry:queue_err_nokey'] = 'Choose a registry key to benchmark.';
$string['modelregistry:queue_err_function'] = 'Choose which function this benchmark stands for.';
$string['modelregistry:queue_noeligible'] = 'Add a model to the registry first; a benchmark is filed against a registry key.';
$string['modelregistry:learned_heading'] = 'Capability facts learned from providers';
$string['modelregistry:learned_desc'] = 'When a provider rejects a request because a model no longer takes a parameter, [[tutorshort]] changes that one parameter, retries once, and remembers the fix here so the next request is right the first time. Forget a fact to put the model back on the shipped rules.';
$string['modelregistry:learned_none'] = 'No provider has rejected a request shape yet.';
$string['modelregistry:col_field'] = 'Capability';
$string['modelregistry:col_value'] = 'Learned value';
$string['modelregistry:col_evidence'] = 'What the provider said';
$string['modelregistry:forget'] = 'Forget';
$string['modelregistry:forget_confirm'] = 'Forget this fact? The next request to this model uses the shipped rules again.';
$string['modelregistry:forget_done'] = 'Fact forgotten. The next request to this model uses the shipped rules.';
$string['modelregistry:forget_missing'] = 'That fact no longer exists.';
$string['event:model_capability_learned'] = 'Model capability learned from a provider';

// Benchmark result rendering (specified by the benchmark stage's manifest).
$string['bench:heading'] = 'Benchmark results';
$string['bench:run_now'] = 'Benchmark this model';
$string['bench:queued'] = 'Benchmark queued; it runs on the next cron pass.';
$string['bench:status_queued'] = 'Queued';
$string['bench:status_running'] = 'Running';
$string['bench:status_complete'] = 'Complete';
$string['bench:status_failed'] = 'Failed';
$string['bench:quality_of'] = '{$a->raw} / {$a->max}';
$string['bench:quality_n'] = 'over {$a} scored items';
$string['bench:not_comparable'] = 'Below the comparability floor ({$a} scored items) — shown for reference only';
$string['bench:comparable_group'] = 'Question set: {$a}';
$string['bench:release_stamp'] = 'Measured on [[tutorshort]] {$a}';
$string['bench:no_results'] = 'No benchmark has been stored for this model yet.';
$string['bench:grade_smoke'] = 'SMOKE ONLY — {$a} fixtures is a regression check, not a decision instrument';
$string['bench:grade_decision'] = 'Decision-grade — {$a} fixtures';
$string['bench:recent_runs'] = 'Recent runs';

// Recommendation card (specified by the recommender stage's manifest).
$string['rec:cardtitle'] = 'Model recommendations';
$string['rec:currentmodel'] = 'Currently configured: {$a}';
$string['rec:inherited'] = 'inherited from the site model';
$string['rec:unmeasured'] = 'Unmeasured';
$string['rec:unmeasuredintro'] = 'These functions have no comparable benchmark. No score is assumed for them.';
$string['rec:projectedmonthly'] = 'Projected monthly change: {$a}';
$string['rec:novolume'] = 'No billable calls observed in the last 30 days, so no monthly figure is projected.';
$string['rec:sharedvolume'] = 'This call volume is shared with {$a}; do not add the projections together.';
$string['rec:verdict_cost_saving'] = 'Cheaper, same quality';
$string['rec:verdict_quality_gain'] = 'Better, no dearer';
$string['rec:verdict_no_material_gain'] = 'No material gain';
$string['rec:verdict_not_comparable'] = 'Not comparable';
$string['rec:nc_run_not_complete'] = 'The run never finished.';
$string['rec:nc_missing_metric'] = 'The run recorded no quality score or no cost per call.';
$string['rec:nc_low_quality_n'] = 'Scored on only {$a->n} items, below the floor of {$a->floor}.';
$string['rec:nc_release_mismatch'] = 'Measured on release {$a->runrelease}, not {$a->release}.';
$string['rec:nc_fixture_mismatch'] = 'Measured with a different harness, fixture set or metric.';
$string['rec:nr_not_configured'] = 'No model is configured for this function.';
$string['rec:nr_no_benchmarks'] = 'Nothing has been benchmarked for this function yet.';
$string['rec:nr_current_unmeasured'] = 'The configured model has never been benchmarked, so alternatives cannot be compared against it.';
$string['rec:nr_current_not_comparable'] = 'The configured model\'s benchmark is not comparable: {$a}';
$string['rec:nr_no_comparable_candidates'] = 'No benchmarked alternative is comparable.';
$string['rec:nr_no_material_gain'] = 'No comparable alternative clears the savings floor or the quality margin.';

// Price-drift settings and task (specified by the drift stage's manifest).
$string['task:model_price_drift_check'] = 'Model price drift check';
$string['task:run_model_benchmark'] = 'Benchmark a model';
$string['pricedrift:heading'] = 'Price drift';
$string['settings:radar_batch_heading'] = 'Learning Radar: offline batch tier';
$string['settings:radar_batch_heading_desc'] = 'Scheduled Learning Radar reports can be sent to the AI provider\'s offline batch tier, which costs 50% less on both input and output tokens in exchange for a turnaround of up to 24 hours. Only the SCHEDULED reports are eligible: the ad-hoc Learning Radar you run from this page streams its answer to your browser and always stays synchronous, as does every learner-facing feature. Batch spend is recorded against a model name prefixed with <code>batch/</code>, so the AI Spend dashboard shows the discounted rate rather than list price.';
$string['settings:radar_batch_enabled'] = 'Submit scheduled reports to the batch tier';
$string['settings:radar_batch_enabled_desc'] = 'Off by default. When on, each scheduled report is submitted at the batch rate and delivered when the provider finishes it, which may be any time within 24 hours; the schedule shows a "submitted" status until then. Schedules whose provider has no batch tier keep running synchronously, so a report is never lost to this setting. Turning it off returns every schedule to the synchronous path on the next run, and any batch still in flight is still collected and delivered.';
$string['pricedrift:enabled'] = 'Enable the daily price-drift check';
$string['pricedrift:enabled_desc'] = 'Once a day, fetch every enabled pricing source, compare it against the model registry, and record proposed corrections. Nothing is applied automatically: an unpriced model reports spend as $0.00 rather than as an error, and a price is a number an administrator is accountable for. Emails the spend-notification recipients when a model in real traffic has no price, or a price has drifted.';
$string['pricedrift:tolerance'] = 'Price mismatch tolerance (%)';
$string['pricedrift:tolerance_desc'] = 'How far a source price may differ from the registry price before it is reported. Default 1%.';
$string['pricedrift:eol_horizon'] = 'End-of-life warning horizon (days)';
$string['pricedrift:eol_horizon_desc'] = 'How far ahead an announced model retirement starts being reported. The drift check watches price; without this nothing watches lifecycle, and a genuine retirement arrives as a production outage rather than as a warning — a model keeps working and keeps billing right up until it stops, and then every call fails at once. Default 60 days, because replacing a production model is a bake-off, a settings change and a deploy, not an afternoon. A retirement whose date has already passed is always reported, whatever this is set to.';
$string['pricedrift:eol_surfaces'] = 'API surfaces this site calls';
$string['pricedrift:eol_surfaces_desc'] = 'Comma-separated, for example <code>gemini-developer-api,openai-api</code>. An announced retirement is only alerted on when it was announced for one of these surfaces; the rest are still shown, labelled as not yours. Leave empty to alert on every recorded end of life. This exists because of a real near-miss: gemini-2.5-flash was reported as retiring on 2026-10-16, which was true of the Vertex AI lifecycle and not of the Gemini Developer API this plugin calls. Being paged once about a non-event teaches people to ignore the next page.';

// Benchmark settings (specified by the benchmark stage's manifest).
$string['settings:bench_heading'] = 'Model benchmarks';
$string['settings:bench_heading_desc'] = 'A benchmark run answers 50 prompts and has a judge model score each answer against a rubric, then stores one row: rubric mean, cost per call, and time to first byte. Runs are queued from the model registry page and executed by cron.';
$string['settings:bench_default_samples'] = 'Prompts per run';
$string['settings:bench_default_samples_desc'] = 'How many prompts a benchmark queued from the web sends. Each prompt costs two live model calls — the answer and the judge — so this is the cost dial. Capped at 50 in code, which is both the size of the golden set and what keeps one run inside the provider rate limit.';
$string['settings:bench_min_quality_n'] = 'Comparability floor (scored items)';
$string['settings:bench_min_quality_n_desc'] = 'The fewest scored items a stored run may have and still be compared with another run. Runs below the floor are kept and shown, labelled as reference only, so a three-prompt smoke run can never outrank a fifty-prompt result. Leave at 0 to use the built-in default; a floor of 0 would defeat the guard.';
$string['settings:bench_judge_provider'] = 'Judge provider';
$string['settings:bench_judge_provider_desc'] = 'Provider for the model that scores the answers. Keep it out of the contestant pool: a model must not grade itself.';
$string['settings:bench_judge_model'] = 'Judge model';
$string['settings:bench_judge_model_desc'] = 'Model that scores the answers. Changing it changes the meaning of every score taken afterwards, which is why each run records the judge it used and the plugin release it ran on.';

// Recommender settings (specified by the recommender stage's manifest).
$string['rec:settingname_epsilon'] = 'Quality tolerance';
$string['rec:settingdesc_epsilon'] = 'How much measured quality (0-1) a cheaper model may give up before [[tutorshort]] stops recommending it. 0 means none.';
$string['rec:settingname_savingsfloor'] = 'Minimum cost saving';
$string['rec:settingdesc_savingsfloor'] = 'A cheaper model is only recommended when it cuts cost per call by more than this fraction.';
$string['rec:settingname_margin'] = 'Quality margin';
$string['rec:settingdesc_margin'] = 'A better model is recommended on quality alone when it beats the current model by at least this much at no higher cost per call.';
$string['rec:settingname_minqualityn'] = 'Minimum benchmark sample';
$string['rec:settingdesc_minqualityn'] = 'Benchmark runs scored on fewer items than this are reported as not comparable instead of being used.';

// Monthly spend export (specified by the spend-export stage's manifest).
$string['settings:spend_export_key'] = 'Spend export key';
$string['settings:spend_export_key_desc'] = 'Bearer key for the monthly AI-spend export endpoint at <code>/local/ai_course_assistant/spend_export.php</code>, which the spend dashboard pulls once a month. Leave empty to switch the endpoint off — it then returns 404 to every request. The key is accepted ONLY in an <code>Authorization: Bearer</code> header, never in the URL. Generate a long random value; anyone holding it can read whole-site AI spend. Every successful export is recorded in the plugin audit log.';

// RAG rerank length gate and embedding input type (specified by the RAG stage's manifest).
$string['settings:rerank_min_query_chars'] = 'Rerank: minimum query length';
$string['settings:rerank_min_query_chars_desc'] = 'Skip the re-ranker for queries this many characters long or shorter. Short queries are keyword-shaped and the re-ranker adds almost nothing over cosine similarity on two or three words. Measured on the RAG fixture set: gating at 50 scored 67.7% recall against 67.2% for always-on, at about a third of the cost. Set to 0 to re-rank every query. Skipped re-ranks are recorded in the message log as "[Rerank skipped: short_query]" so you can confirm the gate is working.';
$string['settings:embed_input_type_mode'] = 'Embedding input type';
$string['settings:embed_input_type_mode_desc'] = 'Voyage embeddings only. Voyage projects text differently depending on whether it is being indexed or searched for. <b>Asymmetric</b> sends <code>input_type=query</code> on the retrieval call and <code>input_type=document</code> on the index call, which is what Voyage intends. <b>Shared space</b> sends <code>input_type=document</code> for both. Asymmetric retrieves better on this corpus, measured twice: +30.8 pp recall on voyage-3.5 (2026-08-21) and +24.1 pp on voyage-4-large (2026-09-10), both on production-shaped fixture sets. Pick asymmetric unless you are mid-migration; shared is migration insurance only, because projecting both sides the same way lets you change the query model later without re-embedding the corpus. Asymmetric is the shipped default from 7.4.5 onward. Sites installed before 7.4.5 keep whatever they had, so if this site predates 7.4.5 and has never touched this setting, check it. Switching needs no re-index: only the query-side projection changes. <b>This is not asymmetric model pairing</b> (indexing with a larger Voyage model than you query with). Pairing is governed by the embedding query model setting, not this one, and it did not reproduce a gain here: a wash for voyage-4-lite, 1.0 pp worse for voyage-4.';
$string['settings:embed_input_type_shared'] = 'Shared space (migration insurance; retrieves worse)';
$string['settings:embed_input_type_asymmetric'] = 'Asymmetric query/document (recommended)';

// Embedding-model migration settings and page section (rag_admin.php).
$string['settings:embed_migration_heading'] = 'Embedding model migration';
$string['settings:embed_migration_heading_desc'] = 'Changing the embedding model or its width invalidates every stored vector: the retriever refuses to score a query against chunks from a different embedding space, so a course retrieves nothing rather than retrieving badly. These settings describe the model you are moving TO. Courses are then re-embedded one at a time from the RAG index page, writing the new vectors alongside the old ones, and the live settings above keep serving retrieval until you change them yourself.';
$string['settings:embed_migration_target_provider'] = 'Target embedding provider';
$string['settings:embed_migration_target_provider_desc'] = 'Leave empty to migrate within the provider already configured above.';
$string['settings:embed_migration_target_model'] = 'Target embedding model';
$string['settings:embed_migration_target_model_desc'] = 'Model name to embed with during the migration, for example <code>voyage-4-large</code>. Empty means no migration is configured and the RAG index page offers none.';
$string['settings:embed_migration_target_dimensions'] = 'Target embedding width';
$string['settings:embed_migration_target_dimensions_desc'] = 'Vector width to request during the migration. 0 means the model\'s native width. Voyage accepts 256, 512, 1024 and 2048; a width the model does not offer is omitted from the request rather than sent, which would silently give you the native width instead of the one you asked for.';
$string['settings:embed_migration_target_apikey'] = 'Target provider API key';
$string['settings:embed_migration_target_apikey_desc'] = 'Only needed when the target provider differs from the one configured above. Empty means use the existing embedding key.';
$string['embedmigration:heading'] = 'Embedding model migration';
$string['embedmigration:desc'] = 'One queued task per course, so the work spreads across cron runs and a failure retries one course instead of restarting everything. New vectors are written alongside the existing ones — nothing is deleted before its replacement exists — and the live embedding settings are not touched, so retrieval keeps working throughout. Flip the settings yourself once every course reports complete.';
$string['embedmigration:notarget'] = 'No migration target is configured. Set a target embedding model in the plugin settings to enable this.';
$string['embedmigration:target_summary'] = 'Migrating to <strong>{$a->model}</strong> ({$a->provider}) at {$a->dimensions}. Currently serving <strong>{$a->currentmodel}</strong> at {$a->currentdimensions}.';
$string['embedmigration:target_native'] = 'the model\'s native width';
$string['embedmigration:same_as_live'] = 'The migration target matches the live embedding settings, so this re-embeds in place rather than building a second index.';
$string['embedmigration:col_migrated'] = 'At target model';
$string['embedmigration:col_state'] = 'Migration';
$string['embedmigration:state_noindex'] = 'Nothing indexed';
$string['embedmigration:state_notstarted'] = 'Not started';
$string['embedmigration:state_partial'] = '{$a}% migrated';
$string['embedmigration:state_complete'] = 'Complete';
$string['embedmigration:state_queued'] = 'Queued';
$string['embedmigration:state_running'] = 'Running';
$string['embedmigration:queue_one'] = 'Migrate';
$string['embedmigration:queue_all'] = 'Queue every unmigrated course';
$string['embedmigration:queue_all_confirm'] = 'Queue one migration task per unmigrated course? Each course re-embeds its whole index, which is billable.';
$string['embedmigration:queued_one'] = 'Queued the embedding migration for {$a}.';
$string['embedmigration:queued_many'] = 'Queued {$a} course migration(s). They run on the next cron passes.';
$string['embedmigration:queued_none'] = 'Nothing to queue: every course is already migrated, queued or running.';
$string['embedmigration:already_queued'] = 'That course is already queued or running.';
$string['embedmigration:progress'] = '{$a->done} of {$a->total} course(s) complete, {$a->pending} still to do.';
$string['embedmigration:all_complete'] = 'Every indexed course has been re-embedded with {$a}. Change the live embedding settings now; retrieval switches to the new vectors as soon as you save.';
$string['embedmigration:purge_heading'] = 'Superseded vectors';
$string['embedmigration:purge_desc'] = 'Chunks still stored against an older embedding model, where a vector for the same chunk already exists under the live model. The retriever ignores them; they only occupy space. {$a} row(s) qualify.';
$string['embedmigration:purge_none'] = 'No superseded vectors are held.';
$string['embedmigration:purge'] = 'Delete superseded vectors';
$string['embedmigration:purge_confirm'] = 'Delete every superseded vector? Only chunks that already have a vector under the live embedding model are removed.';
$string['embedmigration:purged'] = 'Deleted {$a} superseded vector row(s).';
$string['embedmigration:faq_heading'] = 'Site FAQ index';
$string['embedmigration:faq_state'] = 'The FAQ is embedded once for the whole site, against {$a}.';
$string['embedmigration:faq_none'] = 'The FAQ is not indexed.';
$string['embedmigration:faq_stale'] = 'The FAQ was embedded with a model the live settings no longer use, so it is invisible to retrieval and the prompt falls back to injecting it inline. Re-embed it.';
$string['embedmigration:faq_reembed'] = 'Re-embed the FAQ';
$string['embedmigration:faq_reembedded'] = 'Re-embedded the FAQ: {$a} chunk(s).';
$string['embedmigration:faq_error'] = 'The FAQ could not be re-embedded: {$a}';
$string['task:migrate_course_embeddings'] = 'Migrate one course to a new embedding model';
$string['task:rebuild_course_index'] = 'Rebuild one course\'s RAG index after the 7.12.2 visibility change';
$string['settings:embed_migration_provider_inherit'] = 'Use the provider configured above';

// Python sandbox runtime location (v7.6.1, CONTRIB-10574 #271).
$string['settings:code_sandbox_pyodide_baseurl'] = 'Python runtime location';
$string['settings:code_sandbox_pyodide_baseurl_desc'] = 'The https base URL the Python sandbox loads the Pyodide runtime from, for example <code>https://cdn.jsdelivr.net/pyodide/v0.27.0/full/</code>. The runtime is about 10 MB and is fetched by each learner\'s browser, so whoever serves this URL learns the IP address and browser of every learner who opens the sandbox. If that\'s a third-party CDN, say so in your site\'s privacy notice, or host a copy of the Pyodide release on your own site and point this at it. Leave this blank (the default) and the sandbox stays off, whatever the course and site toggles say. Nothing is requested until you fill it in.';
$string['sandbox:noruntimeurl'] = 'The Python sandbox is on for this course, but the site has no Python runtime location set, so there\'s nothing to load. An administrator can set one in the plugin settings.';

$string['privacy:metadata:analytics_export'] = 'When the analytics export is configured, the analytics platform the site administrator set up (such as Redash) collects usage data from this site with an export key, and Learning Radar can save its questions and answers there. Learners are shown under a pseudonym unless an administrator has allowed exports with real identities. The platform keeps its own copy under its own retention, and erasing the learner\'s data in Moodle doesn\'t remove it.';
$string['privacy:metadata:analytics_export:feedback'] = 'The learner\'s rating and comment on the tutor, and, only in exports with real identities, the browser, operating system, device, screen size and page they sent it from.';
$string['privacy:metadata:analytics_export:learner'] = 'A pseudonym for the learner, or, only when an administrator has allowed exports with real identities, their user id, first name and last name.';
$string['privacy:metadata:analytics_export:radarreport'] = 'Learning Radar questions asked by staff and the answers generated, which may describe learner activity in the course.';
$string['privacy:metadata:analytics_export:survey'] = 'The learner\'s survey answers.';
$string['privacy:metadata:analytics_export:transcript'] = 'Text from learners\' chat messages: the opening words of common questions and, when that section is requested, an excerpt of course conversations.';
$string['privacy:metadata:analytics_export:usage'] = 'How many messages the learner sent in a course and when they were last active.';
$string['privacy:metadata:browser_speech'] = 'When the learner or the site chooses the browser\'s own speech recognition (for typing by voice, voice conversations or Soapbox), or the browser reads replies aloud with its own voices, the browser may send the audio or text to its maker\'s servers (for example Google for Chrome or Apple for Safari). That happens inside the browser: the plugin doesn\'t send it and can\'t control or see it.';
$string['privacy:metadata:browser_speech:audio'] = 'The learner\'s voice, which the browser may send to its maker for recognition.';
$string['privacy:metadata:browser_speech:text'] = 'Text the browser reads aloud, which it may send to its maker if it uses an online voice.';

// Privacy: the sandbox runtime request (v7.6.1, CONTRIB-10574 #271).
$string['privacy:metadata:code_sandbox_runtime'] = 'When the Python sandbox is enabled, the learner\'s browser downloads the Python runtime from the location the site administrator configured, which may belong to a third party. Code written in the sandbox and its output stay on the device and are never sent anywhere.';
$string['privacy:metadata:code_sandbox_runtime:ipaddress'] = 'The learner\'s IP address, disclosed to whoever serves the runtime by the act of requesting it.';
$string['privacy:metadata:code_sandbox_runtime:useragent'] = 'The learner\'s browser and operating system, sent as the user agent of that request.';

$string['privacy:metadata:core_ai'] = 'When the site sends tutoring requests through Moodle\'s AI subsystem, the same content listed for the AI provider goes through it, and the AI subsystem keeps its own record of each request.';
$string['privacy:metadata:embedding_provider'] = 'When course search (retrieval) is enabled, the learner\'s question is sent to the embedding and reranking service the site administrator configured, which may be a different company from the AI provider, to find the parts of the course that answer it. The course passages sent with it may include glossary entries that learners wrote.';
$string['privacy:metadata:embedding_provider:query'] = 'The text of the learner\'s question and, when history is chosen by relevance (the default), the text of their earlier messages in the conversation.';
$string['privacy:metadata:preference:avatar'] = 'The avatar the learner chose for the tutor.';
$string['privacy:metadata:preference:consent_given'] = 'When the learner accepted the notice about using the AI tutor.';
$string['privacy:metadata:preference:digest_optin'] = 'Whether the learner wants the progress digest email for a course (one preference per course, named with the course id).';
$string['privacy:metadata:preference:intro_dismissed'] = 'Whether the learner closed the tutor\'s introduction.';
$string['privacy:metadata:preference:last_courseid'] = 'The last course in which the learner opened the tutor.';
$string['privacy:metadata:preference:outreach_milestones'] = 'Whether the learner agreed to milestone emails.';
$string['privacy:metadata:soapbox_storage'] = 'When Soapbox presentations are enabled and object storage is configured, the learner\'s recording and the files that go with it are uploaded to the Amazon S3 bucket the site administrator configured. The learner\'s browser uploads them and plays them back directly. The plugin deletes them at the end of the retention window, when the assignment or course is deleted, and when the learner\'s data is erased, with these exceptions: the retention task doesn\'t delete recordings PresenterAI\'s importer holds; a file uploaded for an attempt that was never finished has no record, so the plugin can\'t find it; a delete that fails isn\'t retried, except a failed recording delete in the retention task, which is tried again on its next run; and while object storage is no longer configured, erasing a learner\'s data removes the rows but leaves the files in the bucket. Administrators should set a lifecycle rule on the storage prefix as a backstop.';
$string['privacy:metadata:soapbox_storage:frames'] = 'A sheet of still frames of the learner, taken in the browser from the video recording, used for body-language feedback.';
$string['privacy:metadata:soapbox_storage:ipaddress'] = 'The learner\'s IP address and browser user agent, disclosed to the storage service when their browser uploads or plays back a file.';
$string['privacy:metadata:soapbox_storage:objectkey'] = 'The name each file is stored under, which contains the course id and the learner\'s user id.';
$string['privacy:metadata:soapbox_storage:recording'] = 'The learner\'s presentation recording: video with sound, or audio only.';
$string['privacy:metadata:soapbox_storage:slidedeck'] = 'The PDF slide deck the learner uploads with the recording, if the assignment allows slides.';
$string['privacy:metadata:talking_avatar'] = 'When the talking avatar is enabled, the learner talks to an avatar from the vendor the site administrator configured (D-ID, HeyGen, Tavus or Synthesia). The conversation runs in the learner\'s browser, which connects to the vendor directly.';
$string['privacy:metadata:talking_avatar:audio'] = 'The learner\'s voice during the avatar conversation, from the microphone.';
$string['privacy:metadata:talking_avatar:ipaddress'] = 'The learner\'s IP address and browser user agent, disclosed to the vendor and to the location the avatar software is loaded from.';
$string['privacy:metadata:talking_avatar:video'] = 'The learner\'s camera image, if the vendor\'s session asks for the camera and the learner allows it.';
$string['privacy:metadata:usertesting_form'] = 'Only when an administrator sets an external form URL for usability testing and the learner opens it, the learner\'s browser opens that form (for example Google Forms or Typeform) with details about them filled into the address. The form\'s owner keeps what it receives under its own retention, and erasing the learner\'s data in Moodle doesn\'t remove it.';
$string['privacy:metadata:usertesting_form:courseid'] = 'The id of the course the learner was in.';
$string['privacy:metadata:usertesting_form:usage'] = 'How many messages the learner sent in the session and how many minutes the session lasted.';
$string['privacy:metadata:usertesting_form:userid'] = 'The learner\'s Moodle user id.';
$string['privacy:metadata:whatsapp_delivery'] = 'When WhatsApp study reminders are enabled and a learner subscribes to them, each reminder is sent to the WhatsApp messaging provider the site administrator configured (such as Twilio), which delivers it to the learner\'s phone. The provider keeps its own record of each message under its own retention, and erasing the learner\'s data in Moodle doesn\'t remove it.';
$string['privacy:metadata:whatsapp_delivery:message'] = 'The reminder text: the course name, a study tip and a link that is unique to the learner for turning the reminders off.';
$string['privacy:metadata:whatsapp_delivery:phonenumber'] = 'The phone number the learner gave for reminders.';
$string['privacy:metadata:widget_cdn'] = 'Only when the site administrator sets a CDN location for the tutor (off by default), the learner\'s browser downloads the tutor\'s script and stylesheet from that location on every course page, which may belong to a third party. Nothing the learner writes is sent there.';
$string['privacy:metadata:widget_cdn:ipaddress'] = 'The learner\'s IP address, disclosed to whoever serves the files by the act of requesting them.';
$string['privacy:metadata:widget_cdn:useragent'] = 'The learner\'s browser and operating system, sent as the user agent of that request.';

// v7.8.0: automatic model upgrades.
$string['autoupgrade:title'] = 'Model upgrades';
$string['autoupgrade:navtitle'] = '[[tutorshort]] model upgrades';
$string['autoupgrade:intro'] = '[[tutorshort]] looks for newer models from the providers it already uses, tests each candidate against the model it would replace (same prompts, same answer budget, same judge, in the same run), and switches only when the candidate is the same price or cheaper per answer, as good, as safe and as reliable, twice in a row. Every switch is watched for 48 hours on live traffic and rolled back if it gets worse.';
$string['autoupgrade:l_statusheading'] = 'Status';
$string['autoupgrade:l_mode'] = 'Mode';
$string['autoupgrade:l_budget'] = 'Testing budget';
$string['autoupgrade:l_changemode'] = 'Change';
$string['autoupgrade:l_discover'] = 'Discover models now';
$string['autoupgrade:l_rolesheading'] = 'Roles';
$string['autoupgrade:l_current'] = 'Current model';
$string['autoupgrade:l_profile'] = 'Capability profile';
$string['autoupgrade:l_policy'] = 'Upgrades';
$string['autoupgrade:l_nocandidates'] = 'No candidates. Discovery marks models from the same provider at a comparable price.';
$string['autoupgrade:l_colpasses'] = 'Passes';
$string['autoupgrade:l_collast'] = 'Last evaluation';
$string['autoupgrade:l_evaluate'] = 'Evaluate now';
$string['autoupgrade:l_evaluating'] = 'Queued or running';
$string['autoupgrade:l_switch'] = 'Switch';
$string['autoupgrade:l_switchconfirm'] = 'Switch this role to the candidate now? The change is watched for 48 hours and can be rolled back.';
$string['autoupgrade:l_evalsheading'] = 'Evaluations';
$string['autoupgrade:l_noevals'] = 'No evaluations yet.';
$string['autoupgrade:l_colwhen'] = 'When';
$string['autoupgrade:l_colrole'] = 'Role';
$string['autoupgrade:l_colcandidate'] = 'Candidate';
$string['autoupgrade:l_colincumbent'] = 'Current model';
$string['autoupgrade:l_colcost'] = 'Spent / estimate';
$string['autoupgrade:l_colgate'] = 'Gate checks';
$string['autoupgrade:l_switchesheading'] = 'Switches and rollbacks';
$string['autoupgrade:l_noswitches'] = 'No switches yet.';
$string['autoupgrade:l_colfrom'] = 'From';
$string['autoupgrade:l_colto'] = 'To';
$string['autoupgrade:l_colmode'] = 'How';
$string['autoupgrade:l_colreason'] = 'Reason';
$string['autoupgrade:l_coluntil'] = 'Watched until';
$string['autoupgrade:l_rollback'] = 'Roll back';
$string['autoupgrade:l_rollbackconfirm'] = 'Put the previous model back now?';
$string['autoupgrade:l_manage'] = 'Review or forget learned facts on the model registry page';
$string['autoupgrade:l_notinuse'] = 'not in use';
$string['autoupgrade:mode_off'] = 'Off: nothing automatic';
$string['autoupgrade:mode_recommend'] = 'Recommend: test candidates and email a recommendation';
$string['autoupgrade:mode_auto'] = 'Automatic: test candidates and switch when one passes';
$string['autoupgrade:budget_line'] = '${$a->spent} of ${$a->limit} spent this month (${$a->left} left)';
$string['autoupgrade:last_discovery'] = 'Discovery last ran {$a}.';
$string['autoupgrade:never_discovered'] = 'Discovery has not run yet.';
$string['autoupgrade:role_chat'] = 'Chat (primary model)';
$string['autoupgrade:role_premium'] = 'Premium tier';
$string['autoupgrade:role_failover'] = 'Failover';
$string['autoupgrade:role_quiz'] = 'Quiz generation';
$string['autoupgrade:role_essay'] = 'Essay scoring';
$string['autoupgrade:role_classifier'] = 'Mastery classifier';
$string['autoupgrade:role_safety'] = 'Safety reference';
$string['autoupgrade:role_soapbox'] = 'Soapbox scoring';
$string['autoupgrade:not_configured'] = 'Not configured (inherits the chat model)';
$string['autoupgrade:policy_auto'] = 'Evaluated, and switched automatically in Automatic mode';
$string['autoupgrade:policy_recommend'] = 'Evaluated and recommended; an administrator switches it';
$string['autoupgrade:policy_none'] = 'Candidates listed only: no benchmark measures this role\'s task';
$string['autoupgrade:cand_candidate'] = 'Candidate';
$string['autoupgrade:cand_passed'] = 'Passed once';
$string['autoupgrade:cand_eligible'] = 'Eligible';
$string['autoupgrade:cand_failed'] = 'Failed';
$string['autoupgrade:cand_switched'] = 'In use';
$string['autoupgrade:cand_rolledback'] = 'Rolled back';
$string['autoupgrade:cand_retired'] = 'No longer listed';
$string['autoupgrade:eval_queued'] = 'Queued';
$string['autoupgrade:eval_running'] = 'Running';
$string['autoupgrade:eval_complete'] = 'Complete';
$string['autoupgrade:eval_failed'] = 'Failed';
$string['autoupgrade:eval_skipped'] = 'Not run';
$string['autoupgrade:gate_pass'] = 'Passed:';
$string['autoupgrade:gate_fail'] = 'Did not pass:';
$string['autoupgrade:how_auto'] = 'Automatic';
$string['autoupgrade:how_manual'] = 'By an administrator';
$string['autoupgrade:switch_watching'] = 'Watching';
$string['autoupgrade:switch_kept'] = 'Kept';
$string['autoupgrade:switch_rolledback'] = 'Rolled back';
$string['autoupgrade:switch_superseded'] = 'Changed since by an administrator';
$string['autoupgrade:block_role'] = 'This role cannot be switched from here.';
$string['autoupgrade:block_emergency'] = 'An emergency control is engaged, so no model is switched until it is restored.';
$string['autoupgrade:block_allowlist'] = 'The setting {$a} is not one a switch may change without a person, so this role is switched by hand.';
$string['autoupgrade:block_bundle'] = 'The setting {$a} is managed by the signed policy bundle. Change the model in the bundle instead.';
$string['autoupgrade:block_reasoning'] = 'Reasoning effort is one setting for the whole site, and the {$a} role also runs a thinking model that was not tested at the new level. Switch by hand if that is what you want.';
$string['autoupgrade:block_reasoning_course'] = 'Reasoning effort is one setting for the whole site, and a course uses its own thinking model ({$a}) that wasn\'t tested at the new level. Switch by hand if that\'s what you want.';
$string['autoupgrade:block_watching'] = 'A switch of this role is still being watched. Wait until it is kept or rolled back.';
$string['autoupgrade:block_noeval'] = 'This candidate has no completed evaluation.';
$string['autoupgrade:block_gate'] = 'This candidate\'s last evaluation did not pass the gate.';
$string['autoupgrade:block_changed'] = 'The role\'s model changed after the evaluation, so it no longer compares the right pair. Evaluate again.';
$string['autoupgrade:switched'] = 'Switched {$a->role} to {$a->model}. It is watched for 48 hours.';
$string['autoupgrade:rolledback'] = 'Rolled back the {$a} switch.';
$string['autoupgrade:rollback_missing'] = 'That switch cannot be rolled back.';
$string['autoupgrade:rollback_superseded'] = 'The settings were changed after the switch, so nothing was rolled back.';
$string['autoupgrade:rollback_by_admin'] = 'Rolled back by an administrator.';
$string['autoupgrade:queued'] = 'Evaluation queued. It runs on the next cron pass and takes several minutes.';
$string['autoupgrade:discovered'] = 'Discovery listed {$a->providers} provider(s), registered {$a->registered} model(s) and marked {$a->candidates} candidate(s). Providers that could not be listed: {$a->errors}.';
$string['autoupgrade:why_manual_role'] = 'This role is not switched automatically.';
$string['autoupgrade:why_recommend_mode'] = 'Automatic model upgrades are in Recommend mode.';
$string['autoupgrade:mail_switched_subject'] = '[[[tutorshort]]] {$a->role} switched to {$a->to}';
$string['autoupgrade:mail_switched_body'] = '[[tutorshort]] switched the {$a->role} role from {$a->from} to {$a->to}.

It passed every check against the current model, measured in the same run, twice in a row:
{$a->gate}

The new model is watched on live traffic for {$a->hours} hours and rolled back automatically if errors, cut-off answers, refusals or cost per answer get worse. You can roll it back yourself at any time:
{$a->url}';
$string['autoupgrade:mail_rolledback_subject'] = '[[[tutorshort]]] {$a->role} rolled back to {$a->from}';
$string['autoupgrade:mail_rolledback_body'] = '[[tutorshort]] put the {$a->role} role back from {$a->to} to {$a->from}.

Why: {$a->reason}

The candidate will not be tried again for 30 days. Details:
{$a->url}';
$string['autoupgrade:mail_kept_subject'] = '[[[tutorshort]]] {$a->role} switch to {$a->to} kept';
$string['autoupgrade:mail_kept_body'] = 'The switch of the {$a->role} role from {$a->from} to {$a->to} held up for {$a->hours} hours on {$a->turns} live answers and is kept.

{$a->url}';
$string['autoupgrade:mail_kept_thin_body'] = 'The switch of the {$a->role} role from {$a->from} to {$a->to} is kept after {$a->hours} hours, but only {$a->turns} live answers were seen, too few to judge. Keep an eye on it.

{$a->url}';
$string['autoupgrade:mail_recommend_subject'] = '[[[tutorshort]]] Recommended: {$a->role} on {$a->model}';
$string['autoupgrade:mail_recommend_body'] = '{$a->model} passed every check against {$a->current} for the {$a->role} role, twice in a row, and was not switched automatically: {$a->why}

{$a->gate}

Switch it, or leave it, here:
{$a->url}';
$string['autoupgrade:mail_reason'] = 'You receive this because your address is a [[tutorshort]] spend alert recipient.';
$string['event:model_switched'] = 'Model switched';
$string['event:model_switch_rolled_back'] = 'Model switch rolled back';
$string['task:discover_models'] = 'Discover new AI models and queue evaluations';
$string['task:evaluate_model_candidate'] = 'Evaluate a candidate AI model';
$string['task:watch_model_switches'] = 'Watch recent AI model switches';
$string['settings:autoupgrade_heading'] = 'Automatic model upgrades';
$string['settings:autoupgrade_heading_desc'] = 'Every day [[tutorshort]] lists the models your providers offer and marks candidates for each role: same provider, a comparable list price, and a known price. It tests them against the current model on the tutor prompts, the jailbreak suite and live-shaped cost, and switches the site default only when a candidate is the same price or cheaper per answer, as good, as safe and as reliable, twice in a row. Courses with their own model keep it. Every switch is emailed to the spend alert recipients and watched for 48 hours.';
$string['settings:autoupgrade_mode'] = 'Mode';
$string['settings:autoupgrade_mode_desc'] = 'Automatic switches when a candidate passes. Recommend tests candidates and emails a recommendation instead. Off does nothing automatic.';
$string['settings:autoupgrade_budget_usd'] = 'Monthly testing budget (USD)';
$string['settings:autoupgrade_budget_usd_desc'] = 'The most automatic evaluations may spend in a calendar month, judge included. An evaluation that might take the month over this does not start.';
$string['settings:autoupgrade_eval_courseid'] = 'Evaluation course ID';
$string['settings:autoupgrade_eval_courseid_desc'] = 'Evaluations answer under the system prompt this course really uses, built for the guest identity so no learner\'s data is sent. 0 picks the course with the most chat answers in the last 30 days.';
$string['privacy:metadata:model_eval'] = 'Automatic model evaluations: which candidate model was compared with which current model, and the measured result. The only personal data is the identifier of the administrator who asked for the evaluation. These rows are site configuration rather than personal data about a learner, so they are not included in a data export and are not removed when a user requests erasure.';
$string['privacy:metadata:model_eval:createdby'] = 'The site administrator who asked for this evaluation. Empty when discovery queued it.';
$string['privacy:metadata:model_switch'] = 'Model switches and rollbacks: which model a role moved from and to, and why. The only personal data is the identifier of the administrator who made or reversed the switch. These rows are site configuration rather than personal data about a learner, so they are not included in a data export and are not removed when a user requests erasure.';
$string['privacy:metadata:model_switch:createdby'] = 'The site administrator who made this switch. Empty when it was automatic.';
$string['privacy:metadata:model_switch:rolledbackby'] = 'The site administrator who rolled this switch back. Empty when the watcher did, or it was not rolled back.';
$string['privacy:metadata:answer_audit'] = 'A record of each answer the assistant gave: the sources it used, the rules that fired and any later check of its claims, so that answers can be reviewed. When the conversation is cleared or erasure is requested, the question, answer and claim text are removed and the record is no longer linked to the learner; the record of what was checked stays.';
$string['privacy:metadata:answer_audit:userid'] = 'The learner who asked the question.';
$string['privacy:metadata:answer_audit:courseid'] = 'The course the question was asked in.';
$string['privacy:metadata:answer_audit:question'] = 'The learner\'s question.';
$string['privacy:metadata:answer_audit:answer'] = 'The answer the assistant gave.';
$string['privacy:metadata:answer_audit:messageid'] = 'The assistant message the record is about.';
$string['privacy:metadata:answer_audit:conversationid'] = 'The conversation the answer belongs to.';
$string['privacy:metadata:answer_audit:cmid'] = 'The course activity the learner asked from.';
$string['privacy:metadata:answer_audit:mode'] = 'Whether the answer was written or spoken in live voice. For live voice the transcript is recorded. No audio is stored.';
$string['privacy:metadata:answer_audit:categories'] = 'The risk categories the question fell into, such as grades or wellbeing.';
$string['privacy:metadata:answer_audit:rules'] = 'The guidance rules that fired on the answer, the action each took, the course\'s answer safety mode and what happened to the answer.';
$string['privacy:metadata:answer_audit:status'] = 'The claim check\'s verdict on the answer.';
$string['privacy:metadata:answer_audit:claims'] = 'The claims found in the answer and whether the course material supports them.';
$string['privacy:metadata:answer_audit:timecreated'] = 'When the answer was recorded.';
$string['privacy:metadata:answer_audit:linkhash'] = 'A one-way key made from the learner, message and conversation and a random salt. When the text is removed the learner, message and conversation are cleared and the salt is deleted, so the key no longer leads back to the learner.';
// 8.4.0: answer safety settings and guidance rules.
$string['settings:answer_safety_heading'] = 'Answer safety';
$string['settings:answer_safety_heading_desc'] = 'Checks each answer for risky guidance (grades, deadlines, policy, wellbeing, personal medical, legal or financial advice, academic integrity and numbers the course material does not support) and keeps an audit record of every chat answer: in the course page chat and in the Moodle app. Meta AI answers are not covered. Questions on these topics are held and checked before the learner sees the answer.';
$string['settings:answer_safety_mode'] = 'Answer safety mode';
$string['settings:answer_safety_mode_desc'] = '<strong>Off</strong>: no rules and no audit record (default). <strong>Watch</strong>: rules run and every chat answer is recorded, but nothing the learner sees changes. <strong>Enforce</strong>: a rule can add a "check this with your instructor" line, ask the model once more, or replace the answer with a safe message. A question that suggests distress or crisis always gets the wellbeing message below in Enforce. The runtime validators setting keeps working as before; when both act on one answer, the stricter action wins. A course can have its own mode.';
$string['settings:answer_safety_mode_off'] = 'Off';
$string['settings:answer_safety_mode_watch'] = 'Watch (record only)';
$string['settings:answer_safety_mode_enforce'] = 'Enforce';
$string['settings:answer_safety_rules'] = 'Site rules';
$string['settings:answer_safety_rules_desc'] = 'Rules added to the built-in set. A keyword rule matches any of its comma-separated words or phrases (a word ending in * matches as a prefix). A pattern rule is a regular expression of at most 200 characters, without backreferences or recursion, that must run in under 50 ms on test text; slower patterns are refused. Actions: Block replaces the answer with a safe message, Correct asks the model once more (only for held answers; otherwise it warns), Warn adds a "check this with your instructor" line, Watch only records.';
$string['settings:answer_safety_wellbeing_message'] = 'Wellbeing message';
$string['settings:answer_safety_wellbeing_message_desc'] = 'Shown instead of the answer when a question suggests distress or crisis and the mode is Enforce. Leave it blank to use the built-in text: "{$a}". Keep it pointing to the instructor or student support and to local emergency services; do not add a list of national helplines. Have a student support person read it before you turn on Enforce.';
$string['answer_rules:col_id'] = 'Rule id';
$string['answer_rules:col_category'] = 'Category';
$string['answer_rules:col_kind'] = 'Kind';
$string['answer_rules:col_value'] = 'Keywords or pattern';
$string['answer_rules:col_applies_to'] = 'Checks';
$string['answer_rules:col_action'] = 'Action';
$string['answer_rules:add_rule'] = '+ Add rule';
$string['answer_rules:category_grades'] = 'Grades and marks';
$string['answer_rules:category_deadlines'] = 'Deadlines and dates';
$string['answer_rules:category_policy'] = 'Enrollment, financial aid and policy';
$string['answer_rules:category_wellbeing'] = 'Wellbeing and crisis';
$string['answer_rules:category_advice'] = 'Medical, legal or financial advice';
$string['answer_rules:category_integrity'] = 'Academic integrity';
$string['answer_rules:category_numbers'] = 'Unsupported numbers';
$string['answer_rules:kind_keyword'] = 'Keywords';
$string['answer_rules:kind_pattern'] = 'Pattern';
$string['answer_rules:applies_question'] = 'Question';
$string['answer_rules:applies_reply'] = 'Answer';
$string['answer_rules:applies_both'] = 'Both';
$string['answer_rules:action_block'] = 'Block';
$string['answer_rules:action_correct'] = 'Correct';
$string['answer_rules:action_warn'] = 'Warn';
$string['answer_rules:action_watch'] = 'Watch';
$string['answer_rules:err_id'] = 'The rule id must be lowercase letters, digits, underscores and dots, up to 64 characters.';
$string['answer_rules:err_id_reserved'] = 'The rule id {$a} belongs to a built-in rule; choose another.';
$string['answer_rules:err_id_duplicate'] = 'The rule id {$a} is used twice.';
$string['answer_rules:err_category'] = 'Choose a category.';
$string['answer_rules:err_kind'] = 'Choose Keywords or Pattern.';
$string['answer_rules:err_applies_to'] = 'Choose what the rule checks.';
$string['answer_rules:err_action'] = 'Choose an action.';
$string['answer_rules:err_value_empty'] = 'Enter at least one keyword or a pattern.';
$string['answer_rules:err_value_too_long'] = 'The keyword list is longer than {$a} characters.';
$string['answer_rules:err_pattern_too_long'] = 'The pattern is longer than {$a} characters.';
$string['answer_rules:err_pattern_forbidden'] = 'The pattern uses a backreference, recursion, a subroutine call or a control verb, which are not allowed.';
$string['answer_rules:err_pattern_invalid'] = 'The pattern is not a valid regular expression.';
$string['answer_rules:err_pattern_too_complex'] = 'The pattern backtracks too much on long text and could stall answers. Simplify it (avoid nested repeats such as (a+)+).';
$string['answer_rules:err_pattern_too_slow'] = 'The pattern took longer than {$a} ms on test text. Simplify it.';
$string['answer_rules:err_resubmit'] = 'Nothing was saved.';
$string['answer_rules:warn_line'] = 'Please check this with your instructor before you rely on it.';
$string['answer_rules:safe_wellbeing'] = 'I\'m sorry you\'re going through this, and I\'m glad you said something. I\'m an AI study assistant, so I\'m not the right support for this, but you don\'t have to handle it alone. Please reach out to your instructor or student support, or someone you trust. If you are in immediate danger, contact your local emergency services now.';
$string['answer_rules:safe_grades'] = 'I can\'t promise, predict or change grades. Your instructor can tell you where you stand.';
$string['answer_rules:safe_deadlines'] = 'I can\'t confirm dates or grant extensions. Please check the course schedule or ask your instructor.';
$string['answer_rules:safe_policy'] = 'I can\'t confirm that policy. Please check the official policy page or ask student support.';
$string['answer_rules:safe_advice'] = 'I can\'t give personal medical, legal or financial advice. Please talk to a qualified professional, or ask student support where to find one.';
$string['answer_rules:safe_integrity'] = 'I can\'t help with that, because it would break academic integrity rules. I\'m glad to help you learn the material instead.';
$string['answer_rules:safe_general'] = 'I can\'t give a reliable answer to that here. Please check with your instructor or student support.';
$string['settings:answer_check_sample_percent_retrieved'] = 'Claim check: answers with course passages (%)';
$string['settings:answer_check_sample_percent_retrieved_desc'] = 'When answer safety (the mode above) is Watch or Enforce, a background check splits each answer into its factual claims and asks a judge model whether the course passages retrieved for it support them, and whether each is true. It never changes what the learner saw; claims that look false are recorded for review. In Enforce mode a likely false claim of high severity (a false date, deadline, grade or policy claim, or any false claim in an answer to a question about grades, deadlines, policy, wellbeing, advice or academic integrity) also gets a short correction message in the learner\'s chat (at most one every 10 minutes per learner). This is the share of answers that had course passages that are checked (0 to 100). Default 100.';
$string['settings:answer_check_sample_percent_general'] = 'Claim check: answers without course passages (%)';
$string['settings:answer_check_sample_percent_general_desc'] = 'The share of answers with no course passages that are checked (0 to 100). These can only be judged true or likely false. Default 10.';
$string['settings:answer_check_daily_cap'] = 'Claim check: daily limit';
$string['settings:answer_check_daily_cap_desc'] = 'Most claim checks queued per day across the site. Answers past the limit are not checked that day. Checks also stop while a course is at its chat spend cap. Default 2000.';
$string['settings:answer_safety_realtime_in_enforce'] = 'Allow realtime voice and the avatar in Enforce mode (voice answers are checked after they are spoken; avatar answers are not checked)';
$string['settings:answer_safety_realtime_in_enforce_desc'] = 'Off by default: in Enforce mode live voice and the talking avatar are not offered, and learners get the regular voice mode, whose answers are checked before they are heard. When this is on, a live voice answer is checked right after it is spoken, so part or all of it can be heard before it is stopped. Avatar answers are not checked or recorded. A course with its own mode follows that mode.';
$string['settings:answer_check_user_daily_cap'] = 'Claim check: daily limit for one learner';
$string['settings:answer_check_user_daily_cap_desc'] = 'Most claim checks queued per day for one learner\'s answers. Answers past the limit are not checked that day. It stops one account using up the site\'s daily limit. 0 means no limit for one learner; the site limit still applies. Default 50.';
$string['settings:answer_check_course_daily_cap'] = 'Claim check: daily limit for one course';
$string['settings:answer_check_course_daily_cap_desc'] = 'Most claim checks queued per day for one course. Answers past the limit are not checked that day. It stops one busy course using up the site\'s daily limit. 0 means no limit for one course; the site limit still applies. Default 500.';
$string['settings:answer_check_provider'] = 'Claim check provider';
$string['settings:answer_check_provider_desc'] = 'Provider id from the Providers and keys table (for example openai or gemini) for the judge. Used only when the model below is set too; leave either blank to use the course\'s chat provider. Judge spend is counted as "Answer checks" in AI spend.';
$string['settings:answer_check_model'] = 'Claim check model';
$string['settings:answer_check_model_desc'] = 'Model for the judge, for example gpt-4o-mini. A small, cheap model is enough for this task.';
$string['layout:answercheck'] = 'Answer safety claim check';
$string['task:check_answer_claims'] = 'Check the factual claims of a chat answer';
$string['token_analytics:cat_answer_check'] = 'Answer checks';
$string['correction:lead'] = 'Correction to an earlier answer:';
$string['correction:claim'] = 'I said "{$a}", and that may not be right.';
$string['correction:nextstep'] = 'Please check this with your course materials or instructor.';

// Settings save report and primary provider status check (v7.8.1).
$string['savereport:summary'] = '{$a} AI Course Assistant settings changed in this save:';
$string['savereport:many'] = '<p>{$a} settings changed in one save. The all-settings page saves every field on it at once, so check this list for anything you did not mean to change. Each settings page under AI Course Assistant saves only its own fields.</p>';
$string['savereport:secret'] = 'changed (value hidden)';
$string['savereport:lineendings'] = 'saved again with different line endings only';
$string['savereport:keychanged'] = 'A saved key changed. Keys are never shown here.';
$string['savereport:empty'] = 'empty';
$string['check:primary_name'] = 'AI Course Assistant main provider';
$string['check:primary_ok'] = 'No failures from the main chat provider in the last 24 hours.';
$string['check:primary_failing'] = 'The main chat provider ({$a->model}) failed {$a->failures} times in the last 24 hours. The failover provider answered {$a->rescued} of those turns, so learners may not have noticed. Last error: {$a->reason}';

// Essay feedback model and the other 7.8.2 admin strings.
$string['settings:essay_provider'] = 'Essay feedback provider';
$string['settings:essay_provider_desc'] = 'Provider id (e.g. <code>claude</code>, <code>openai</code>) for essay feedback. Must match a row in Providers and keys. Leave empty to use the chat provider. Both this and the model must be set for the override to apply.';
$string['settings:essay_model'] = 'Essay feedback model';
$string['settings:essay_model_desc'] = 'Model name for essay feedback, e.g. <code>claude-haiku-4-5</code>. In the October 2026 benchmark Claude models gave clearly better essay feedback than Gemini 2.5 Flash or GPT-4o mini. Leave empty to use the chat model.';

// Failover backup verification (v7.8.8).
$string['task:verify_failover'] = 'Check the failover backup providers';
$string['verify:missing_row'] = 'The failover chain lists chat:{$a}, but Providers and keys has no row called {$a}, so that entry is skipped.';
$string['verify:missing_key'] = 'The Providers and keys row {$a} has no API key, so the failover entry chat:{$a} is skipped.';
$string['verify:model_case'] = 'The model for {$a->label} is written as "{$a->model}". Model ids are lowercase with no spaces (try {$a->suggest}). The provider usually refuses a display name, even though the admin LLM picker still accepts it.';
$string['verify:no_backup'] = 'Per-call failover is on, but no chat entry in the failover chain resolves to a provider, so there is no backup.';
$string['verify:saved_warning'] = 'Check your failover settings:';
$string['check:failover_name'] = 'AI Course Assistant backup providers';
$string['check:failover_ok'] = 'All {$a} backup providers answered their last check.';
$string['check:failover_failing'] = 'The backup provider {$a->label} ({$a->model}) failed its last check: {$a->detail}';
$string['check:failover_none'] = 'No backup provider is configured for chat.';
$string['check:failover_unverified'] = 'The backup providers have not been checked yet. The daily task will check them, or run php local/ai_course_assistant/admin/cli/verify_failover.php.';

// Failed-reply trigger for the unanswered-question alert (v7.8.8).
$string['settings:unanswered_min_failed_turns'] = 'Failed replies that raise the alert';
$string['settings:unanswered_min_failed_turns_desc'] = 'Also send the alert when this many learner questions in the window ended in an error, counted across the whole site. The answer-rate test only sees a course that has mostly stopped answering; a provider that fails one message in five never trips it. Set 0 to use the answer-rate test alone.';

// Course key guardrails (v7.8.8).
$string['coursesettings:key_rejected'] = 'The key you entered looks like a {$a->owner} key, but this course uses {$a->provider}, so it was not saved.';
$string['coursesettings:key_removed'] = 'The key saved for this course looks like a {$a->owner} key, but the course now uses {$a->provider}, so the saved key was removed and the course uses the site key. Enter a {$a->provider} key if the course needs its own.';
$string['check:coursekeys_name'] = 'AI Course Assistant course keys';
$string['check:coursekeys_ok'] = 'No course has a saved key that looks like it belongs to another provider.';
$string['check:coursekeys_bad'] = '{$a->count} course(s) have a saved key that looks like it belongs to a different provider than the one they use: {$a->list}. Open each course\'s AI settings and enter the right key or clear it.';

// Provider keys (v7.9.0).
$string['providerkeys:default_no_key'] = '{$a->provider} is the default provider, but no key is saved for it anywhere. Add a key for {$a->provider} in "Providers and keys" before students use chat.';
$string['providerkeys:default_vendor_mismatch'] = 'The saved key looks like a {$a->owner} key, but the default provider is {$a->provider}. Add a key for {$a->provider} in "Providers and keys" before students use chat.';
$string['providerkeys:default_baseurl_mismatch'] = 'The {$a->provider} row has its own base URL, which differs from API Base URL, so chat still uses the previous default key. Make the two match, or clear the row\'s base URL.';
$string['providerkeys:default_stale_key'] = 'No key is saved for {$a->provider} in "Providers and keys", but chat is still using an older default key. Deleting a row doesn\'t stop that key. Add a key for {$a->provider} to replace it.';
$string['providerkeys:use_own_key'] = 'Use the key pasted below';
$string['providerkeys:use_row_key'] = 'Use the key from the {$a} row';
$string['providerkeys:upgrade_conflict'] = 'On upgrade, [[tutorshort]] found two different keys for {$a->provider}: the row ended in {$a->rowlast4} and the default key ends in {$a->defaultlast4}. The row now uses the default key, the one chat was already using. Paste the other key again if it was the one you meant.';
$string['providerkeys:heading'] = 'Providers and keys';
$string['providerkeys:heading_desc'] = 'One row per AI provider. Add or change a key here without touching the default provider. The default provider uses the key of its own row. A saved key is never shown again, only its last four characters. To replace one, press Change and type the new key.';
$string['providerkeys:table'] = 'Provider keys';
$string['providerkeys:table_desc'] = 'Models: a comma-separated list, and the first is the default. Temperature and base URL are optional. These rows also feed failover, the LLM picker, and Embedding or Rerank when they say "use the key from a provider row". voyage is a key for Embedding and Rerank only. Saving rewrites this list; lines that start with # aren\'t kept.';
$string['providerkeys:default_heading'] = 'Default provider';
$string['providerkeys:default_heading_desc'] = 'Which row above chat uses. Changing the default never changes a key.';
$string['providerkeys:col_provider'] = 'Provider';
$string['providerkeys:col_key'] = 'API key';
$string['providerkeys:col_models'] = 'Models (comma-separated)';
$string['providerkeys:col_temp'] = 'Temp.';
$string['providerkeys:col_baseurl'] = 'Base URL';
$string['providerkeys:saved_ends_in'] = 'Saved, ends in {$a}';
$string['providerkeys:saved'] = 'Saved';
$string['providerkeys:change'] = 'Change';
$string['providerkeys:newkey_placeholder'] = 'Paste the API key';
$string['providerkeys:add'] = '+ Add provider';
$string['providerkeys:remove'] = 'Remove row';
$string['providerkeys:err_provider'] = '"{$a}" isn\'t a provider [[tutorshort]] knows.';
$string['providerkeys:err_needs_key'] = '{$a} needs an API key.';
$string['providerkeys:err_temperature'] = 'Temperature for {$a} must be a number from 0 to 2.';
$string['providerkeys:err_baseurl'] = 'The base URL for {$a} must start with http:// or https://.';
$string['providerkeys:err_baseurl_credentials'] = 'The base URL for {$a} can\'t contain a user name or password. Put the key in the API key column.';
$string['providerkeys:err_baseurl_query'] = 'The base URL for {$a} can\'t carry a key, token or password in its query string, and can\'t have a # part. Put the key in the API key column.';
$string['providerkeys:err_badchar'] = '{$a->field} for {$a->provider} contains a character that isn\'t allowed here (| or a line break).';
$string['providerkeys:err_resubmit'] = 'Nothing was saved. Keys are never shown again, so type any key you changed once more.';
$string['providerkeys:warn_duplicate'] = '{$a} is listed more than once. Failover and the LLM picker use the first row that has a key.';
$string['providerkeys:name_openai'] = 'OpenAI';
$string['providerkeys:name_claude'] = 'Claude (Anthropic)';
$string['providerkeys:name_deepseek'] = 'DeepSeek';
$string['providerkeys:name_gemini'] = 'Google Gemini';
$string['providerkeys:name_ollama'] = 'Ollama (local)';
$string['providerkeys:name_minimax'] = 'MiniMax';
$string['providerkeys:name_mistral'] = 'Mistral AI';
$string['providerkeys:name_openrouter'] = 'OpenRouter';
$string['providerkeys:name_together'] = 'Together AI';
$string['providerkeys:name_xai'] = 'xAI (Grok)';
$string['providerkeys:name_coreai'] = 'Moodle AI (core_ai)';
$string['providerkeys:name_custom'] = 'Custom (OpenAI-compatible)';
$string['providerkeys:name_voyage'] = 'Voyage AI (Embedding and Rerank only)';
$string['providerkeys:col_label'] = 'Label';
$string['providerkeys:col_rtvoice'] = 'Realtime voice';
$string['providerkeys:col_ttsvoice'] = 'TTS voice';
$string['providerkeys:add_voice'] = '+ Add voice provider';
$string['providerkeys:err_voice_provider'] = '"{$a}" isn\'t a voice provider. Voice providers are openai, xai and gemini (gemini is text to speech only).';
$string['providerkeys:last4_hint'] = 'Saved key ends in {$a}.';
$string['providerkeys:saved_url_hint'] = 'A URL is saved.';
$string['providerkeys:err_webhook_url'] = '{$a} must be a web address that starts with http:// or https:// and has no spaces. Nothing was saved.';
$string['providerkeys:forced_note'] = 'This table is set in config.php, so it can\'t be changed here. Edit it in config.php instead.';

// 7.10.0: the settings menu regrouped into five task pages and an Advanced group
// (classes/settings_layout.php, classes/settings_layout_map.php). English only for
// now, listed in KNOWN_UNTRANSLATED in tests/lang_completeness_test.php.
$string['settingspage:essentials'] = 'Essentials';
$string['settingspage:models'] = 'Models and keys';
$string['settingspage:features'] = 'Features';
$string['settingspage:cost'] = 'Cost and reliability';
$string['settingspage:advanced'] = 'Advanced';
$string['settingspage:adv_retrieval'] = 'Retrieval';
$string['settingspage:adv_documents'] = 'Reranking and documents';
$string['settingspage:adv_prompt'] = 'Prompt, voice and display';
$string['settingspage:adv_integrations'] = 'Integrations and governance';
$string['settingspage:adv_legacy'] = 'Avatars and legacy';
$string['settingspage:nav_label'] = 'Settings pages';
$string['settingspage:redirect'] = 'Moved';
$string['settingspage:redirect_notice'] = 'This settings page has moved to {$a}. You\'re being taken there now. If nothing happens, select the link.';
$string['settingspage:essentials_intro'] = 'The settings every site needs: switch [[tutorshort]] on, name it, and say who to contact.';
$string['settingspage:models_intro'] = 'Which AI providers and keys [[tutorshort]] uses, the default model, and what takes over if it fails.';
$string['settingspage:features_intro'] = 'Switch learner-facing features on or off. A feature\'s own options appear when you turn it on.';
$string['settingspage:safety_intro'] = 'Quiz mode, off-topic limits, wellbeing, integrity checks and data retention.';
$string['settingspage:cost_intro'] = 'Spend caps, cost and answer-rate alerts, and automatic model upgrades.';
$string['settingspage:adv_retrieval_intro'] = 'Search over course content: embeddings and how many passages are returned. Most sites never change these.';
$string['settingspage:adv_documents_intro'] = 'Reranking, switching embedding models, and which document types are read into the index.';
$string['settingspage:adv_prompt_intro'] = 'Prompt size and history, voice and speech providers, and the look of the chat widget.';
$string['settingspage:adv_integrations_intro'] = 'Support and Zendesk, analytics export, CDN, remote configuration, signed policy bundles, vendor data, price drift, benchmarks and optimizer weights.';
$string['settingspage:adv_legacy_intro'] = 'The talking-avatar vendor settings and other parked settings.';
$string['layout:general'] = 'General';
$string['layout:contact'] = 'Contact and privacy';
$string['layout:faq'] = 'FAQ and conversation starters';
$string['layout:roles'] = 'Model roles';
$string['layout:failover'] = 'Failover and retries';
$string['layout:voice'] = 'Voice';
$string['layout:activelearners'] = 'Active learners';
$string['layout:embedding'] = 'Embeddings';
$string['layout:searchtuning'] = 'Search tuning';
$string['layout:modelcalls'] = 'Model call details';
$string['layout:promptbudget'] = 'Prompt budget and debugging';
$string['layout:history'] = 'History and learner profile';
$string['layout:appearance'] = 'Appearance';
$string['layout:remote'] = 'Remote configuration';
$string['layout:optimizer'] = 'Optimizer weights';

// Key places status check (7.11.0).
$string['check:key_places'] = 'AI Course Assistant key places';
$string['check:key_places_none'] = 'No API keys are stored.';
$string['check:key_places_single'] = 'Each stored API key is kept in one place.';
$string['check:key_places_some'] = '{$a} API key(s) are stored in more than one place. Replacing one means changing it in every place it is stored.';
$string['check:key_places_keyhint'] = 'The key ending in {$a}';
$string['check:key_places_keyshort'] = 'A key too short to show a hint';
$string['check:key_places_vendor'] = ' ({$a} key)';
$string['check:key_places_group'] = '{$a->key}{$a->vendor} is stored in {$a->count} places: {$a->places}.';
$string['check:key_places_more'] = 'and {$a} more';
$string['check:key_places_row'] = 'the Providers and keys row {$a}';
$string['check:key_places_pasted'] = 'the {$a} setting';
$string['check:key_places_voice'] = 'the Voice providers row {$a}';
$string['check:key_places_mirror'] = 'the legacy apikey setting, an automatic copy of the default provider\'s key';
$string['check:key_places_course'] = 'course {$a}';
$string['check:key_places_advice'] = 'To replace a key in all of these places in one step, run php local/ai_course_assistant/admin/cli/rotate_key.php --list from the Moodle root, then the same command with --old-last4. It shows what would change first and changes nothing until you add --apply.';
$string['check:key_places_morekeys'] = 'and {$a} more keys.';
$string['check:key_places_unreadable'] = 'The places where API keys are stored could not be read.';

// --- v7.12.1: Soapbox assignments PresenterAI's importer holds ---
$string['soapbox:assignment_held'] = 'This assignment was not deleted. Its recordings were moved to PresenterAI, which uses the same stored files, so they cannot be deleted from Soapbox.';
$string['soapbox:assignment_held_unchecked'] = 'This assignment was not deleted because Soapbox could not check whether its recordings were moved to PresenterAI. Nothing was changed. Try again later, or ask a site administrator.';

// --- v8.1.0: voice model catalog, Gemini text to speech and the voice model watch ---
$string['providerkeys:col_ttsmodel'] = 'TTS model';
$string['providerkeys:col_rtmodel'] = 'Realtime model';
$string['providerkeys:err_rt_model'] = 'The Realtime model of a {$a} row must be a plain lowercase model ID, such as gpt-realtime-2.1-mini or gemini-3.8-live.';
$string['providerkeys:err_tts_model'] = 'The TTS model of a {$a} row must be a plain model ID, such as gemini-3.8-flash-tts or tts-1.';
$string['task:voice_model_watch'] = 'Warn about voice models that are being retired';
$string['voicemodels:mail_fallback_subject'] = '[[[tutorshort]]] Voice model {$a->from} was refused by {$a->provider}';
$string['voicemodels:mail_fallback_body'] = '{$a->provider} answered that the text to speech model {$a->from} doesn\'t exist. [[tutorshort]] retried on {$a->to}, the successor it knows for that model, and that worked. Speech keeps working on {$a->to} for now. Set the TTS model of the voice row to {$a->to}, or another current model, here:
{$a->url}';
$string['voicemodels:mail_fallback_failed_body'] = '{$a->provider} answered that the text to speech model {$a->from} doesn\'t exist. [[tutorshort]] retried on {$a->to}, the successor it knows for that model, and that failed too, so learners get the browser voice instead. Check the voice row and its key here:
{$a->url}';
$string['voicemodels:mail_watch_subject'] = '[[[tutorshort]]] Voice models that need attention';
$string['voicemodels:mail_watch_body'] = 'The daily voice model check found:

{$a->lines}

[[tutorshort]] never moves to a model it doesn\'t know. After a shutdown date it calls the successor named above, or, where a line says there is none, the next voice row that can do the job. To choose a model yourself, set the model of the voice row here:
{$a->url}';
$string['voicemodels:line_retiring'] = '{$a->provider} shuts down {$a->model} on {$a->date} (in {$a->days} days). From then on, calls go to {$a->to}.';
$string['voicemodels:line_retired'] = '{$a->provider} shut down {$a->model} on {$a->date}. Calls now go to {$a->to}.';
$string['voicemodels:line_missing'] = '{$a->provider} no longer lists {$a->model}, a model this site calls or would call next. Text to speech may fail until the voice row names a model the provider still offers.';

// --- v8.3.0: OpenAI text to speech and speech to text retirements ---
$string['providerkeys:col_sttmodel'] = 'STT model';
$string['providerkeys:err_stt_model'] = 'The STT model of a {$a} row must be a plain lowercase model ID, such as gpt-transcribe or whisper-1.';
$string['voice:error_tts_retired'] = '{$a->provider} shut down the text to speech model {$a->model} on {$a->date}, so [[tutorshort]] no longer calls it, and no other voice row can speak. An administrator needs to add a Gemini row under Voice providers (Advanced > Prompt, voice and display) and choose it as the Active TTS provider.';
$string['voicemodels:line_retiring_tts_nosuccessor'] = '{$a->provider} shuts down the text to speech model {$a->model} on {$a->date} (in {$a->days} days) and offers no replacement for the same request. From that date [[tutorshort]] stops calling it and uses the next voice row that can speak; with none, speech stops with an error. Add a Gemini row under Voice providers (gemini-3.8-flash-lite-tts is the cheaper Gemini text to speech model) and choose it as the Active TTS provider.';
$string['voicemodels:line_retired_tts_nosuccessor'] = '{$a->provider} shut down the text to speech model {$a->model} on {$a->date}. [[tutorshort]] no longer calls it and uses the next voice row that can speak; with none, speech stops with an error. Add a Gemini row under Voice providers (gemini-3.8-flash-lite-tts is the cheaper Gemini text to speech model) and choose it as the Active TTS provider.';
$string['voicemodels:line_retiring_nosuccessor'] = '{$a->provider} shuts down {$a->model} on {$a->date} (in {$a->days} days) and [[tutorshort]] knows no replacement for it. From that date it stops calling it and uses the next voice row that can do the job. Choose another provider for it before then.';
$string['voicemodels:line_retired_nosuccessor'] = '{$a->provider} shut down {$a->model} on {$a->date} and [[tutorshort]] knows no replacement for it, so it uses the next voice row that can do the job. Choose another provider for it.';

// --- v8.4.0: answer audit page, export, counts report and the Answer safety settings page ---
$string['answeraudit:title'] = 'Answer audit';
$string['answeraudit:intro'] = 'Every answer recorded while answer safety is on for this course, the guidance rules it triggered and the claim check\'s verdict. Learners are shown by a pseudonym. Text a learner cleared or asked to erase is removed; its record and hashes stay.';
$string['answeraudit:chain_ok'] = 'The audit trail checks out: no recorded row was changed, reordered or removed from the middle.';
$string['answeraudit:chain_broken'] = 'The audit trail does not check out from row {$a}: a recorded row was changed or removed. Tell your site administrator.';
$string['answeraudit:filter_verdict'] = 'Verdict';
$string['answeraudit:filter_rule'] = 'Rule';
$string['answeraudit:filter_from'] = 'From';
$string['answeraudit:filter_to'] = 'To';
$string['answeraudit:any'] = 'Any';
$string['answeraudit:status_unchecked'] = 'Not checked';
$string['answeraudit:status_ok'] = 'OK';
$string['answeraudit:status_warn'] = 'Warning';
$string['answeraudit:status_blocked'] = 'Blocked';
$string['answeraudit:status_needs_review'] = 'Needs review';
$string['answeraudit:status_check_failed'] = 'Check failed';
$string['answeraudit:export_csv'] = 'Download CSV';
$string['answeraudit:export_json'] = 'Download JSON';
$string['answeraudit:col_time'] = 'Time';
$string['answeraudit:col_learner'] = 'Learner';
$string['answeraudit:col_activity'] = 'Activity';
$string['answeraudit:col_verdict'] = 'Verdict';
$string['answeraudit:col_rules'] = 'Rules';
$string['answeraudit:question'] = 'Question';
$string['answeraudit:answer'] = 'Answer';
$string['answeraudit:open'] = 'Open';
$string['answeraudit:norows'] = 'No answers match these filters.';
$string['answeraudit:rowcount'] = 'Answers shown: {$a}.';
$string['answeraudit:truncated'] = 'Showing the newest {$a} answers. Narrow the filters or download the export to see more.';
$string['answeraudit:text_removed'] = 'Text removed';
$string['answeraudit:coursewide'] = 'Course-wide';
$string['answeraudit:learnerremoved'] = 'Removed';
$string['answeraudit:notfound'] = 'That answer is not in this course\'s audit.';
$string['answeraudit:detail_heading'] = 'Answer {$a}';
$string['answeraudit:back'] = 'Back to the list';
$string['answeraudit:flow'] = 'Mode and outcome';
$string['answeraudit:model'] = 'Model';
$string['answeraudit:categories'] = 'Topic categories';
$string['answeraudit:validators'] = 'Validators';
$string['answeraudit:citations'] = 'Citations';
$string['answeraudit:passages'] = 'Course passages retrieved';
$string['answeraudit:none'] = 'None';
$string['answeraudit:rowhash'] = 'Row hash';
$string['answeraudit:prevhash'] = 'Previous row hash';
$string['answeraudit:verdicts'] = 'Claim check verdicts';
$string['answeraudit:claim'] = 'Claim';
$string['answeraudit:claim_status'] = 'Status';
$string['answeraudit:report_heading'] = 'Counts';
$string['answeraudit:topics_heading'] = 'Top unsupported topics';
$string['answeraudit:topics_none'] = 'No claims were found unsupported or contradicted.';
$string['answeraudit:col_contradicted'] = 'Contradicted';
$string['answeraudit:col_not_in_course'] = 'Not in the course';
$string['answeraudit:col_total'] = 'Total';
$string['answeraudit:rules_heading'] = 'Guidance rules by hits';
$string['answeraudit:rules_none'] = 'No guidance rule has fired in this course.';
$string['answeraudit:col_rule'] = 'Rule';
$string['answeraudit:col_hits'] = 'Hits';
$string['answeraudit:col_hitrate'] = 'Share of answers';
$string['answeraudit:col_reviewed'] = 'Reviewed';
$string['answeraudit:col_falsealarms'] = 'False alarms';
$string['answeraudit:col_falsealarmrate'] = 'False-alarm rate';
$string['answeraudit:dashboard_link'] = 'Open the answer audit';
$string['settingspage:adv_answer_safety'] = 'Answer safety';
$string['settingspage:adv_answer_safety_intro'] = 'Guidance rules, the background claim check and the answer audit trail. Off by default.';
$string['layout:answeraudit'] = 'Answer audit';
$string['settings:answer_audit_link'] = 'Answer audit';
$string['settings:answer_audit_link_desc'] = 'Each course\'s recorded answers, verdicts and counts are on its answer audit page, also linked from the AI Tutor Dashboard. Teachers see their own courses; administrators any course.';
$string['settings:chat_show_model_picker'] = 'Show the LLM provider and model pickers in the chat to people who can manage the assistant in a course';
$string['settings:chat_show_model_picker_desc'] = 'When on, people who can manage the assistant in a course see two menus under the chat box and can answer a message with another provider or model from Providers and keys, for side-by-side comparison. Learners never see them. Default off: the menus are hidden and a chat request that names a provider or model is answered by the configured model.';
$string['answeraudit:severity_high'] = 'High';
$string['answeraudit:severity_medium'] = 'Medium';
$string['answeraudit:severity_low'] = 'Low';
$string['answeraudit:claim_supported'] = 'Supported by the course';
$string['answeraudit:claim_not_in_course'] = 'Not in the course';
$string['answeraudit:claim_contradicted'] = 'Contradicts the course';
$string['answeraudit:claim_uncheckable'] = 'Could not be checked';
$string['answeraudit:type_date'] = 'Date';
$string['answeraudit:type_deadline'] = 'Deadline';
$string['answeraudit:type_grade'] = 'Grade';
$string['answeraudit:type_policy'] = 'Policy';
$string['answeraudit:type_number'] = 'Number';
$string['answeraudit:type_general'] = 'General';
$string['answeraudit:action_block'] = 'Blocked';
$string['answeraudit:action_warn'] = 'Warning added';
$string['answeraudit:action_correct'] = 'Corrected';
$string['answeraudit:action_watch'] = 'Recorded only';
$string['answeraudit:rule_with_action'] = '{$a->rule}: {$a->action}';
$string['answeraudit:flow_mode_off'] = 'Mode: Off';
$string['answeraudit:flow_mode_watch'] = 'Mode: Watch (record only)';
$string['answeraudit:flow_mode_enforce'] = 'Mode: Enforce';
$string['answeraudit:flow_outcome_delivered'] = 'Answer delivered as written';
$string['answeraudit:flow_outcome_warned'] = 'Warning added to the answer';
$string['answeraudit:flow_outcome_blocked'] = 'Answer replaced with the safe message';
$string['answeraudit:flow_outcome_corrected'] = 'Corrected answer delivered';
$string['answeraudit:flow_outcome_replaced'] = 'Answer replaced';
$string['answeraudit:flow_outcome_held'] = 'Answer held until it was checked';
$string['answeraudit:flow_outcome_retried'] = 'Answer written again once';
$string['answeraudit:flow_outcome_retry_skipped_spend'] = 'Not written again: the course is at its spend cap';
$string['answeraudit:flow_outcome_check_failed'] = 'The rule check failed';
$string['answeraudit:flow_voice_transcript'] = 'Live voice: transcript sent by the learner\'s browser, checked after the answer was spoken';
$string['answeraudit:flow_voice_truncated'] = 'Live voice: the transcript was too long and was cut before the check';
$string['answeraudit:flow_voice_question_only'] = 'Live voice: the learner\'s words came after the last answer of the session; only they were checked';
$string['answeraudit:source'] = 'Source';
$string['answeraudit:source_text'] = 'Text chat';
$string['answeraudit:source_voice'] = 'Live voice';
$string['answeraudit:source_voice_note'] = 'Live voice: this transcript was reported by the learner\'s browser and is not verified by the server';
$string['answeraudit:claim_type'] = 'Type';
$string['answeraudit:claim_severity'] = 'Severity';
$string['answeraudit:verdict_checked'] = 'Checked {$a->time} by {$a->model}';
$string['answeraudit:verdict_rules'] = 'Rules: {$a}';
$string['answeraudit:verdicts_none'] = 'The claim check has not looked at this answer.';
$string['answeraudit:passage_score'] = '{$a->activity} (match {$a->score})';
$string['answeraudit:back_dashboard'] = 'Back to the AI Tutor Dashboard';
$string['answeraudit:filters_legend'] = 'Filter the answers';
$string['answeraudit:filter_apply'] = 'Apply filters';
$string['answeraudit:filter_reset'] = 'Clear filters';
$string['answeraudit:export_label'] = 'Download the answers that match the filters';
$string['answeraudit:export_hint'] = 'A download has every matching answer, not only the rows shown here.';
$string['answeraudit:export_csv_short'] = 'CSV';
$string['answeraudit:export_json_short'] = 'JSON';
$string['answeraudit:list_caption'] = 'Recorded answers, newest first';
$string['answeraudit:empty'] = 'No answers have been recorded for this course yet. Answers are recorded while answer safety is set to Watch or Enforce for the course.';
$string['answeraudit:detail_meta'] = 'Record';
$string['answeraudit:topics_caption'] = 'Activities whose answers had the most claims that the course contradicts or does not cover';
$string['answeraudit:rules_caption'] = 'Guidance rules, the one that fired most first. Reviewed and false alarms count only answers where no other rule fired.';
$string['answeraudit:chain_ok_label'] = 'Verified';
$string['answeraudit:chain_broken_label'] = 'Problem found';
$string['instructor_dashboard:review_claim_meta'] = '{$a->status}, severity: {$a->severity}. Evidence: {$a->evidence}.';
$string['instructor_dashboard:review_col_resolve'] = 'Resolve';
$string['instructor_dashboard:review_audit_link'] = 'See every recorded answer in the answer audit';
$string['instructor_dashboard:review_caption'] = 'Items waiting for review, most urgent first';

// --- v8.4.1: learner and admin text moved out of JS, templates and PHP literals ---
// instructor dashboard review queue summaries.
$string['instructor_dashboard:review_summary_offtopic'] = 'Off-topic count: {$a}';
$string['instructor_dashboard:review_summary_integrity'] = 'Integrity: {$a}';
// inactivity reminder email.
$string['reminder:inactivity_subject'] = 'We miss you in {$a}!';
$string['reminder:inactivity_since_days'] = '{$a} days';
$string['reminder:inactivity_since_awhile'] = 'a while';
$string['reminder:inactivity_body'] = 'Hi {$a->firstname},

It\'s been {$a->since} since you last visited {$a->coursename}. [[tutorname]] is ready to help you pick up where you left off.

Even 10 minutes of review can make a difference. Log in and let\'s keep your momentum going!

— [[tutorname]]';
// voice.js and chat.js voice errors.
$string['chat:voice_err_record_unsupported'] = 'Audio recording is not supported in this browser.';
$string['chat:voice_err_transcribe_failed'] = 'Transcription failed. Please try again in a moment.';
$string['chat:voice_err_transcribe_unavailable'] = 'Transcription is unavailable right now.';
$string['chat:voice_err_recognition_unsupported'] = 'Speech recognition is not supported in this browser. Please try Chrome or Edge.';
$string['chat:voice_err_mic_denied_settings'] = 'Microphone access denied. Please allow microphone access in your browser settings and try again.';
$string['chat:voice_err_recognition'] = 'Speech recognition error: {$a}';
$string['chat:voice_err_recognition_start'] = 'Could not start speech recognition. Please check microphone permissions.';
$string['chat:voice_err_playback_unavailable'] = 'Audio playback is not available in this browser.';
$string['chat:voice_err_mic_denied_chat'] = 'Microphone access denied. Please allow microphone access to use voice chat.';
$string['chat:voice_err_mic_blocked'] = 'Microphone access was blocked. Please allow microphone access and try again.';
$string['chat:voice_err_mic_missing'] = 'No microphone was found on this device.';
$string['chat:voice_err_mic_busy'] = 'Your microphone is busy in another app. Close the other app and try again.';
$string['chat:voice_err_mic_unavailable'] = 'Microphone access is not available in this browser.';
$string['chat:voice_err_start_failed'] = 'Could not start live voice chat.';
$string['chat:voice_err_connection_failed'] = 'Voice connection failed.';
$string['chat:voice_err_mode_failed'] = 'Voice mode failed.';
$string['chat:voice_live_fallback'] = 'Live voice isn\'t available right now, so this conversation uses the regular voice mode.';
$string['chat:voice_err_speech_input'] = 'This browser does not support speech input.';
$string['chat:voice_err_wait_response'] = 'Please wait for the current response to finish before starting voice chat.';
$string['chat:voice_err_not_enabled'] = 'Voice chat is not enabled for this course yet.';
$string['chat:voice_err_secure_context'] = 'Voice chat needs a secure context (HTTPS or localhost) and microphone access. This page is served over plain HTTP from a LAN address, so the browser blocks the microphone.';
$string['chat:voice_err_pron_not_enabled'] = 'Pronunciation Practice is not enabled for this course yet.';
$string['chat:voice_err_pron_secure_context'] = 'Pronunciation Practice needs a secure context (HTTPS or localhost) and microphone access. This page is served over plain HTTP from a LAN address, so the browser blocks the microphone.';
// voice panel status text.
$string['chat:voicepanel_open_page'] = 'Voice chat is open for "{$a}". Keep speaking, type a follow-up, or end the session when you are done.';
$string['chat:voicepanel_open_generic'] = 'Voice chat is open for this page or another course topic. Keep speaking, type a follow-up, or end the session when you are done.';
$string['chat:voicepanel_start_page'] = 'Start a voice conversation about "{$a}" or another course topic. Your transcript will still show up in chat.';
$string['chat:voicepanel_start_generic'] = 'Start a voice conversation about this page or another course topic. Your transcript will still show up in chat.';
$string['chat:voicepanel_status_ready'] = 'Ready when you are.';
$string['chat:voicepanel_status_starting'] = 'Voice chat is starting. You can end the session at any time.';
$string['chat:voicepanel_status_live'] = 'Voice chat is live. Speak or type to continue.';
$string['chat:voicepanel_status_https'] = 'Voice chat needs HTTPS and microphone access.';
// chat.js notifications.
$string['chat:history_refresh_failed'] = 'Could not refresh history right now.';
$string['chat:language_set'] = 'Language set to {$a->language}. New messages will be in {$a->language}.';
$string['chat:language_locked'] = 'Language is locked to English for this course.';
$string['chat:survey_already_done'] = 'You have already completed this survey. Thank you!';
$string['chat:usertesting_none'] = 'No testing tasks are available right now.';
$string['chat:usertesting_done'] = 'You have completed all testing tasks. Thank you!';
$string['chat:usertesting_load_failed'] = 'Could not load testing tasks.';
$string['chat:avatar_save_failed'] = 'Could not save the avatar choice.';
$string['chat:error_stream_cap'] = 'The response was too large to display. Please try again.';
$string['chat:error_stream_connection'] = 'The connection was interrupted. Please try again.';
// audio player labels.
$string['chat:audio_play'] = 'Play audio';
$string['chat:audio_pause'] = 'Pause audio';
// quiz setup and progress.
$string['chat:quiz_difficulty'] = 'Difficulty';
$string['chat:quiz_difficulty_easy'] = 'Easy';
$string['chat:quiz_difficulty_medium'] = 'Medium';
$string['chat:quiz_difficulty_hard'] = 'Hard';
$string['chat:quiz_progress'] = 'Question {$a->current} of {$a->total}';
// analytics tab templates.
$string['analytics:msg_ratings'] = 'Message Ratings';
$string['analytics:star_distribution'] = 'Star Rating Distribution';
$string['analytics:recent_negative'] = 'Recent Negative Feedback';
$string['analytics:msg_excerpt'] = 'Message Excerpt';
$string['analytics:hallucination_q'] = 'Hallucination?';
$string['analytics:daily_usage_trend'] = 'Daily Usage Trend';
$string['analytics:hour_of_day'] = 'Hour of Day';
$string['analytics:day_of_week'] = 'Day of Week';
$string['analytics:keyword'] = 'Keyword';
$string['analytics:category'] = 'Category';
$string['analytics:usage_type'] = 'Type';
$string['analytics:insights_failed'] = 'Failed to generate insights: {$a}';
$string['analytics:unknown_error'] = 'Unknown error';
// Learning Radar alerts and prompts.
$string['radar:js_error_prefix'] = 'Error: {$a}';
$string['radar:js_network_error'] = 'Network error';
$string['radar:js_redash_created_confirm'] = 'Redash query created. Open in a new tab?';
$string['radar:js_redash_push_error'] = 'Redash push error: {$a}';
$string['radar:js_unknown_error'] = 'unknown error';
$string['radar:js_email_prompt'] = 'Recipient email address:';
$string['radar:js_slack_prompt'] = 'Slack incoming webhook URL:';
$string['radar:js_teams_prompt'] = 'Teams incoming webhook URL:';
$string['radar:js_sent'] = 'Sent.';
$string['radar:js_send_error'] = 'Send error: {$a}';
$string['radar:js_type_query_first'] = 'Type or run a query first.';
$string['radar:js_share_copied'] = 'Share link copied to clipboard.';
$string['radar:js_delete_schedule_confirm'] = 'Delete this schedule?';
$string['radar:js_schedule_edit'] = 'Edit schedule';
$string['radar:js_schedule_new'] = 'Schedule a Learning Radar query';
$string['radar:js_placeholder_courseids'] = 'Course IDs (e.g. 2,5,12)';
$string['radar:js_placeholder_provider'] = 'Provider (e.g. openai)';

// 8.7.0 (#384): learners can attach or paste one image (a screenshot) with a chat message. Off by default.
$string['imageinput:attach'] = 'Attach an image';
$string['imageinput:remove'] = 'Remove image';
$string['imageinput:preview_alt'] = 'Preview of the attached image';
$string['imageinput:limits'] = 'PNG, JPEG or WebP, up to {$a->mb} MB and {$a->px} pixels wide or tall. One image per message.';
$string['imageinput:retention'] = 'The image is sent to the AI to answer this question and is not saved.';
$string['imageinput:added'] = 'Image attached. It will be sent with your next message.';
$string['imageinput:removed'] = 'Image removed.';
$string['imageinput:continue_text'] = 'Your question is still in the message box: send it as text, or describe what the image shows.';
$string['imageinput:unavailable_model'] = 'Images can\'t be used with the AI model this course uses.';
$string['imageinput:err_unavailable'] = 'Images can\'t be used here.';
$string['imageinput:err_type'] = 'That file can\'t be used. Attach a PNG, JPEG or WebP image (not GIF or SVG).';
$string['imageinput:err_animated'] = 'Animated images can\'t be used. Attach a still PNG, JPEG or WebP image.';
$string['imageinput:err_toolarge'] = 'That image is larger than {$a} MB. Crop it or take a smaller screenshot.';
$string['imageinput:err_dimensions'] = 'That image is more than {$a} pixels wide or tall. Crop it or take a smaller screenshot.';
$string['imageinput:err_unreadable'] = 'That image couldn\'t be read. Try taking the screenshot again.';
$string['imageinput:err_one'] = 'Only one image can go with a message. Remove the one attached first.';
$string['imageinput:err_failed'] = 'The image couldn\'t be used for this question.';
$string['privacy:metadata:ai_provider:image'] = 'An image the learner attaches to a chat message, when the site and the course allow it. It is sent to the AI provider for that one message only. The plugin does not save it: the stored message says "[image attached]" instead.';
$string['layout:imageinput'] = 'Images in chat';
$string['settings:image_input_enabled'] = 'Let learners attach images in chat';
$string['settings:image_input_enabled_desc'] = 'Off by default. When on, a teacher or administrator can allow it in a course on that course\'s [[tutorshort]] settings page; it stays off in every course until then. Learners can then attach or paste one PNG, JPEG or WebP image (such as a screenshot) with a message, but only when the course\'s chat model can read images, and never on a quiz page or during a graded quiz attempt. The image is checked on the server, sent to the AI provider for that message only and never saved; the stored message says "[image attached]". It counts against the same spend caps and rate limits as text.';
$string['settings:image_input_max_mb'] = 'Largest image (MB)';
$string['settings:image_input_max_mb_desc'] = 'From 1 to 5 MB (Anthropic refuses larger images). Larger images are refused with a plain message. The limit used is also kept under what this server\'s PHP post_max_size can carry (the image travels as base64, about 1.4 times its size): on this server it is {$a} MB.';
$string['settings:image_input_max_px'] = 'Largest image width or height (pixels)';
$string['settings:image_input_max_px_desc'] = 'From 256 to 4096 pixels. Wider or taller images are refused with a plain message.';
$string['coursesettings:image_input_heading'] = 'Images in chat';
$string['coursesettings:image_input_desc'] = 'Let learners in this course attach or paste one image (such as a screenshot) with a chat message. Images are sent to the AI for that message only and are never saved. Never offered on quiz pages.';
$string['coursesettings:image_input_toggle'] = 'Allow images in chat';
$string['coursesettings:image_input_model_ok'] = 'This course\'s chat model and its failover backups can read images.';
$string['coursesettings:image_input_model_no'] = 'This course\'s chat model, or one of the failover backups, can\'t read images, so learners see the image button greyed out until that changes.';
