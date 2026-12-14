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
 * Interactive practice quiz module.
 *
 * @module     local_ai_course_assistant/quiz
 * @copyright  2025 AI Course Assistant
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/str', 'local_ai_course_assistant/ui'], function(Str, UI) {

    /**
     * Insert a panel into the drawer's content flow, above the trailing furniture.
     *
     * Deliberately a local copy of UI.mountPanel rather than a call to it.
     * ui.js depends on quiz.js and quiz.js depends on ui.js, so under RequireJS
     * one of the two receives an incomplete reference -- which is why the only
     * other use of UI in this file is guarded with
     * `typeof UI.appendIntroCard === 'function'`. Calling UI.mountPanel here
     * threw inside a promise chain whose .catch swallowed it, and the quiz setup
     * panel silently never rendered. Ten duplicated lines are cheaper than a
     * failure mode with no error message.
     *
     * @param {HTMLElement} drawer
     * @param {HTMLElement} panel
     * @returns {void}
     */
    const mountInDrawer = function(drawer, panel) {
        if (!drawer || !panel) {
            return;
        }
        const trailing = drawer.querySelector('.local-ai-course-assistant__input-area')
            || drawer.querySelector('.local-ai-course-assistant__footer-feedback')
            || drawer.querySelector('.local-ai-course-assistant__bottom-nav');
        if (trailing && trailing.parentNode === drawer) {
            drawer.insertBefore(panel, trailing);
            return;
        }
        drawer.appendChild(panel);
    };

    // -------------------------------------------------------------------------
    // Setup panel
    // -------------------------------------------------------------------------

    /**
     * Render the quiz setup panel inside the given container.
     *
     * @param {HTMLElement} container          Element to render into (the drawer)
     * @param {Array}       topics             Array of {name} course section objects
     * @param {Array}       learningObjectives Array of {name} learning objective objects
     * @param {Array}       moduleTitles       Array of {name} module/activity title objects
     * @param {string}      currentPageTitle   Title of the current resource page, or ''
     * @param {Function}    onStart            Called with (count, topic)
     * @param {Function}    onCancel           Called when cancelled
     */
    const showSetupPanel = function(container, topics, learningObjectives, moduleTitles, currentPageTitle, onStart, onCancel) {
        const existing = container.querySelector('.aica-quiz-setup');
        if (existing) {
            existing.remove();
        }

        Str.get_strings([
            {key: 'chat:quiz_setup_title',        component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_questions',           component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic',              component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_guided',       component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_default',      component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_custom',       component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_custom_placeholder', component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_start',              component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_cancel',             component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_objectives',   component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_modules',      component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_subtopic_select',    component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_adaptive',     component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_difficulty',         component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_difficulty_easy',    component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_difficulty_medium',  component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_difficulty_hard',    component: 'local_ai_course_assistant'},
        ]).then(function(strings) {
            const [titleStr, questionsStr, topicStr, guidedStr, defaultStr, customStr,
                   customPlaceholder, startStr, cancelStr,
                   objectivesStr, modulesStr, subTopicStr, adaptiveStr,
                   difficultyStr, easyStr, mediumStr, hardStr] = strings;

            const panel = document.createElement('div');
            panel.className = 'aica-quiz-setup';

            // Title.
            const title = document.createElement('h3');
            title.className = 'aica-quiz-setup__title';
            title.textContent = titleStr;
            panel.appendChild(title);

            // v4.3.0: First-open intro card. Helps new learners understand
            // what each control does without trial and error.
            if (UI && typeof UI.appendIntroCard === 'function') {
                UI.appendIntroCard(panel, 'aica-intro-quiz',
                    'How quizzes work',
                    'Pick how many questions you want, what topic to cover, '
                    + 'and how challenging the questions should be. '
                    + (typeof UI.brandShortName === 'function' ? UI.brandShortName() : 'SOLA') + ' will '
                    + 'generate a fresh quiz from your course material every '
                    + 'time. Your answers feed your study plan but are never '
                    + 'shared.');
            }

            // Count selector.
            const countLabel = document.createElement('p');
            countLabel.className = 'aica-quiz-setup__label';
            countLabel.textContent = questionsStr;
            panel.appendChild(countLabel);

            const countRow = document.createElement('div');
            countRow.className = 'aica-quiz-setup__count-row';
            const counts = [3, 5, 7, 10];
            let selectedCount = 3;

            counts.forEach(function(n) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'aica-quiz-setup__count-btn' +
                    (n === selectedCount ? ' aica-quiz-setup__count-btn--selected' : '');
                btn.textContent = String(n);
                btn.dataset.count = n;
                btn.addEventListener('click', function() {
                    selectedCount = n;
                    countRow.querySelectorAll('.aica-quiz-setup__count-btn').forEach(function(b) {
                        b.classList.toggle('aica-quiz-setup__count-btn--selected',
                            parseInt(b.dataset.count) === selectedCount);
                    });
                });
                countRow.appendChild(btn);
            });
            panel.appendChild(countRow);

            // Topic selector.
            const topicLabel = document.createElement('p');
            topicLabel.className = 'aica-quiz-setup__label';
            topicLabel.textContent = topicStr;
            panel.appendChild(topicLabel);

            const select = document.createElement('select');
            select.className = 'aica-quiz-setup__topic-select';

            const addOption = function(value, text) {
                const opt = document.createElement('option');
                opt.value = value;
                opt.textContent = text;
                select.appendChild(opt);
            };

            const defaultLabel = currentPageTitle || defaultStr;
            addOption('', defaultLabel);
            addOption('__guided__', guidedStr);

            // Learning objectives category.
            const hasObjectives = Array.isArray(learningObjectives) && learningObjectives.length > 0;
            if (hasObjectives) {
                addOption('__objectives__', objectivesStr);
                // v4.0 / M1: Adaptive mode targets learner's weakest objectives.
                // Only offered when objectives exist; backend falls back to
                // guided mode silently if mastery is off or no weak data exists.
                addOption('__adaptive__', adaptiveStr);
            }

            // Course topic (module/lesson titles).
            const hasModules = Array.isArray(moduleTitles) && moduleTitles.length > 0;
            if (hasModules) {
                addOption('__modules__', modulesStr);
            }

            addOption('__custom__', customStr);
            panel.appendChild(select);

            // Secondary picker for objectives/modules — hidden until parent is selected.
            const subSelect = document.createElement('select');
            subSelect.className = 'aica-quiz-setup__topic-select aica-quiz-setup__sub-select';
            subSelect.style.display = 'none';
            panel.appendChild(subSelect);

            // Custom topic input — hidden until "Custom topic" is selected.
            const customInput = document.createElement('input');
            customInput.type = 'text';
            customInput.className = 'aica-quiz-setup__custom-input';
            customInput.placeholder = customPlaceholder;
            customInput.style.display = 'none';
            panel.appendChild(customInput);

            select.addEventListener('change', function() {
                customInput.style.display = select.value === '__custom__' ? '' : 'none';
                if (select.value === '__custom__') {
                    customInput.focus();
                }

                const isObj = select.value === '__objectives__';
                const isMod = select.value === '__modules__';
                subSelect.style.display = (isObj || isMod) ? '' : 'none';

                if (isObj || isMod) {
                    subSelect.innerHTML = '';
                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = subTopicStr;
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

            // Difficulty selector (v4.3.0). Three buttons: easy / medium / hard.
            // Default medium. Falls through to the API as the difficulty
            // parameter and then into the quiz generation system prompt.
            const diffLabel = document.createElement('p');
            diffLabel.className = 'aica-quiz-setup__label';
            diffLabel.textContent = difficultyStr;
            panel.appendChild(diffLabel);

            const diffRow = document.createElement('div');
            diffRow.className = 'aica-quiz-setup__count-row';
            const diffs = [
                {value: 'easy',   label: easyStr},
                {value: 'medium', label: mediumStr},
                {value: 'hard',   label: hardStr},
            ];
            let selectedDifficulty = 'medium';
            diffs.forEach(function(d) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'aica-quiz-setup__count-btn' +
                    (d.value === selectedDifficulty ? ' aica-quiz-setup__count-btn--selected' : '');
                btn.textContent = d.label;
                btn.dataset.difficulty = d.value;
                btn.addEventListener('click', function() {
                    selectedDifficulty = d.value;
                    diffRow.querySelectorAll('.aica-quiz-setup__count-btn').forEach(function(b) {
                        b.classList.toggle('aica-quiz-setup__count-btn--selected',
                            b.dataset.difficulty === selectedDifficulty);
                    });
                });
                diffRow.appendChild(btn);
            });
            panel.appendChild(diffRow);

            // Start button.
            const startBtn = document.createElement('button');
            startBtn.type = 'button';
            startBtn.className = 'aica-quiz-setup__start';
            startBtn.textContent = startStr;
            startBtn.addEventListener('click', function() {
                let topicValue;
                if (select.value === '__custom__') {
                    topicValue = customInput.value.trim();
                } else if (select.value === '__objectives__' || select.value === '__modules__') {
                    topicValue = subSelect.value || select.value;
                } else {
                    topicValue = select.value;
                }
                onStart(selectedCount, topicValue, selectedDifficulty);
            });
            panel.appendChild(startBtn);

            // Cancel button.
            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'aica-quiz-setup__cancel';
            cancelBtn.textContent = cancelStr;
            cancelBtn.addEventListener('click', function() {
                onCancel();
            });
            panel.appendChild(cancelBtn);

            // Into the content flow, not the drawer root: appending puts the
            // panel after the footer and the bottom nav, which is what made the
            // quiz setup render below both.
            mountInDrawer(container, panel);
            return;
        }).catch(function() {
            // Silently fail.
        });
    };

    /**
     * Remove the quiz setup panel.
     *
     * @param {HTMLElement} container
     */
    const hideSetupPanel = function(container) {
        const panel = container.querySelector('.aica-quiz-setup');
        if (panel) {
            panel.remove();
        }
    };

    // -------------------------------------------------------------------------
    // Quiz runner
    // -------------------------------------------------------------------------

    /**
     * Initialise and render a quiz into the given container element.
     *
     * @param {HTMLElement} container   Element to render quiz cards into
     * @param {Array}       questions   Array of question objects from the API
     * @param {string}      topic       Quiz topic label
     * @param {Function}    onFinish    Called with (score, total, topic) on first completion
     * @param {Function}    onExit      Called when the learner leaves the summary
     * @param {Function}    onAnswer    Called with {questionId, objectiveid, iscorrect} per answer
     * @param {Object}      nextSteps   8.6.0 (#382), optional: {fetch(results), respond(action, response), onPractice()}.
     *                                  Only the first run of a quiz passes it; a retake shows no suggestions.
     */
    const init = function(container, questions, topic, onFinish, onExit, onAnswer, nextSteps) {
        const state = {
            questions: questions,
            currentIndex: 0,
            answers: [],
            done: false,
        };

        const quizEl = document.createElement('div');
        quizEl.className = 'aica-quiz';
        mountInDrawer(container, quizEl);

        const renderCurrent = function() {
            quizEl.innerHTML = '';
            if (state.currentIndex >= state.questions.length) {
                renderSummary(quizEl, state, topic, onFinish, onExit, container, nextSteps);
            } else {
                renderQuestion(quizEl, state, renderCurrent);
            }
        };

        renderCurrent();
    };

    /**
     * Render a single question card.
     *
     * @param {HTMLElement} quizEl
     * @param {Object}      state
     * @param {Function}    onNext
     */
    const renderQuestion = function(quizEl, state, onNext) {
        const q      = state.questions[state.currentIndex];
        const index  = state.currentIndex;
        const total  = state.questions.length;
        let answered = false;

        Str.get_strings([
            {key: 'chat:quiz_correct',  component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_wrong',    component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_next',     component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_finish',   component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_progress', component: 'local_ai_course_assistant'},
        ]).then(function(strings) {
            const [correctStr, wrongStr, nextStr, finishStr, progressStr] = strings;

            // Progress.
            const progress = document.createElement('p');
            progress.className = 'aica-quiz__progress';
            // Moodle's string cache returns the raw placeholders, so substitute here.
            progress.textContent = progressStr
                .split('{$a->current}').join(String(index + 1))
                .split('{$a->total}').join(String(total));
            quizEl.appendChild(progress);

            // Question text.
            const qText = document.createElement('p');
            qText.className = 'aica-quiz__question';
            qText.textContent = q.question;
            quizEl.appendChild(qText);

            // Choices.
            const choicesEl = document.createElement('div');
            choicesEl.className = 'aica-quiz__choices';

            q.choices.forEach(function(choice) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'aica-quiz__choice';

                // Text span (left side).
                const textSpan = document.createElement('span');
                textSpan.className = 'aica-quiz__choice-text';
                textSpan.textContent = choice;
                btn.appendChild(textSpan);

                btn.addEventListener('click', function() {
                    if (answered) {
                        return;
                    }
                    answered = true;

                    const chosen = choice.charAt(0);
                    const correct = q.correct;
                    state.answers[index] = chosen;

                    // Fire mastery attempt hook when the question carries an
                    // objective tag. The server silently ignores the call if
                    // mastery is disabled for the course, so we can always emit.
                    if (typeof onAnswer === 'function' && q && q.objectiveid) {
                        try {
                            onAnswer({
                                questionId: q.id || (index + 1),
                                objectiveid: q.objectiveid,
                                iscorrect: chosen === correct,
                            });
                        } catch (e) { /* non-fatal */ }
                    }

                    // Disable all buttons and inject ✓/✗ icons.
                    choicesEl.querySelectorAll('.aica-quiz__choice').forEach(function(b) {
                        b.classList.add('aica-quiz__choice--disabled');
                        b.disabled = true;
                        const letter = b.querySelector('.aica-quiz__choice-text').textContent.charAt(0);
                        const iconSpan = document.createElement('span');
                        iconSpan.className = 'aica-quiz__choice-icon';
                        iconSpan.setAttribute('aria-hidden', 'true');
                        if (letter === correct) {
                            b.classList.add('aica-quiz__choice--correct');
                            iconSpan.textContent = '✓';
                            iconSpan.classList.add('aica-quiz__choice-icon--correct');
                            b.appendChild(iconSpan);
                        } else if (letter === chosen && chosen !== correct) {
                            b.classList.add('aica-quiz__choice--wrong');
                            iconSpan.textContent = '✗';
                            iconSpan.classList.add('aica-quiz__choice-icon--wrong');
                            b.appendChild(iconSpan);
                        }
                    });

                    // Feedback label.
                    const feedback = document.createElement('p');
                    feedback.className = 'aica-quiz__feedback';
                    feedback.textContent = chosen === correct ? correctStr : wrongStr;
                    feedback.classList.add(
                        chosen === correct ? 'aica-quiz__feedback--correct' : 'aica-quiz__feedback--wrong'
                    );
                    quizEl.appendChild(feedback);

                    // Explanation.
                    if (q.explanation) {
                        const explanation = document.createElement('p');
                        explanation.className = 'aica-quiz__explanation';
                        explanation.textContent = q.explanation;
                        quizEl.appendChild(explanation);
                    }

                    // Enable Next/Finish.
                    nextBtn.disabled = false;
                });

                choicesEl.appendChild(btn);
            });
            quizEl.appendChild(choicesEl);

            // Next / Finish button (disabled until answered).
            const navEl = document.createElement('div');
            navEl.className = 'aica-quiz__nav';
            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'aica-quiz__next';
            nextBtn.textContent = index + 1 < total ? nextStr : finishStr;
            nextBtn.disabled = true;
            nextBtn.addEventListener('click', function() {
                state.currentIndex++;
                quizEl.innerHTML = '';
                onNext();
            });
            navEl.appendChild(nextBtn);
            quizEl.appendChild(navEl);
            return;
        }).catch(function() {
            // Silently fail.
        });
    };

    /**
     * The answered questions as the server's next-steps call wants them: objective id (0 if untagged) and whether
     * the answer was right. Nothing else about the quiz leaves the browser.
     *
     * @param {Object} state
     * @returns {Array}
     */
    const collectResults = function(state) {
        const out = [];
        state.questions.forEach(function(q, i) {
            if (typeof state.answers[i] === 'undefined') {
                return;
            }
            out.push({
                objectiveid: parseInt(q.objectiveid, 10) > 0 ? parseInt(q.objectiveid, 10) : 0,
                correct: state.answers[i] === q.correct,
            });
        });
        return out;
    };

    /**
     * Whether a link from the server is safe to put in href: http(s), or a root-relative path (not protocol-relative).
     *
     * @param {string} url
     * @returns {boolean}
     */
    const isSafeUrl = function(url) {
        if (typeof url !== 'string' || url === '') {
            return false;
        }
        return /^https?:\/\//i.test(url) || (url.charAt(0) === '/' && url.charAt(1) !== '/');
    };

    /**
     * Fetch the strings and the suggestions, then render. Any failure leaves the summary exactly as before.
     *
     * @param {HTMLElement} slot
     * @param {Array} results
     * @param {Object} nextSteps
     */
    const loadNextSteps = function(slot, results, nextSteps) {
        const keys = ['heading', 'why', 'add', 'add_aria', 'added', 'dismiss', 'dismiss_aria', 'dismissed',
            'failed', 'practice'];
        Promise.all([
            Str.get_strings(keys.map(function(k) {
                return {key: 'nextsteps:' + k, component: 'local_ai_course_assistant'};
            })),
            nextSteps.fetch(results),
        ]).then(function(both) {
            const strings = {};
            keys.forEach(function(k, i) {
                strings[k] = both[0][i];
            });
            renderNextSteps(slot, both[1], strings, nextSteps);
            return;
        }).catch(function() {
            // Suggestions are optional; the summary stands on its own.
        });
    };

    /**
     * Render the suggested next steps (8.6.0, #382) into the slot.
     *
     * Every piece of text is set with textContent: labels, reasons and activity names are data (teachers name
     * activities), never markup. Links are added only for http(s) or root-relative addresses. A live region
     * announces add and dismiss, and dismissing moves focus to the next suggestion or the heading.
     *
     * @param {HTMLElement} slot
     * @param {Object} data {enabled, canaddtoplan, actions:[{kind, label, reason, url, objectiveid, cmid, token}]}
     * @param {Object} strings resolved nextsteps:* strings, keyed without the prefix
     * @param {Object} handlers {respond(action, response) -> Promise, onPractice()}
     * @returns {HTMLElement|null} the section, or null when there is nothing to show
     */
    const renderNextSteps = function(slot, data, strings, handlers) {
        if (!slot || !data || !data.enabled || !Array.isArray(data.actions) || data.actions.length === 0) {
            return null;
        }
        handlers = handlers || {};
        const section = document.createElement('section');
        section.className = 'aica-quiz__next-steps';
        const headingId = 'aica-next-steps-' + Date.now() + '-' + Math.floor(Math.random() * 1e6);
        section.setAttribute('aria-labelledby', headingId);

        const heading = document.createElement('h4');
        heading.className = 'aica-quiz__next-steps-heading';
        heading.id = headingId;
        heading.setAttribute('tabindex', '-1');
        heading.textContent = strings.heading;
        section.appendChild(heading);

        const list = document.createElement('ul');
        list.className = 'aica-quiz__next-steps-list';
        section.appendChild(list);

        const status = document.createElement('p');
        status.className = 'aica-quiz__next-steps-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');

        const sub = function(str, value) {
            return String(str || '').split('{$a}').join(value);
        };

        data.actions.forEach(function(action) {
            const item = document.createElement('li');
            item.className = 'aica-quiz__next-step aica-quiz__next-step--' +
                (action.kind === 'general' ? 'general' : 'activity');

            const title = document.createElement('p');
            title.className = 'aica-quiz__next-step-title';
            if (action.kind !== 'general' && isSafeUrl(action.url)) {
                const link = document.createElement('a');
                link.className = 'aica-quiz__next-step-link';
                link.href = action.url;
                link.textContent = action.label;
                title.appendChild(link);
            } else {
                title.textContent = action.label;
            }
            item.appendChild(title);

            const reason = document.createElement('p');
            reason.className = 'aica-quiz__next-step-reason';
            const why = document.createElement('span');
            why.className = 'aica-quiz__next-step-why';
            why.textContent = strings.why + ' ';
            reason.appendChild(why);
            reason.appendChild(document.createTextNode(action.reason));
            item.appendChild(reason);

            const buttons = document.createElement('div');
            buttons.className = 'aica-quiz__next-step-actions';
            const name = action.activityname || action.label;

            if (action.kind === 'general') {
                if (typeof handlers.onPractice === 'function') {
                    const practice = document.createElement('button');
                    practice.type = 'button';
                    practice.className = 'aica-quiz__next-step-practice';
                    practice.textContent = strings.practice;
                    practice.addEventListener('click', function() {
                        handlers.onPractice();
                    });
                    buttons.appendChild(practice);
                }
            } else if (action.token && typeof handlers.respond === 'function') {
                if (data.canaddtoplan) {
                    const add = document.createElement('button');
                    add.type = 'button';
                    add.className = 'aica-quiz__next-step-add';
                    add.textContent = strings.add;
                    add.setAttribute('aria-label', sub(strings.add_aria, name));
                    add.addEventListener('click', function() {
                        add.disabled = true;
                        handlers.respond(action, 'add').then(function(res) {
                            if (res && res.added) {
                                add.textContent = strings.added;
                                status.textContent = strings.added;
                            } else {
                                add.disabled = false;
                                status.textContent = strings.failed;
                            }
                            return;
                        }).catch(function() {
                            add.disabled = false;
                            status.textContent = strings.failed;
                        });
                    });
                    buttons.appendChild(add);
                }
                const dismiss = document.createElement('button');
                dismiss.type = 'button';
                dismiss.className = 'aica-quiz__next-step-dismiss';
                dismiss.textContent = strings.dismiss;
                dismiss.setAttribute('aria-label', sub(strings.dismiss_aria, name));
                dismiss.addEventListener('click', function() {
                    dismiss.disabled = true;
                    handlers.respond(action, 'dismiss').then(function() {
                        const next = item.nextElementSibling;
                        item.remove();
                        status.textContent = strings.dismissed;
                        const target = next ? next.querySelector('a, button') : null;
                        (target || heading).focus();
                        return;
                    }).catch(function() {
                        dismiss.disabled = false;
                        status.textContent = strings.failed;
                    });
                });
                buttons.appendChild(dismiss);
            }
            if (buttons.childNodes.length) {
                item.appendChild(buttons);
            }
            list.appendChild(item);
        });

        section.appendChild(status);
        slot.appendChild(section);
        return section;
    };

    /**
     * Render the final score card with full review and retake option.
     *
     * @param {HTMLElement} quizEl
     * @param {Object}      state
     * @param {string}      topic
     * @param {Function}    onFinish   Called with (score, total, topic) on first completion
     * @param {HTMLElement} container  Parent container (for retake)
     */
    const renderSummary = function(quizEl, state, topic, onFinish, onExit, container, nextSteps) {
        const score = state.answers.filter(function(a, i) {
            return a === state.questions[i].correct;
        }).length;
        const total = state.questions.length;
        const pct   = total > 0 ? (score / total) : 0;

        const encourageKey = pct >= 0.8 ? 'chat:quiz_score_great'
            : pct >= 0.5 ? 'chat:quiz_score_good'
            : 'chat:quiz_score_practice';

        Str.get_strings([
            {key: 'chat:quiz_score',          component: 'local_ai_course_assistant',
             param: {score: score, total: total}},
            {key: encourageKey,               component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_review_heading', component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_retake',         component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_your_answer',    component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_correct_answer', component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_exit',           component: 'local_ai_course_assistant'},
        ]).then(function(strings) {
            const [scoreStr, encourageStr, reviewHeadingStr, retakeStr,
                   yourAnswerStr, correctAnswerStr, exitStr] = strings;

            // Score display.
            const scoreEl = document.createElement('div');
            scoreEl.className = 'aica-quiz__score';
            scoreEl.textContent = scoreStr;
            quizEl.appendChild(scoreEl);

            // Encouraging message.
            const encourageEl = document.createElement('p');
            encourageEl.className = 'aica-quiz__encourage';
            encourageEl.textContent = encourageStr;
            quizEl.appendChild(encourageEl);

            // 8.6.0 (#382): suggested next steps, from this quiz's answers only. Placed above the review so it is
            // the first thing after the score; filled in when the server answers, and absent when it returns none.
            if (nextSteps && typeof nextSteps.fetch === 'function') {
                const slot = document.createElement('div');
                slot.className = 'aica-quiz__next-steps-slot';
                quizEl.appendChild(slot);
                loadNextSteps(slot, collectResults(state), nextSteps);
            }

            // Review section.
            const reviewEl = document.createElement('div');
            reviewEl.className = 'aica-quiz__review';

            const reviewHeading = document.createElement('p');
            reviewHeading.className = 'aica-quiz__review-heading';
            reviewHeading.textContent = reviewHeadingStr;
            reviewEl.appendChild(reviewHeading);

            state.questions.forEach(function(q, i) {
                const userAnswer = state.answers[i] || '?';
                const correct    = q.correct;
                const isCorrect  = userAnswer === correct;

                const item = document.createElement('div');
                item.className = 'aica-quiz__review-item';

                const qEl = document.createElement('p');
                qEl.className = 'aica-quiz__review-question';
                qEl.textContent = q.question;
                item.appendChild(qEl);

                const userEl = document.createElement('p');
                userEl.className = 'aica-quiz__review-answer ' +
                    (isCorrect ? 'aica-quiz__review-answer--correct' : 'aica-quiz__review-answer--wrong');
                userEl.textContent = (isCorrect ? '✓ ' : '✗ ') + yourAnswerStr + ': ' + userAnswer;
                item.appendChild(userEl);

                if (!isCorrect) {
                    const correctEl = document.createElement('p');
                    correctEl.className = 'aica-quiz__review-answer aica-quiz__review-answer--correct';
                    correctEl.textContent = '✓ ' + correctAnswerStr + ': ' + correct;
                    item.appendChild(correctEl);
                }

                if (q.explanation) {
                    const expEl = document.createElement('p');
                    expEl.className = 'aica-quiz__review-explanation';
                    expEl.textContent = q.explanation;
                    item.appendChild(expEl);
                }

                reviewEl.appendChild(item);
            });
            quizEl.appendChild(reviewEl);

            // Button row.
            const btnRow = document.createElement('div');
            btnRow.className = 'aica-quiz__summary-actions';

            // Retake button.
            const retakeBtn = document.createElement('button');
            retakeBtn.type = 'button';
            retakeBtn.className = 'aica-quiz__retake';
            retakeBtn.textContent = retakeStr;
            retakeBtn.addEventListener('click', function() {
                if (quizEl.parentNode) {
                    quizEl.parentNode.removeChild(quizEl);
                }
                // Reset state and restart with same questions.
                init(container, state.questions, topic, null, onExit);
            });
            btnRow.appendChild(retakeBtn);

            // Exit button.
            const exitBtn = document.createElement('button');
            exitBtn.type = 'button';
            exitBtn.className = 'aica-quiz__exit';
            exitBtn.textContent = exitStr;
            exitBtn.addEventListener('click', function() {
                if (quizEl.parentNode) {
                    quizEl.parentNode.removeChild(quizEl);
                }
                if (typeof onExit === 'function') {
                    onExit();
                }
            });
            btnRow.appendChild(exitBtn);
            quizEl.appendChild(btnRow);

            // Fire onFinish callback (only on first completion — retake passes null).
            if (typeof onFinish === 'function') {
                onFinish(score, total, topic);
            }
            return;
        }).catch(function() {
            // Fallback if strings fail.
            const scoreEl = document.createElement('div');
            scoreEl.className = 'aica-quiz__score';
            scoreEl.textContent = 'Quiz complete! Score: ' + score + '/' + total;
            quizEl.appendChild(scoreEl);
            if (typeof onFinish === 'function') {
                onFinish(score, total, topic);
            }
        });
    };

    // -------------------------------------------------------------------------
    // Topic picker (for conversation starters — no question count)
    // -------------------------------------------------------------------------

    /**
     * Render a topic-picker panel (no question-count row) into the drawer.
     *
     * @param {HTMLElement} container
     * @param {Array}       topics             {name} course section objects
     * @param {Array}       learningObjectives {name} learning objective objects
     * @param {Array}       moduleTitles       {name} module/activity title objects
     * @param {string}      currentPageTitle   Title of the current resource page, or ''
     * @param {string}      titleStr           Panel heading (already translated)
     * @param {string}      actionStr          Action button label (already translated)
     * @param {Function}    onSelect           Called with resolved topic string
     * @param {Function}    onCancel
     */
    const showTopicPanel = function(container, topics, learningObjectives, moduleTitles, currentPageTitle,
                                    titleStr, actionStr, onSelect, onCancel) {
        const existing = container.querySelector('.aica-topic-panel');
        if (existing) {
            existing.remove();
        }

        Str.get_strings([
            {key: 'chat:quiz_topic_default',      component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_custom',       component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_custom_placeholder', component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_objectives',   component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_topic_modules',      component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_subtopic_select',    component: 'local_ai_course_assistant'},
            {key: 'chat:quiz_cancel',             component: 'local_ai_course_assistant'},
        ]).then(function(strings) {
            const [defaultStr, customStr, customPlaceholder,
                   objectivesStr, modulesStr, subTopicStr, cancelStr] = strings;

            const panel = document.createElement('div');
            panel.className = 'aica-topic-panel';

            const title = document.createElement('h3');
            title.className = 'aica-quiz-setup__title';
            title.textContent = titleStr;
            panel.appendChild(title);

            const select = document.createElement('select');
            select.className = 'aica-quiz-setup__topic-select';

            const addOption = function(value, text) {
                const opt = document.createElement('option');
                opt.value = value;
                opt.textContent = text;
                select.appendChild(opt);
            };

            // Default first (no AI-guided in topic picker).
            const defaultLabel = currentPageTitle || defaultStr;
            addOption('', defaultLabel);

            if (Array.isArray(learningObjectives) && learningObjectives.length) {
                addOption('__objectives__', objectivesStr);
            }
            if (Array.isArray(moduleTitles) && moduleTitles.length) {
                addOption('__modules__', modulesStr);
            }
            addOption('__custom__', customStr);
            panel.appendChild(select);

            const subSelect = document.createElement('select');
            subSelect.className = 'aica-quiz-setup__topic-select aica-quiz-setup__sub-select';
            subSelect.style.display = 'none';
            panel.appendChild(subSelect);

            const customInput = document.createElement('input');
            customInput.type = 'text';
            customInput.className = 'aica-quiz-setup__custom-input';
            customInput.placeholder = customPlaceholder;
            customInput.style.display = 'none';
            panel.appendChild(customInput);

            select.addEventListener('change', function() {
                customInput.style.display = select.value === '__custom__' ? '' : 'none';
                if (select.value === '__custom__') {
                    customInput.focus();
                }
                const isObj = select.value === '__objectives__';
                const isMod = select.value === '__modules__';
                subSelect.style.display = (isObj || isMod) ? '' : 'none';
                if (isObj || isMod) {
                    subSelect.innerHTML = '';
                    const ph = document.createElement('option');
                    ph.value = '';
                    ph.textContent = subTopicStr;
                    subSelect.appendChild(ph);
                    const items = isObj ? learningObjectives : moduleTitles;
                    items.forEach(function(item) {
                        const opt = document.createElement('option');
                        opt.value = item.name;
                        opt.textContent = item.name;
                        subSelect.appendChild(opt);
                    });
                }
            });

            const actionBtn = document.createElement('button');
            actionBtn.type = 'button';
            actionBtn.className = 'aica-quiz-setup__start';
            actionBtn.textContent = actionStr;
            actionBtn.addEventListener('click', function() {
                let topicValue;
                if (select.value === '__custom__') {
                    topicValue = customInput.value.trim();
                } else if (select.value === '__objectives__' || select.value === '__modules__') {
                    topicValue = subSelect.value || select.value;
                } else {
                    topicValue = select.value;
                }
                onSelect(topicValue);
            });
            panel.appendChild(actionBtn);

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'aica-quiz-setup__cancel';
            cancelBtn.textContent = cancelStr;
            cancelBtn.addEventListener('click', function() {
                onCancel();
            });
            panel.appendChild(cancelBtn);

            // Into the content flow, not the drawer root: appending puts the
            // panel after the footer and the bottom nav, which is what made the
            // quiz setup render below both.
            mountInDrawer(container, panel);
            return;
        }).catch(function() { /**/ });
    };

    /**
     * Remove the topic picker panel.
     *
     * @param {HTMLElement} container
     */
    const hideTopicPanel = function(container) {
        const panel = container.querySelector('.aica-topic-panel');
        if (panel) {
            panel.remove();
        }
    };

    return {
        showSetupPanel: showSetupPanel,
        hideSetupPanel: hideSetupPanel,
        init: init,
        renderNextSteps: renderNextSteps,
        showTopicPanel: showTopicPanel,
        hideTopicPanel: hideTopicPanel,
    };
});
